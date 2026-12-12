<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Widget Prima di dashboard member, serta di landing, login, dan register untuk pengunjung yang belum login.
 * Browser memanggil route ini (fetch JSON + CSRF), lalu Laravel meneruskannya ke ai-service dengan data
 * member yang sedang login, atau dengan identitas tamu "web:tamu-<acak>" dari cookie terenkripsi.
 * Respons dirapikan: hanya teks balasan, tombol, dan mode admin yang dikirim ke browser.
 */
class PrimaController extends Controller
{
    /** Awalan payload tombol yang dimengerti widget (lihat ai-service/app/templates.py). */
    private const AWALAN_TOMBOL = ['menu:', 'intent:', 'admin:kembali', 'url:'];

    /** Cookie identitas tamu: nilai acak (ULID), dienkripsi Laravel, berlaku 30 hari. */
    public const COOKIE_TAMU = 'prima_tamu';

    private const UMUR_COOKIE_MENIT = 60 * 24 * 30;

    public function __construct(private AiService $ai)
    {
    }

    /**
     * Panel dibuka pertama kali: sapaan + menu (POST /menu start) dan riwayat chat.
     * Bila member sedang di mode admin, sapaan dilewati, karena /menu start ikut mengakhiri mode admin.
     */
    public function buka(): JsonResponse
    {
        $m = $this->siapa();
        $status = $this->ai->statusAdmin($m);
        if (!$status['ok']) {
            return $this->gagal($status);
        }
        $modeAdmin = (bool) ($status['data']['mode_admin'] ?? false);

        $sapaan = null;
        if (!$modeAdmin) {
            $hasil = $this->ai->menu($m, 'start');
            if (!$hasil['ok']) {
                return $this->gagal($hasil);
            }
            $sapaan = $this->balasan($hasil['data'] ?? []);
        }

        $riwayat = $this->ai->riwayat($m);
        $r = $riwayat['ok'] ? $this->rapikanRiwayat($riwayat['data'] ?? []) : ['pesan' => [], 'ada_lebih_lama' => false, 'sebelum' => null];

        return response()->json([
            'ok'         => true,
            'mode_admin' => $modeAdmin,
            'sapaan'     => $sapaan,
            'menu'       => $sapaan['buttons'] ?? [],
            'terakhir'   => collect($r['pesan'])->max('id') ?? 0,
        ] + $r);
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text'         => 'required|string|max:500',
            'intent_paksa' => ['nullable', 'string', 'max:50', 'regex:/^[a-z_]+$/'],
        ], [
            'text.required' => 'Tulis pesannya dulu ya.',
            'text.max'      => 'Pesannya terlalu panjang, maksimal 500 karakter.',
        ]);

        return $this->jawab($this->ai->chat($this->siapa(), trim($data['text']), $data['intent_paksa'] ?? null));
    }

    public function menu(Request $request): JsonResponse
    {
        $pilihan = $request->validate([
            'pilihan' => 'required|in:start,menu,info_gym,tips_kebugaran,cek_membership,chat_admin',
        ])['pilihan'];

        return $this->jawab($this->ai->menu($this->siapa(), $pilihan));
    }

    /** Tombol "Kembali ke Prima" saat sedang chat dengan admin. */
    public function kembali(): JsonResponse
    {
        return $this->jawab($this->ai->kembaliKePrima($this->siapa()));
    }

    public function riwayat(Request $request): JsonResponse
    {
        $sebelum = $request->validate(['sebelum' => 'nullable|integer|min:1'])['sebelum'] ?? null;
        $hasil = $this->ai->riwayat($this->siapa(), $sebelum !== null ? (int) $sebelum : null);

        return $hasil['ok']
            ? response()->json(['ok' => true] + $this->rapikanRiwayat($hasil['data'] ?? []))
            : $this->gagal($hasil);
    }

    /** Balasan admin yang belum tampil (dipanggil tiap 10 detik selama panel terbuka). */
    public function pesanBaru(Request $request): JsonResponse
    {
        $setelah = (int) ($request->validate(['setelah' => 'nullable|integer|min:0'])['setelah'] ?? 0);
        $hasil = $this->ai->pesanBaru($this->siapa(), $setelah);
        if (!$hasil['ok']) {
            return $this->gagal($hasil);
        }

        $pesan = collect($hasil['data']['pesan'] ?? [])->map(fn (array $p) => [
            'id'    => $p['log_id'],
            'waktu' => $p['waktu'],
            'dari'  => $p['dari'] === 'admin' ? 'admin' : 'prima',
            'teks'  => $p['teks'] ?? '',
        ])->values()->all();

        return response()->json(['ok' => true, 'pesan' => $pesan, 'terakhir' => (int) ($hasil['data']['terakhir'] ?? $setelah)]);
    }

    // ---------- bantuan ----------

    /**
     * Member yang login, atau user_id tamu. Di route tamu, member yang sedang login tetap memakai
     * identitasnya sendiri. Cookie tamu dibuat sekali lalu dipakai ulang supaya riwayat tetap ada.
     */
    private function siapa(): Member|string
    {
        $member = Auth::guard('member')->user();
        if ($member) {
            return $member;
        }

        // disimpan per request (bukan di properti controller, yang bisa dipakai ulang antar-request)
        $request = request();
        if (!$request->attributes->has(self::COOKIE_TAMU)) {
            $acak = (string) $request->cookie(self::COOKIE_TAMU);
            if (!preg_match('/^[0-9a-z]{26}$/', $acak)) {
                $acak = Str::lower((string) Str::ulid());
                Cookie::queue(Cookie::make(self::COOKIE_TAMU, $acak, self::UMUR_COOKIE_MENIT, null, null, null, true, false, 'lax'));
            }
            $request->attributes->set(self::COOKIE_TAMU, AiService::userIdTamu($acak));
        }

        return $request->attributes->get(self::COOKIE_TAMU);
    }

    private function jawab(array $hasil): JsonResponse
    {
        return $hasil['ok']
            ? response()->json(['ok' => true] + $this->balasan($hasil['data'] ?? []))
            : $this->gagal($hasil);
    }

    private function gagal(array $hasil): JsonResponse
    {
        $status = in_array($hasil['status'], [400, 404], true) ? $hasil['status'] : 503;

        return response()->json(['ok' => false, 'pesan' => $hasil['pesan'] ?? AiService::PESAN_GAGAL], $status);
    }

    /** Hanya yang perlu ditampilkan; field pengecekan ai-service tidak dikirim ke browser. */
    private function balasan(array $d): array
    {
        $buttons = collect($d['buttons'] ?? [])
            ->filter(fn ($b) => is_array($b) && isset($b['label'], $b['payload'])
                && collect(self::AWALAN_TOMBOL)->contains(fn ($a) => str_starts_with((string) $b['payload'], $a)))
            ->map(fn ($b) => ['label' => (string) $b['label'], 'payload' => (string) $b['payload']])
            ->values()->all();

        return [
            'reply'      => (string) ($d['reply'] ?? ''),
            'buttons'    => $buttons,
            'mode_admin' => (bool) ($d['mode_admin'] ?? false),
        ];
    }

    private function rapikanRiwayat(array $d): array
    {
        return [
            'pesan' => collect($d['pesan'] ?? [])->map(fn (array $p) => [
                'id'    => $p['log_id'],
                'waktu' => $p['waktu'],
                'dari'  => in_array($p['dari'], ['member', 'admin'], true) ? $p['dari'] : 'prima',
                'teks'  => $p['teks'] ?? '',
            ])->values()->all(),
            'ada_lebih_lama' => (bool) ($d['ada_lebih_lama'] ?? false),
            'sebelum'        => $d['sebelum_berikutnya'] ?? null,
        ];
    }
}
