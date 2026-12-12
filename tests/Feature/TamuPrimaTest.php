<?php

namespace Tests\Feature;

use App\Http\Controllers\PrimaController;
use App\Models\Admin;
use App\Models\Member;
use App\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Prima untuk pengunjung yang belum login (calon member) di landing, login, dan register. */
class TamuPrimaTest extends TestCase
{
    use RefreshDatabase;

    private const POLA_TAMU = '/^web:tamu-[0-9a-z]{26}$/';

    protected function setUp(): void
    {
        parent::setUp();
        if (MembershipPlan::count() === 0) {
            $this->seed();
        }
        config(['services.ai.url' => 'http://ai.test', 'services.ai.key' => 'kunci-uji']);
    }

    private function balasanAi(array $data = []): array
    {
        return array_merge([
            'reply' => 'Halo, Kak! 👋 Aku Prima, asisten virtual Prime Fitness Studio.',
            'buttons' => [
                ['label' => 'Info Gym', 'payload' => 'menu:info_gym'], ['label' => 'Tips Kebugaran', 'payload' => 'menu:tips_kebugaran'],
                ['label' => 'Cek Membership', 'payload' => 'menu:cek_membership'], ['label' => 'Chat Admin', 'payload' => 'menu:chat_admin'],
            ],
            'options' => [], 'action' => 'answered', 'mode_admin' => false, 'intent' => null, 'confidence' => null,
            'rute' => null, 'sumber' => 'template', 'admin_notif' => null,
        ], $data);
    }

    private function fakeAi(array $menu = []): void
    {
        Http::fake([
            'ai.test/handoff/status*' => Http::response(['mode_admin' => false, 'tiket_id' => null]),
            'ai.test/chat/riwayat*'   => Http::response(['pesan' => [], 'ada_lebih_lama' => false, 'sebelum_berikutnya' => null]),
            'ai.test/chat/pesan-baru*' => Http::response(['pesan' => [], 'terakhir' => 0]),
            'ai.test/*'               => Http::response($this->balasanAi($menu)),
        ]);
    }

    /** user_id tamu yang dikirim ke ai-service pada request terakhir ke path ini. */
    private function uidTerkirim(string $path): ?string
    {
        $r = collect(Http::recorded())->map(fn ($x) => $x[0])
            ->filter(fn (Request $r) => str_starts_with($r->url(), 'http://ai.test' . $path))->last();

        return $r ? $r['user_id'] : null;
    }

    private function member(): Member
    {
        return Member::create([
            'member_code' => '017', 'full_name' => 'SINTA DEWI', 'phone' => '081316891965',
            'email' => 'sinta@example.com', 'password' => 'rahasia123', 'category' => 'student',
            'plan_id' => MembershipPlan::where('name', '1 Bulan')->value('id'),
            'start_date' => now()->subDays(10)->toDateString(), 'end_date' => now()->addDays(20)->toDateString(),
            'status' => 'active', 'payment_status' => 'paid',
        ]);
    }

