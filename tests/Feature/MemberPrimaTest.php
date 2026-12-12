<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MemberPrimaTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();
        if (MembershipPlan::count() === 0) {
            $this->seed();
        }
        config(['services.ai.url' => 'http://ai.test', 'services.ai.key' => 'kunci-uji']);
        $this->member = Member::create([
            'member_code' => '017', 'full_name' => 'SINTA DEWI', 'phone' => '081316891965',
            'email' => 'sinta@example.com', 'password' => 'rahasia123', 'category' => 'student',
            'plan_id' => MembershipPlan::where('name', '1 Bulan')->value('id'),
            'start_date' => now()->subDays(27)->toDateString(), 'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'expiring', 'payment_status' => 'paid',
        ]);
    }

    private function sebagaiMember(): static
    {
        return $this->actingAs($this->member, 'member');
    }

    /** Respons ai-service lengkap dengan field pengecekan yang tidak boleh sampai ke browser. */
    private function balasanAi(array $data = []): array
    {
        return array_merge([
            'reply' => 'Halo Kak **Sinta**!', 'buttons' => [['label' => 'Info Gym', 'payload' => 'menu:info_gym']],
            'options' => ['Info Gym'], 'action' => 'answered', 'mode_admin' => false,
            'intent' => 'sapaan', 'confidence' => 0.91, 'intent_model' => 'intent-v2', 'top3' => [],
            'rute' => 'langsung', 'sumber' => 'template', 'gemini_relevan' => null, 'admin_notif' => null,
        ], $data);
    }

    public function test_route_prima_hanya_untuk_member_yang_login(): void
    {
        $this->postJson('/prima/chat', ['text' => 'halo'])->assertRedirect(route('login'));
        $this->postJson('/prima/buka')->assertRedirect(route('login'));
    }

    public function test_dashboard_menampilkan_tombol_prima_dan_sapaan_masa_aktif(): void
    {
        Http::fake(['*' => Http::response([], 200)]);

        $res = $this->sebagaiMember()->get('/dashboard')->assertOk();

        $res->assertSee('id="primaFab"', false)
            ->assertSee('Buka chat dengan Prima')
            ->assertSee('Hai Sinta, masa aktifmu tinggal 3 hari. Mau Prima bantu perpanjang?')
            ->assertDontSee('Telegram');
        // Tombol Perpanjang Membership milik fitur pembayaran tetap menuju halaman pembayaran
        $res->assertSee('href="' . route('member.payments') . '"', false);
        // dashboard tidak memanggil ai-service; Prima baru dihubungi saat panel dibuka
        $this->assertCount(0, collect(Http::recorded())->filter(fn ($r) => str_contains($r[0]->url(), 'ai.test')));
    }

    public function test_sapaan_tidak_tampil_bila_masa_aktif_masih_lama(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        $this->member->update(['end_date' => now()->addDays(40)->toDateString(), 'status' => 'active']);

        $this->sebagaiMember()->get('/dashboard')->assertOk()
            ->assertSee('id="primaFab"', false)
            ->assertDontSee('id="primaTeaser"', false);
    }

    public function test_buka_panel_memanggil_menu_start_dan_riwayat_dengan_data_member(): void
    {
        Http::fake([
            'ai.test/handoff/status*' => Http::response(['mode_admin' => false, 'tiket_id' => null]),
            'ai.test/menu' => Http::response($this->balasanAi(['buttons' => [
                ['label' => 'Info Gym', 'payload' => 'menu:info_gym'], ['label' => 'Tips Kebugaran', 'payload' => 'menu:tips_kebugaran'],
                ['label' => 'Cek Membership', 'payload' => 'menu:cek_membership'], ['label' => 'Chat Admin', 'payload' => 'menu:chat_admin'],
                ['label' => 'Aneh', 'payload' => 'rahasia:x'],
            ]])),
            'ai.test/chat/riwayat*' => Http::response(['pesan' => [
                ['log_id' => 7, 'waktu' => '2026-12-09T10:00:00', 'dari' => 'member', 'teks' => 'Jam buka?'],
                ['log_id' => 7, 'waktu' => '2026-12-09T10:00:00', 'dari' => 'prima', 'teks' => 'Buka 06.00'],
                ['log_id' => 9, 'waktu' => '2026-12-09T11:00:00', 'dari' => 'admin', 'teks' => 'Halo Kak'],
            ], 'ada_lebih_lama' => false, 'sebelum_berikutnya' => null]),
        ]);

        $res = $this->sebagaiMember()->postJson('/prima/buka')->assertOk()
            ->assertJsonPath('mode_admin', false)
            ->assertJsonPath('sapaan.reply', 'Halo Kak **Sinta**!')
            ->assertJsonCount(4, 'sapaan.buttons')
            ->assertJsonPath('menu.3.payload', 'menu:chat_admin')
            ->assertJsonPath('pesan.2.dari', 'admin')
            ->assertJsonPath('terakhir', 9);
        $this->assertArrayNotHasKey('intent', $res->json('sapaan'));
        $this->assertArrayNotHasKey('confidence', $res->json('sapaan'));

        $uid = 'web:' . $this->member->id;
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/menu' && $r['pilihan'] === 'start'
            && $r['user_id'] === $uid && $r['first_name'] === 'SINTA'
            && $r['member'] === ['nama' => 'SINTA DEWI', 'no_member' => '017', 'no_hp' => '081316891965',
                'berakhir' => now()->addDays(3)->toDateString(), 'status' => 'expiring']
            && $r->hasHeader('X-Admin-Key', 'kunci-uji'));
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://ai.test/chat/riwayat?') && $r['user_id'] === $uid);
    }

    public function test_buka_panel_saat_mode_admin_tidak_memanggil_menu_start(): void
    {
        Http::fake([
            'ai.test/handoff/status*' => Http::response(['mode_admin' => true, 'tiket_id' => 12]),
            'ai.test/chat/riwayat*' => Http::response(['pesan' => [], 'ada_lebih_lama' => false]),
            'ai.test/*' => Http::response($this->balasanAi()),
        ]);

        $this->sebagaiMember()->postJson('/prima/buka')->assertOk()
            ->assertJsonPath('mode_admin', true)->assertJsonPath('sapaan', null);

        Http::assertNotSent(fn (Request $r) => $r->url() === 'http://ai.test/menu');
    }

    public function test_kirim_pesan_dan_tombol_klarifikasi(): void
    {
        Http::fake(['ai.test/*' => Http::response($this->balasanAi([
            'reply' => 'Maksudnya yang mana, Kak?', 'action' => 'clarify',
            'buttons' => [['label' => 'Info gym', 'payload' => 'intent:informasi_gym'], ['label' => 'Bukan keduanya', 'payload' => 'intent:bukan_keduanya']],
        ]))]);

        $res = $this->sebagaiMember()->postJson('/prima/chat', ['text' => '  kapan bisa cuti?  '])->assertOk()
            ->assertExactJson(['ok' => true, 'reply' => 'Maksudnya yang mana, Kak?', 'mode_admin' => false, 'buttons' => [
                ['label' => 'Info gym', 'payload' => 'intent:informasi_gym'], ['label' => 'Bukan keduanya', 'payload' => 'intent:bukan_keduanya'],
            ]]);
        $this->sebagaiMember()->postJson('/prima/chat', ['text' => 'kapan bisa cuti?', 'intent_paksa' => 'bukan_keduanya'])->assertOk();

        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/chat' && $r['text'] === 'kapan bisa cuti?' && !isset($r['intent_paksa']));
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/chat' && ($r['intent_paksa'] ?? null) === 'bukan_keduanya');
    }

    public function test_validasi_pesan(): void
    {
        Http::fake();

        $this->sebagaiMember()->postJson('/prima/chat', ['text' => ''])->assertStatus(422)
            ->assertJsonValidationErrors(['text' => 'Tulis pesannya dulu ya.']);
        $this->sebagaiMember()->postJson('/prima/chat', ['text' => str_repeat('a', 501)])->assertStatus(422);
        $this->sebagaiMember()->postJson('/prima/chat', ['text' => 'halo', 'intent_paksa' => 'DROP TABLE'])->assertStatus(422);
        $this->sebagaiMember()->postJson('/prima/menu', ['pilihan' => 'hapus_semua'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_menu_kembali_ke_prima_dan_pesan_baru(): void
    {
        Http::fake([
            'ai.test/chat/pesan-baru*' => Http::response(['pesan' => [
                ['log_id' => 20, 'waktu' => '2026-12-10T10:00:00', 'dari' => 'admin', 'teks' => 'Bisa, Kak.'],
            ], 'terakhir' => 20]),
            'ai.test/*' => Http::response($this->balasanAi(['mode_admin' => true, 'buttons' => [['label' => 'Kembali ke Prima', 'payload' => 'admin:kembali']]])),
        ]);
        $uid = 'web:' . $this->member->id;

        $this->sebagaiMember()->postJson('/prima/menu', ['pilihan' => 'chat_admin'])->assertOk()->assertJsonPath('mode_admin', true);
        $this->sebagaiMember()->postJson('/prima/kembali')->assertOk();
        $this->sebagaiMember()->getJson('/prima/pesan-baru?setelah=9')->assertOk()
            ->assertJsonPath('pesan.0.dari', 'admin')->assertJsonPath('pesan.0.teks', 'Bisa, Kak.')->assertJsonPath('terakhir', 20);

        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/menu' && $r['pilihan'] === 'chat_admin');
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/handoff/end' && $r['oleh'] === 'member' && $r['user_id'] === $uid);
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://ai.test/chat/pesan-baru?') && (int) $r['setelah'] === 9 && $r['user_id'] === $uid);
    }

    public function test_ai_service_mati_memberi_pesan_ramah_bukan_error_500(): void
    {
        Http::fake(function (Request $r) {
            if (str_contains($r->url(), 'ai.test')) {
                throw new ConnectionException('Connection refused');
            }

            return Http::response([], 200);
        });

        $this->sebagaiMember()->get('/dashboard')->assertOk();
        foreach ([['POST', '/prima/buka', []], ['POST', '/prima/chat', ['text' => 'halo']], ['GET', '/prima/pesan-baru?setelah=0', []]] as [$m, $u, $d]) {
            $this->sebagaiMember()->json($m, $u, $d)->assertStatus(503)
                ->assertExactJson(['ok' => false, 'pesan' => 'Prima sedang tidak bisa dihubungi, coba lagi sebentar lagi.']);
        }
    }

    public function test_guest_melihat_widget_prima_di_landing_page_dan_bisa_bertanya_tanpa_login(): void
    {
        Http::fake([
            'http://ai.test/handoff/status*' => Http::response(['mode_admin' => false], 200),
            'http://ai.test/menu' => Http::response([
                'reply' => 'Halo, Kak! Ada yang bisa aku bantu?',
                'buttons' => [
                    ['label' => 'Info Gym', 'payload' => 'menu:info_gym'],
                    ['label' => 'Tips Kebugaran', 'payload' => 'menu:tips_kebugaran'],
                    ['label' => 'Cek Membership', 'payload' => 'menu:cek_membership'],
                    ['label' => 'Chat Admin', 'payload' => 'menu:chat_admin'],
                ],
                'mode_admin' => false,
            ], 200),
            'http://ai.test/chat/riwayat*' => Http::response(['pesan' => [], 'ada_lebih_lama' => false, 'sebelum_berikutnya' => null], 200),
            'http://ai.test/chat' => Http::response([
                'reply' => 'Prime Fitness buka setiap hari pukul 08.00-22.00 WIB. Paket mulai Rp160.000/bulan.',
                'buttons' => [],
                'mode_admin' => false,
            ], 200),
        ]);

        // Landing page publik menampilkan widget Prima dengan endpoint guest
        $this->get('/')
            ->assertOk()
            ->assertSee('id="primaFab"', false)
            ->assertSee('id="primaPanel"', false)
            ->assertSee('prima-guest', false);

        // Buka panel sebagai guest: tombol cek_membership disaring agar tidak muncul untuk guest
        $buka = $this->postJson('/prima-guest/buka')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mode_admin', false);

        $payloads = collect($buka->json('menu'))->pluck('payload')->all();
        $this->assertContains('menu:info_gym', $payloads);
        $this->assertNotContains('menu:cek_membership', $payloads);

        // Guest bertanya fasilitas/jam buka/harga paket
        $this->postJson('/prima-guest/chat', ['text' => 'Jam buka dan harga paket berapa?'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('reply', 'Prime Fitness buka setiap hari pukul 08.00-22.00 WIB. Paket mulai Rp160.000/bulan.');

        $this->postJson('/prima-guest/menu', ['pilihan' => 'info_gym'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/chat'
            && str_starts_with((string) $r['user_id'], 'guest:')
            && $r['member'] === null);
    }

    public function test_guest_tidak_bisa_mengakses_data_atau_endpoint_member_dan_konteks_terpisah(): void
    {
        Http::fake([
            'http://ai.test/chat' => Http::response(['reply' => 'Halo', 'buttons' => [], 'mode_admin' => false], 200),
        ]);

        // Guest ditolak mengakses endpoint member
        $this->postJson('/prima/buka')->assertRedirect('/login');
        $this->postJson('/prima/chat', ['text' => 'cek membership'])->assertRedirect('/login');

        // Guest ditolak mengakses menu cek_membership atau intent periksa_status_membership
        $this->postJson('/prima-guest/menu', ['pilihan' => 'cek_membership'])->assertStatus(422);
        $this->postJson('/prima-guest/chat', [
            'text' => 'cek status',
            'intent_paksa' => 'periksa_status_membership',
        ])->assertStatus(403);

        // Konteks percakapan guest vs member menggunakan prefix user_id yang berbeda
        $this->postJson('/prima-guest/chat', ['text' => 'info promo'])->assertOk();
        $this->sebagaiMember()->postJson('/prima/chat', ['text' => 'info promo'])->assertOk();

        $guestReq = null;
        $memberReq = null;
        Http::assertSent(function (Request $r) use (&$guestReq, &$memberReq) {
            if ($r->url() !== 'http://ai.test/chat') {
                return false;
            }
            if (str_starts_with((string) $r['user_id'], 'guest:')) {
                $guestReq = $r;
            }
            if ($r['user_id'] === 'web:' . $this->member->id) {
                $memberReq = $r;
            }
            return true;
        });

        $this->assertNotNull($guestReq);
        $this->assertNotNull($memberReq);
        $this->assertNull($guestReq['member']);
        $this->assertSame($this->member->member_code, $memberReq['member']['no_member']);
    }
}
