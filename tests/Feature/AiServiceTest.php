<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Services\AiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ai.url' => 'http://ai.test', 'services.ai.key' => 'kunci-uji']);
    }

    private function member(array $data = []): Member
    {
        return Member::create(array_merge([
            'member_code'    => '017',
            'full_name'      => 'SINTA DEWI',
            'phone'          => '081316891965',
            'email'          => 'sinta@example.com',
            'password'       => 'rahasia123',
            'category'       => 'general',
            'start_date'     => '2026-10-04',
            'end_date'       => '2027-01-04',
            'status'         => 'active',
            'payment_status' => 'paid',
        ], $data));
    }

    public function test_data_member_aktif_dikirim_sesuai_kontrak(): void
    {
        $member = $this->member();

        $this->assertSame([
            'nama'      => 'SINTA DEWI',
            'no_member' => '017',
            'no_hp'     => '081316891965',
            'berakhir'  => '2027-01-04',
            'status'    => 'active',
        ], AiService::dataMember($member));
        $this->assertSame('web:' . $member->id, AiService::userId($member));
    }

    public function test_pendaftar_yang_belum_aktif_dikirim_tanpa_tanggal_berakhir(): void
    {
        $member = $this->member([
            'member_code' => '120', 'email' => 'baru@example.com',
            'start_date' => null, 'end_date' => null, 'status' => 'pending', 'payment_status' => 'unpaid',
        ]);

        $data = AiService::dataMember($member);
        $this->assertNull($data['berakhir']);
        $this->assertSame('pending', $data['status']);
        $this->assertNull(AiService::dataMember(null));
    }

    public function test_chat_mengirim_kunci_user_id_profil_dan_intent_paksa(): void
    {
        Http::fake(['ai.test/chat' => Http::response(['reply' => 'Halo **Sinta**', 'buttons' => [], 'mode_admin' => false])]);
        $member = $this->member();

        $hasil = app(AiService::class)->chat($member, 'membership aku sampai kapan?', 'cek_membership');

        $this->assertTrue($hasil['ok']);
        $this->assertSame('Halo **Sinta**', $hasil['data']['reply']);
        Http::assertSent(function (Request $request) use ($member) {
            return $request->url() === 'http://ai.test/chat'
                && $request->method() === 'POST'
                && $request->hasHeader('X-Admin-Key', 'kunci-uji')
                && $request['user_id'] === 'web:' . $member->id
                && $request['text'] === 'membership aku sampai kapan?'
                && $request['intent_paksa'] === 'cek_membership'
                && $request['first_name'] === 'SINTA'
                && $request['nama_lengkap'] === 'SINTA DEWI'
                && $request['member']['no_member'] === '017'
                && $request['member']['berakhir'] === '2027-01-04';
        });
    }

    public function test_menu_riwayat_pesan_baru_dan_kembali_ke_prima_memakai_endpoint_yang_benar(): void
    {
        Http::fake(['ai.test/*' => Http::response(['ok' => true])]);
        $member = $this->member();
        $ai = app(AiService::class);
        $uid = 'web:' . $member->id;

        $ai->menu($member, 'start');
        $ai->riwayat($member);
        $ai->pesanBaru($member, 42);
        $ai->kembaliKePrima($member);

        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/menu' && $r['pilihan'] === 'start' && $r['user_id'] === $uid && array_key_exists('member', $r->data()));
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && str_starts_with($r->url(), 'http://ai.test/chat/riwayat?') && $r['user_id'] === $uid && (int) $r['limit'] === 30);
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && str_starts_with($r->url(), 'http://ai.test/chat/pesan-baru?') && (int) $r['setelah'] === 42);
        Http::assertSent(fn (Request $r) => $r->url() === 'http://ai.test/handoff/end' && $r['oleh'] === 'member' && $r['user_id'] === $uid);
    }

    public function test_tanpa_kunci_header_tidak_dikirim(): void
    {
        config(['services.ai.key' => '']);
        Http::fake(['ai.test/*' => Http::response(['status' => 'ok'])]);

        app(AiService::class)->get('/health');

        Http::assertSent(fn (Request $r) => !$r->hasHeader('X-Admin-Key'));
    }

    public function test_ai_service_mati_memberi_pesan_ramah(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $hasil = app(AiService::class)->chat($this->member(), 'halo');

        $this->assertFalse($hasil['ok']);
        $this->assertSame(0, $hasil['status']);
        $this->assertSame('Prima sedang tidak bisa dihubungi, coba lagi sebentar lagi.', $hasil['pesan']);
    }

    public function test_error_server_dan_kunci_salah_memberi_pesan_ramah(): void
    {
        Http::fakeSequence('ai.test/*')
            ->push(['error' => ['code' => 'INTERNAL_ERROR', 'message' => 'Terjadi kesalahan di server.']], 500)
            ->push(['error' => ['code' => 'UNAUTHORIZED', 'message' => 'Kunci layanan salah atau tidak ada.']], 401)
            ->push(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Format request tidak sesuai.']], 422);
        $ai = app(AiService::class);

        foreach ([500, 401, 422] as $status) {
            $hasil = $ai->get('/admin/ringkasan');
            $this->assertFalse($hasil['ok']);
            $this->assertSame($status, $hasil['status']);
            $this->assertSame(AiService::PESAN_GAGAL, $hasil['pesan']);
        }
    }

    public function test_pesan_400_dan_404_dari_ai_service_diteruskan(): void
    {
        Http::fakeSequence('ai.test/*')
            ->push(['error' => ['code' => 'INVALID_INPUT', 'message' => 'Teks maksimal 500 karakter.']], 400)
            ->push(['error' => ['code' => 'NOT_FOUND', 'message' => 'Percakapan tidak ditemukan.']], 404);
        $ai = app(AiService::class);

        $this->assertSame('Teks maksimal 500 karakter.', $ai->chat($this->member(), str_repeat('a', 501))['pesan']);
        $this->assertSame('Percakapan tidak ditemukan.', $ai->post('/admin/percakapan/99/balas', ['text' => 'halo'])['pesan']);
    }
}
