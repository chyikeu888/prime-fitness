<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatAdminTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        if (MembershipPlan::count() === 0) {
            $this->seed();
        }
        config(['services.ai.url' => 'http://ai.test', 'services.ai.key' => 'kunci-uji']);
        $this->admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('rahasia123')]);
    }

    private function member(array $data = []): Member
    {
        return Member::create(array_merge([
            'member_code' => '017', 'full_name' => 'Sinta Dewi', 'phone' => '081316891965',
            'email' => 'sinta@example.com', 'password' => 'rahasia123', 'category' => 'student',
            'plan_id' => MembershipPlan::where('name', '1 Bulan')->value('id'),
            'start_date' => now()->subDays(27)->toDateString(), 'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'expiring', 'payment_status' => 'paid',
        ], $data));
    }

    private function tiket(array $data = []): array
    {
        return array_merge([
            'tiket_id' => 12, 'user_id' => 'web:1', 'nama' => 'Sinta Dewi', 'kanal' => 'Web',
            'jenis' => 'member', 'status_member' => ['label' => 'Habis 3 hari lagi', 'warna' => 'kuning', 'terhubung' => true, 'sisa_hari' => 3, 'berakhir' => '2026-12-13'],
            'alasan' => 'Ingin bicara dengan admin', 'pesan_pertama' => 'Min mau ngobrol sama admin',
            'pesan_terakhir' => 'Membershipku bisa dicuti ga?', 'jumlah_pesan' => 2, 'mulai' => '2026-12-10T08:36:00',
            'status' => 'Baru', 'sudah_dibalas' => false, 'menunggu_menit' => 38, 'selesai_pada' => null,
        ], $data);
    }

    private function fakeAi(array $tiket = []): void
    {
        Http::fake([
            'ai.test/admin/percakapan?*' => Http::response(['jumlah' => count($tiket), 'percakapan' => $tiket]),
            'ai.test/admin/ringkasan*'   => Http::response(['dijawab_prima' => 46, 'total_pesan' => 51]),
            'ai.test/*'                  => Http::response(['ok' => true]),
        ]);
    }

    private function admin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    public function test_halaman_chat_hanya_untuk_admin(): void
    {
        $this->get('/admin/chat')->assertRedirect(route('login'));
        $this->getJson('/admin/chat/percakapan')->assertRedirect(route('login'));

        $member = $this->member();
        $this->actingAs($member, 'member')->get('/admin/chat')->assertRedirect(route('login'));
    }

    public function test_halaman_chat_tampil_dengan_menu_tab_dan_angka_merah(): void
    {
        $this->fakeAi([$this->tiket(), $this->tiket(['tiket_id' => 13, 'sudah_dibalas' => true, 'menunggu_menit' => null])]);

        $res = $this->admin()->get('/admin/chat')->assertOk();

        $res->assertSee('Dari member dan calon member, dibantu Prima')
            ->assertSee('Perlu dibalas')->assertSee('Peluang')->assertSee('Ringkasan')->assertSee('Riwayat chat')
            ->assertSee('Hari ini Prima sudah membalas 46 chat sendiri. 1 orang menunggu balasanmu.')
            ->assertSee('Prima sedang aktif membalas chat')
            ->assertSee('id="chatNavBadge"', false);
        $this->assertMatchesRegularExpression('/Check-in\s*<\/a>\s*<a href="[^"]*\/admin\/chat"/', $res->getContent(), 'Menu Chat ada tepat di bawah Check-in');
        foreach (['intent', 'Gemini', 'confidence', 'user_id', 'Telegram', 'log'] as $istilah) {
            $this->assertDoesNotMatchRegularExpression('/>[^<]*\b' . $istilah . '\b[^<]*</i', $res->getContent(), "Teks teknis '{$istilah}' tidak boleh tampil");
        }
    }

    public function test_angka_merah_disimpan_30_detik(): void
    {
        $this->fakeAi([$this->tiket()]);

        $this->admin()->get('/admin/chat')->assertOk();
        $this->admin()->get('/admin/members')->assertOk();

        $panggil = collect(Http::recorded())->filter(fn ($r) => str_contains($r[0]->url(), '/admin/percakapan'));
        $this->assertCount(1, $panggil);
    }

    public function test_ai_service_mati_halaman_tetap_tampil_dengan_pesan_ramah(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->admin()->get('/admin/chat')->assertOk()
            ->assertSee('Prima sedang tidak bisa dihubungi, coba lagi sebentar lagi.')
            ->assertDontSee('id="chatNavBadge"', false);
        $this->admin()->get('/admin/members')->assertOk();

        $this->admin()->getJson('/admin/chat/percakapan')->assertStatus(503)
            ->assertJson(['ok' => false, 'pesan' => 'Prima sedang tidak bisa dihubungi, coba lagi sebentar lagi.']);
        $this->admin()->postJson('/admin/chat/percakapan/12/balas', ['text' => 'Halo'])->assertStatus(503)->assertJson(['ok' => false]);
    }

    public function test_daftar_perlu_dibalas_dalam_bahasa_awam_dan_data_member_web(): void
    {
        $m = $this->member();
        $this->fakeAi([$this->tiket(['user_id' => 'web:' . $m->id]), $this->tiket(['tiket_id' => 14, 'user_id' => 'tg:99', 'nama' => 'Laras', 'jenis' => 'calon member', 'alasan' => 'Keluhan', 'status_member' => ['label' => 'Belum terhubung', 'warna' => 'abu', 'terhubung' => false]])]);

        $res = $this->admin()->getJson('/admin/chat/percakapan?status=Baru')->assertOk();

        $res->assertJsonPath('percakapan.0.nama', 'Sinta Dewi')
            ->assertJsonPath('percakapan.0.alasan', 'Minta admin')
            ->assertJsonPath('percakapan.0.status', 'Habis 3 hari lagi')
            ->assertJsonPath('percakapan.0.status_warna', 'amber')
            ->assertJsonPath('percakapan.0.inisial', 'SD')
            ->assertJsonPath('percakapan.0.calon', false)
            ->assertJsonPath('percakapan.1.alasan', 'Keluhan')
            ->assertJsonPath('percakapan.1.status', 'Calon member')
            ->assertJsonPath('percakapan.1.detail', 'Belum terdaftar sebagai member');
        $this->assertStringStartsWith('Paket 1 Bulan · aktif sampai', $res->json('percakapan.0.detail'));
        $this->assertStringEndsWith('081316891965', $res->json('percakapan.0.detail'));
        $this->assertArrayNotHasKey('kanal', $res->json('percakapan.0'));
        $this->assertArrayNotHasKey('user_id', $res->json('percakapan.0'));
    }

    public function test_balas_dan_tandai_selesai_diteruskan_ke_ai_service(): void
    {
        $this->fakeAi();

        $this->admin()->postJson('/admin/chat/percakapan/12/balas', ['text' => ''])->assertStatus(422)
            ->assertJsonValidationErrors(['text' => 'Tulis pesannya dulu.']);
        $this->admin()->postJson('/admin/chat/percakapan/12/balas', ['text' => '  Bisa Kak, cuti maksimal 14 hari.  '])->assertOk()->assertJson(['ok' => true]);
        $this->admin()->postJson('/admin/chat/percakapan/12/selesai')->assertOk();

        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/admin/percakapan/12/balas'
            && $r['text'] === 'Bisa Kak, cuti maksimal 14 hari.' && $r->hasHeader('X-Admin-Key', 'kunci-uji'));
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === 'http://ai.test/admin/percakapan/12/selesai?kabari_member=true');
    }

    public function test_riwayat_saran_dan_template(): void
    {
        Http::fake([
            'ai.test/admin/percakapan/*/riwayat*' => Http::response(['pesan' => [
                ['log_id' => 5, 'waktu' => '2026-12-10T09:02:00', 'dari' => 'member', 'teks' => 'Halo'],
                ['log_id' => 5, 'waktu' => '2026-12-10T09:02:00', 'dari' => 'prima', 'teks' => 'Halo **Kak**'],
            ], 'ada_lebih_lama' => true, 'sebelum_berikutnya' => 5]),
            'ai.test/admin/saran/12' => Http::response(['saran_prima' => 'Bisa Kak.', 'template' => [['id' => 1, 'judul' => 'Cek', 'isi' => 'Kami cek dulu ya.']]]),
            'ai.test/*' => Http::response(['id' => 2]),
        ]);

        $this->admin()->getJson('/admin/chat/riwayat?orang=web:1')->assertOk()
            ->assertJsonPath('pesan.1.dari', 'prima')->assertJsonPath('ada_lebih_lama', true)->assertJsonPath('sebelum', 5);
        $this->admin()->getJson('/admin/chat/saran/12')->assertOk()
            ->assertJsonPath('saran', 'Bisa Kak.')->assertJsonPath('template.0.isi', 'Kami cek dulu ya.');
        $this->admin()->postJson('/admin/chat/template', ['judul' => 'Terima kasih', 'isi' => 'Terima kasih sudah mengabari, Kak.'])->assertOk();
        $this->admin()->putJson('/admin/chat/template/1', ['judul' => 'Cek', 'isi' => 'Kami cek hari ini.'])->assertOk();
        $this->admin()->deleteJson('/admin/chat/template/1')->assertOk();
        $this->admin()->postJson('/admin/chat/template', ['judul' => '', 'isi' => ''])->assertStatus(422);

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://ai.test/admin/percakapan/web%3A1/riwayat'));
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->url() === 'http://ai.test/admin/template/1' && $r['isi'] === 'Kami cek hari ini.');
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && $r->url() === 'http://ai.test/admin/template/1');
    }

    public function test_panel_data_member_memakai_data_web(): void
    {
        $m = $this->member();
        Payment::create(['reference' => 'PAY-1', 'member_id' => $m->id, 'amount' => 140000, 'status' => 'paid', 'method' => 'cash', 'paid_at' => now()->subDays(27)->toDateString(),
            'period_start' => now()->subDays(27)->toDateString(), 'period_end' => now()->addDays(3)->toDateString()]);
        CheckIn::create(['member_id' => $m->id, 'checked_in_at' => now(), 'access_status' => 'allowed']);
        Http::fake(['ai.test/*' => Http::response(['nama' => 'Sinta Dewi', 'jenis' => 'member', 'pertama_chat' => '2026-11-13T10:02:00', 'jumlah_chat' => 4,
            'status_member' => ['label' => 'Habis 3 hari lagi', 'warna' => 'kuning', 'terhubung' => true]])]);

        $res = $this->admin()->getJson('/admin/chat/orang?orang=web:' . $m->id)->assertOk()
            ->assertJsonPath('nama', 'Sinta Dewi')
            ->assertJsonPath('status', 'Habis 3 hari lagi')
            ->assertJsonPath('cta_label', 'Buka di halaman Member')
            ->assertJsonPath('cta_url', route('admin.members.show', $m));
        $rows = collect($res->json('rows'))->mapWithKeys(fn ($r) => [$r[0] => $r[1]]);
        $this->assertSame('017', $rows['No. member']);
        $this->assertSame('1 Bulan (pelajar)', $rows['Paket']);
        $this->assertSame('3 hari', $rows['Sisa masa aktif']);
        $this->assertStringStartsWith('Rp140.000 · ', $rows['Pembayaran terakhir']);
        $this->assertStringEndsWith(', tunai', $rows['Pembayaran terakhir']);
        $this->assertSame('1 kali', $rows['Datang bulan ini']);
        $this->assertSame('081316891965', $rows['No. HP']);
    }

    public function test_peluang_ringkasan_ajari_dan_riwayat_chat(): void
    {
        $m = $this->member();
        Http::fake([
            'ai.test/admin/peluang' => Http::response([
                'calon' => [['user_id' => 'tg:5', 'nama' => 'Arif', 'kanal' => 'Telegram', 'pesan_asli' => 'Paket berapa kak?', 'waktu' => '2026-12-08T19:20:00', 'draf' => 'Halo Kak Arif!']],
                'perpanjang' => [['user_id' => 'web:' . $m->id, 'nama' => 'Sinta Dewi', 'kanal' => 'Web', 'status_member' => ['label' => 'Habis 3 hari lagi', 'warna' => 'kuning'], 'pesan_asli' => null, 'waktu' => null, 'draf' => 'Halo Kak Sinta']],
            ]),
            'ai.test/admin/ringkasan*' => Http::response(['total_pesan' => 51, 'dijawab_prima' => 46, 'perlu_admin' => 5, 'menit_dihemat' => 92,
                'rata_balas_admin_menit' => 21, 'member_pernah_chat' => 1, 'per_jam' => [['jam' => 6, 'jumlah' => 0], ['jam' => 7, 'jumlah' => 4]],
                'topik' => [['nama' => 'Jam buka', 'jumlah' => 3]]]),
            'ai.test/admin/belum-terjawab*' => Http::response(['pertanyaan' => [['kunci' => 'parkir', 'contoh' => 'Parkir motor bayar ga?', 'jumlah' => 2, 'orang' => 2, 'terakhir' => '2026-12-10T08:00:00']]]),
            'ai.test/admin/riwayat-chat*' => Http::response(['pesan' => [['log_id' => 9, 'waktu' => '2026-12-10T09:31:00', 'user_id' => 'web:1', 'nama' => 'Sinta', 'kanal' => 'Web', 'pesan' => 'Minggu buka?', 'ditangani' => 'Dijawab Prima', 'topik' => null]]]),
            'ai.test/*' => Http::response(['ok' => true]),
        ]);

        $this->admin()->getJson('/admin/chat/peluang')->assertOk()
            ->assertJsonPath('calon.0.aksi', 'Kirim ajakan')->assertJsonPath('calon.0.tag', 'Belum terdaftar')
            ->assertJsonPath('perpanjang.0.aksi', 'Tawarkan perpanjangan')->assertJsonPath('perpanjang.0.tag_warna', 'amber');
        $this->admin()->postJson('/admin/chat/peluang/kirim', ['orang' => 'tg:5', 'jenis' => 'calon', 'text' => 'Halo Kak Arif!'])->assertOk();
        $this->admin()->postJson('/admin/chat/peluang/lewati', ['orang' => 'web:' . $m->id, 'jenis' => 'perpanjang'])->assertOk();
        $this->admin()->postJson('/admin/chat/peluang/kirim', ['orang' => 'tg:5', 'jenis' => 'lain', 'text' => 'x'])->assertStatus(422);

        $r = $this->admin()->getJson('/admin/chat/ringkasan?periode=minggu')->assertOk();
        $this->assertSame(['Chat dijawab Prima sendiri', '46 dari 51'], [$r->json('kpi.0.label'), $r->json('kpi.0.nilai')]);
        $this->assertSame('± 1,5 jam', $r->json('kpi.1.nilai'));
        $this->assertSame('21 menit', $r->json('kpi.2.nilai'));
        $this->assertSame('1 dari 1', $r->json('kpi.3.nilai'));
        $r->assertJsonPath('belum_terjawab.0.contoh', 'Parkir motor bayar ga?')->assertJsonPath('kata_periode', 'dalam 7 hari terakhir');

        $this->admin()->postJson('/admin/chat/ajari', ['pertanyaan' => 'Parkir motor bayar ga?', 'jawaban' => 'Gratis, Kak.', 'kunci' => 'parkir'])->assertOk();
        $this->admin()->postJson('/admin/chat/abaikan', ['kunci' => 'parkir'])->assertOk();
        $this->admin()->getJson('/admin/chat/riwayat-chat?cari=minggu')->assertOk()
            ->assertJsonPath('pesan.0.topik', 'Lainnya')->assertJsonPath('pesan.0.oleh_warna', 'cyan');
        $this->admin()->postJson('/admin/chat/kirim', ['orang' => 'web:1', 'text' => 'Halo Kak'])->assertOk();

        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/admin/peluang/kirim' && $r['user_id'] === 'tg:5' && $r['jenis'] === 'calon');
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://ai.test/admin/belum-terjawab?') && (int) $r['hari'] === 7);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/admin/ajari' && $r['kunci'] === 'parkir' && $r['jawaban'] === 'Gratis, Kak.');
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://ai.test/admin/riwayat-chat?') && (int) $r['hari'] === 30 && $r['cari'] === 'minggu');
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/admin/kirim' && $r['user_id'] === 'web:1');
    }
}
