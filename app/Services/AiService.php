<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Penghubung Laravel ke ai-service (Prima dan API menu Chat admin).
 * Kontrak lengkap: ai-service/docs/API_HALAMAN_CHAT.md.
 *
 * Setiap pemanggilan mengembalikan array yang sama bentuknya:
 *   ['ok' => bool, 'status' => int, 'data' => array|null, 'pesan' => string|null]
 * Bila ai-service mati, lambat, atau error, 'ok' bernilai false dan 'pesan' berisi kalimat
 * ramah yang aman ditampilkan, jadi pemanggil tidak perlu menangkap exception sendiri.
 */
class AiService
{
    public const PESAN_GAGAL = 'Prima sedang tidak bisa dihubungi, coba lagi sebentar lagi.';

    public const TIMEOUT_DETIK = 15;

    // ---------- data member dari user yang login ----------

    public static function userId(Member $member): string
    {
        return 'web:' . $member->id;
    }

    /**
     * Data member untuk field "member". Akun login di web ini adalah baris tabel members
     * (disinkron dari Google Sheet gym), jadi null hanya bila tidak ada member sama sekali.
     * Pendaftar yang belum aktif tetap dikirim dengan berakhir null dan status "pending".
     */
    public static function dataMember(?Member $member): ?array
    {
        if (!$member) {
            return null;
        }

        return [
            'nama'      => (string) $member->full_name,
            'no_member' => $member->member_code ?: null,
            'no_hp'     => $member->phone ?: null,
            'berakhir'  => $member->end_date?->toDateString(),
            'status'    => $member->status ?: null,
        ];
    }

    /** Nama akun dan data member yang ikut di POST /chat, /menu, dan /handoff. */
    public static function profil(Member $member): array
    {
        $nama = trim((string) $member->full_name);

        return [
            'first_name'   => $nama !== '' ? strtok($nama, ' ') : null,
            'nama_lengkap' => $nama !== '' ? $nama : null,
            'member'       => static::dataMember($member),
        ];
    }

    // ---------- Prima di web member ----------

    public function chat(Member $member, string $text, ?string $intentPaksa = null): array
    {
        $body = ['user_id' => static::userId($member), 'text' => $text] + static::profil($member);
        if ($intentPaksa !== null && $intentPaksa !== '') {
            $body['intent_paksa'] = $intentPaksa;
        }

        return $this->post('/chat', $body);
    }

    public function menu(Member $member, string $pilihan): array
    {
        return $this->post('/menu', ['user_id' => static::userId($member), 'pilihan' => $pilihan] + static::profil($member));
    }

    /** Member menekan "Kembali ke Prima". */
    public function kembaliKePrima(Member $member): array
    {
        return $this->post('/handoff/end', ['oleh' => 'member', 'user_id' => static::userId($member)]);
    }

    public function riwayat(Member $member, ?int $sebelum = null, int $limit = 30): array
    {
        return $this->get('/chat/riwayat', array_filter([
            'user_id' => static::userId($member),
            'sebelum' => $sebelum,
            'limit'   => $limit,
        ], fn ($v) => $v !== null));
    }

    public function pesanBaru(Member $member, int $setelah = 0): array
    {
        return $this->get('/chat/pesan-baru', ['user_id' => static::userId($member), 'setelah' => $setelah]);
    }

    // ---------- pemanggilan umum (dipakai juga oleh menu Chat admin) ----------

    public function get(string $path, array $query = []): array
    {
        return $this->kirim('get', $path, $query);
    }

    public function post(string $path, array $data = []): array
    {
        return $this->kirim('post', $path, $data);
    }

    public function put(string $path, array $data = []): array
    {
        return $this->kirim('put', $path, $data);
    }

    public function delete(string $path, array $data = []): array
    {
        return $this->kirim('delete', $path, $data);
    }

    protected function http(): PendingRequest
    {
        $request = Http::baseUrl(rtrim((string) config('services.ai.url'), '/'))
            ->acceptJson()
            ->asJson()
            ->timeout(static::TIMEOUT_DETIK);

        $key = (string) config('services.ai.key');
        if ($key !== '') {
            $request = $request->withHeaders(['X-Admin-Key' => $key]);
        }

        return $request;
    }

    protected function kirim(string $method, string $path, array $data): array
    {
        try {
            $response = $this->http()->{$method}('/' . ltrim($path, '/'), $data);
        } catch (Throwable $e) {
            Log::warning('ai-service tidak bisa dihubungi', ['path' => $path, 'error' => $e->getMessage()]);

            return $this->gagal(0);
        }

        $json = $response->json();
        $json = is_array($json) ? $json : null;

        if ($response->successful()) {
            return ['ok' => true, 'status' => $response->status(), 'data' => $json, 'pesan' => null];
        }

        Log::warning('ai-service membalas error', [
            'path'   => $path,
            'status' => $response->status(),
            'code'   => $json['error']['code'] ?? null,
        ]);

        // 400/404: pesan dari ai-service berbahasa Indonesia dan aman ditampilkan
        // (mis. "Teks maksimal 500 karakter.", "Percakapan tidak ditemukan.").
        // 401 (kunci salah), 422 (format request), 503 (model belum siap), dan 5xx memakai pesan ramah.
        $pesanLayanan = $json['error']['message'] ?? null;
        if (in_array($response->status(), [400, 404], true) && is_string($pesanLayanan) && $pesanLayanan !== '') {
            return ['ok' => false, 'status' => $response->status(), 'data' => $json, 'pesan' => $pesanLayanan];
        }

        return $this->gagal($response->status());
    }

    protected function gagal(int $status): array
    {
        return ['ok' => false, 'status' => $status, 'data' => null, 'pesan' => static::PESAN_GAGAL];
    }
}