    public function test_widget_tamu_tampil_di_landing_login_dan_register(): void
    {
        Http::fake(['*' => Http::response([], 200)]);

        foreach (['/', '/login', '/register'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'id="primaFab"'), "widget tampil sekali di {$url}");
            $this->assertStringContainsString('const BASE = "' . str_replace('/', '\/', url('tamu/prima')) . '"', $html);
            $this->assertStringNotContainsString('id="primaTeaser"', $html);
        }
        // halaman dibuka tanpa memanggil ai-service
        $this->assertCount(0, collect(Http::recorded())->filter(fn ($r) => str_contains($r[0]->url(), 'ai.test')));
    }

    public function test_member_yang_login_di_landing_tetap_memakai_widget_member(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        $m = $this->member();

        $html = $this->actingAs($m, 'member')->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'id="primaFab"'));
        $this->assertStringContainsString('const BASE = "' . str_replace('/', '\/', url('prima')) . '"', $html);
        $this->assertStringNotContainsString(str_replace('/', '\/', url('tamu/prima')), $html);

        // route tamu yang dipanggil member tetap memakai identitas member
        $this->fakeAi();
        $this->actingAs($m, 'member')->postJson('/tamu/prima/buka')->assertOk();
        $this->assertSame('web:' . $m->id, $this->uidTerkirim('/menu'));
    }

    public function test_buka_panel_tamu_sapaan_tanpa_nama_dan_cookie_dipakai_ulang(): void
    {
        $this->fakeAi();

        $res = $this->postJson('/tamu/prima/buka')->assertOk()
            ->assertJsonPath('sapaan.reply', 'Halo, Kak! 👋 Aku Prima, asisten virtual Prime Fitness Studio.')
            ->assertJsonCount(4, 'sapaan.buttons')
            ->assertCookie(PrimaController::COOKIE_TAMU);
        $acak = $res->getCookie(PrimaController::COOKIE_TAMU)->getValue();
        $this->assertNotEmpty($acak);
        $this->assertStringNotContainsString('tamu', $res->getContent());

        $uid = $this->uidTerkirim('/menu');
        $this->assertMatchesRegularExpression(self::POLA_TAMU, $uid);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/menu' && $r['pilihan'] === 'start'
            && array_key_exists('member', $r->data()) && $r['member'] === null
            && !isset($r['first_name']) && !isset($r['nama_lengkap']) && $r->hasHeader('X-Admin-Key', 'kunci-uji'));
        $this->assertSame($uid, $this->uidTerkirim('/handoff/status'));

        // cookie yang sama dipakai ulang (riwayat tetap ada setelah halaman dimuat ulang)
        app('cookie')->flushQueuedCookies();  // antrean cookie request sebelumnya (aplikasi tes dipakai ulang)
        $nilai = substr($uid, strlen('web:tamu-'));
        $this->withCredentials()->withCookie(PrimaController::COOKIE_TAMU, $nilai)->postJson('/tamu/prima/buka')->assertOk()
            ->assertCookieMissing(PrimaController::COOKIE_TAMU);
        $this->assertSame($uid, $this->uidTerkirim('/menu'));
        $this->withCredentials()->withCookie(PrimaController::COOKIE_TAMU, $nilai)->getJson('/tamu/prima/pesan-baru?setelah=0')->assertOk();
        $this->assertSame($uid, $this->uidTerkirim('/chat/pesan-baru'));

        // cookie rusak diganti identitas baru
        $this->withCredentials()->withCookie(PrimaController::COOKIE_TAMU, '../web:1')->postJson('/tamu/prima/chat', ['text' => 'halo'])->assertOk()
            ->assertCookie(PrimaController::COOKIE_TAMU);
        $this->assertMatchesRegularExpression(self::POLA_TAMU, $this->uidTerkirim('/chat'));
        $this->assertNotSame($uid, $this->uidTerkirim('/chat'));
    }

    public function test_cek_membership_tamu_diminta_masuk_atau_daftar(): void
    {
        $this->fakeAi([
            'reply' => 'Untuk cek masa aktif membership, silakan masuk dulu ke akun Kakak ya.', 'action' => 'perlu_masuk',
            'buttons' => [['label' => 'Masuk', 'payload' => 'url:/login'], ['label' => 'Daftar', 'payload' => 'url:/register']],
        ]);

        $this->postJson('/tamu/prima/menu', ['pilihan' => 'cek_membership'])->assertOk()
            ->assertExactJson(['ok' => true, 'reply' => 'Untuk cek masa aktif membership, silakan masuk dulu ke akun Kakak ya.',
                'mode_admin' => false, 'buttons' => [
                    ['label' => 'Masuk', 'payload' => 'url:/login'], ['label' => 'Daftar', 'payload' => 'url:/register'],
                ]])
            ->assertDontSee('belum tercatat');
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/menu' && $r['pilihan'] === 'cek_membership'
            && preg_match(self::POLA_TAMU, $r['user_id']) && $r['member'] === null);
    }

    public function test_chat_admin_tamu_langsung_tanpa_form_kontak(): void
    {
        $this->fakeAi(['reply' => 'Silakan tulis pesannya untuk admin, Kak.', 'mode_admin' => true,
            'buttons' => [['label' => 'Kembali ke Prima', 'payload' => 'admin:kembali']]]);

        $this->postJson('/tamu/prima/menu', ['pilihan' => 'chat_admin'])->assertOk()
            ->assertExactJson(['ok' => true, 'reply' => 'Silakan tulis pesannya untuk admin, Kak.', 'mode_admin' => true,
                'buttons' => [['label' => 'Kembali ke Prima', 'payload' => 'admin:kembali']]]);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/menu' && $r['pilihan'] === 'chat_admin'
            && preg_match(self::POLA_TAMU, $r['user_id']) && $r['member'] === null
            && !isset($r['no_hp']) && !isset($r['first_name']) && !isset($r['nama_lengkap']));

        // route form kontak sudah tidak ada, dan widget tidak memuat form
        $this->assertFalse(app('router')->getRoutes()->hasNamedRoute('tamu.prima.admin'));
        Http::fake(['*' => Http::response([], 200)]);
        $this->get('/')->assertOk()->assertDontSee('primaKontak')->assertDontSee('Nomor WhatsApp');
    }

    public function test_route_tamu_dibatasi_20_request_per_menit_per_ip(): void
    {
        $this->fakeAi();

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/tamu/prima/chat', ['text' => 'halo'])->assertOk();
        }
        $this->postJson('/tamu/prima/chat', ['text' => 'halo'])->assertStatus(429);
        // IP lain tidak ikut tertahan
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->postJson('/tamu/prima/chat', ['text' => 'halo'])->assertOk();
        // polling balasan admin dihitung terpisah
        $this->getJson('/tamu/prima/pesan-baru?setelah=0')->assertOk();
    }

    public function test_route_tamu_memakai_csrf_dan_batas_500_karakter(): void
    {
        $this->fakeAi();

        $this->postJson('/tamu/prima/chat', ['text' => str_repeat('a', 501)])->assertStatus(422);
        Http::assertNothingSent();

        // route tamu ada di grup web (cek token CSRF aktif) dan diberi throttle
        $grupWeb = app('router')->getMiddlewareGroups()['web'];
        $this->assertContains(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, $grupWeb);
        foreach (['buka', 'chat', 'menu', 'kembali'] as $nama) {
            $mw = app('router')->getRoutes()->getByName("tamu.prima.{$nama}")->gatherMiddleware();
            $this->assertContains('web', $mw);
            $this->assertContains('throttle:20,1,prima-tamu', $mw);
        }
    }

    public function test_admin_melihat_pengunjung_web_sebagai_calon_member_tanpa_istilah_teknis(): void
    {
        $uid = 'web:tamu-01jfkx3v8q9z2m4n6p7r8s9t0a';
        Http::fake([
            'ai.test/admin/orang/*' => Http::response([
                'user_id' => $uid, 'nama' => 'Pengunjung web', 'kanal' => 'Web', 'username' => null, 'jenis' => 'calon member',
                'status_member' => ['label' => 'Belum terhubung', 'warna' => 'abu', 'sisa_hari' => null, 'berakhir' => null, 'terhubung' => false],
                'no_member' => null, 'no_hp' => null, 'pertama_chat' => now()->toIso8601String(),
                'terakhir_chat' => now()->toIso8601String(), 'jumlah_chat' => 3, 'percakapan_terbuka' => 12,
            ]),
        ]);
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('rahasia123')]);

        $res = $this->actingAs($admin, 'admin')->getJson('/admin/chat/orang?orang=' . urlencode($uid))->assertOk()
            ->assertJsonPath('nama', 'Pengunjung web')
            ->assertJsonPath('status', 'Calon member')
            ->assertJsonPath('calon', true)
            ->assertJsonPath('cta_label', 'Daftarkan jadi member')
            ->assertJsonPath('cta_url', route('admin.members.create'));
        $rows = collect($res->json('rows'))->mapWithKeys(fn ($r) => [$r[0] => $r[1]]);
        $this->assertSame('Belum punya akun', $rows['Status']);
        $this->assertSame('3 pesan', $rows['Jumlah chat']);
        foreach (['Paket', 'Check-in terakhir', 'Pembayaran terakhir', 'Datang bulan ini', 'No. member', 'No. HP', 'No. WhatsApp'] as $label) {
            $this->assertArrayNotHasKey($label, $rows->all());
        }
        $teks = $res->getContent();
        foreach (['tamu', 'web:', 'user_id', 'cookie', 'wa.me', 'WhatsApp'] as $istilah) {
            $this->assertStringNotContainsStringIgnoringCase($istilah, json_encode([$res->json('nama'), $res->json('rows'), $res->json('catatan'), $res->json('cta_label')]));
        }
        $this->assertStringNotContainsString('wa.me', $teks);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/admin/orang/' . rawurlencode($uid));
    }
}
