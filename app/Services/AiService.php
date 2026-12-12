<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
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

    public static function guestUserId(string $guestSessionId): string
    {
        return 'guest:' . $guestSessionId;
    }

    public static function guestProfil(): array
    {
        return [
            'first_name'   => null,
            'nama_lengkap' => 'Pengunjung Web',
            'member'       => null,
        ];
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

    // ---------- Prima untuk pengunjung umum (guest) ----------

    public function chatGuest(string $guestSessionId, string $text, ?string $intentPaksa = null): array
    {
        $body = ['user_id' => static::guestUserId($guestSessionId), 'text' => $text] + static::guestProfil();
        if ($intentPaksa !== null && $intentPaksa !== '') {
            $body['intent_paksa'] = $intentPaksa;
        }

        return $this->post('/chat', $body);
    }

    public function menuGuest(string $guestSessionId, string $pilihan): array
    {
        return $this->post('/menu', [
            'user_id' => static::guestUserId($guestSessionId),
            'pilihan' => $pilihan,
        ] + static::guestProfil());
    }

    public function kembaliKePrimaGuest(string $guestSessionId): array
    {
        return $this->post('/handoff/end', [
            'oleh'    => 'member',
            'user_id' => static::guestUserId($guestSessionId),
        ]);
    }

    public function riwayatGuest(string $guestSessionId, ?int $sebelum = null, int $limit = 30): array
    {
        return $this->get('/chat/riwayat', array_filter([
            'user_id' => static::guestUserId($guestSessionId),
            'sebelum' => $sebelum,
            'limit'   => $limit,
        ], fn ($v) => $v !== null));
    }

    public function pesanBaruGuest(string $guestSessionId, int $setelah = 0): array
    {
        return $this->get('/chat/pesan-baru', [
            'user_id' => static::guestUserId($guestSessionId),
            'setelah' => $setelah,
        ]);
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

    // ---------- angka merah menu Chat ----------

    public const CACHE_PERLU_DIBALAS = 'ai.chat.perlu_dibalas';

    /**
     * Jumlah chat yang masih menunggu balasan admin (tab Perlu dibalas, belum dibalas).
     * Disimpan 30 detik supaya sidebar tidak memanggil ai-service di setiap halaman admin.
     * Null bila ai-service tidak bisa dihubungi (badge disembunyikan). Timeout pendek, karena
     * sidebar tampil di semua halaman admin.
     */
    public function jumlahPerluDibalas(): ?int
    {
        return Cache::remember(static::CACHE_PERLU_DIBALAS, 30, function () {
            $hasil = $this->kirim('get', '/admin/percakapan', ['status' => 'Baru'], 4);
            if (!$hasil['ok']) {
                return null;
            }

            return collect($hasil['data']['percakapan'] ?? [])
                ->where('sudah_dibalas', false)
                ->count();
        });
    }

    public function lupakanJumlahPerluDibalas(): void
    {
        Cache::forget(static::CACHE_PERLU_DIBALAS);
    }

    protected function http(int $timeout = self::TIMEOUT_DETIK): PendingRequest
    {
        $request = Http::baseUrl(rtrim((string) config('services.ai.url'), '/'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(min(5, $timeout))
            ->timeout($timeout);

        $key = (string) config('services.ai.key');
        if ($key !== '') {
            $request = $request->withHeaders(['X-Admin-Key' => $key]);
        }

        return $request;
    }

    protected function kirim(string $method, string $path, array $data, int $timeout = self::TIMEOUT_DETIK): array
    {
        if (trim((string) config('services.ai.url')) === '') {
            return $this->gagal(0);
        }

        try {
            $response = $this->http($timeout)->{$method}('/' . ltrim($path, '/'), $data);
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
