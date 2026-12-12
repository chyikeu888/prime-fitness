<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Widget Prima untuk member (dashboard member) dan pengunjung umum (halaman publik).
 * Browser memanggil route ini (fetch JSON + CSRF), lalu Laravel meneruskannya ke ai-service.
 * Member memakai user_id "web:<member_id>" beserta profil member; guest memakai "guest:<session_token>"
 * dengan member=null sehingga guest tidak bisa mengakses data akun/membership member mana pun.
 */
class PrimaController extends Controller
{
    /** Awalan payload tombol yang dimengerti widget (lihat ai-service/app/templates.py). */
    private const AWALAN_TOMBOL = ['menu:', 'intent:', 'admin:kembali', 'url:'];

    private const TOMBOL_KHUSUS_MEMBER = ['menu:cek_membership', 'intent:periksa_status_membership'];

    public function __construct(private AiService $ai)
    {
    }

    // ---------- Member Endpoints ----------

    public function buka(): JsonResponse
    {
        $m = $this->member();

        return $this->bukaForContext(
            AiService::userId($m),
            fn () => $this->ai->menu($m, 'start'),
            fn () => $this->ai->riwayat($m),
            false
        );
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $this->validateChat($request);

        return $this->jawab($this->ai->chat($this->member(), trim($data['text']), $data['intent_paksa'] ?? null));
    }

    public function menu(Request $request): JsonResponse
    {
        $pilihan = $request->validate([
            'pilihan' => 'required|in:start,menu,info_gym,tips_kebugaran,cek_membership,chat_admin',
        ])['pilihan'];

        return $this->jawab($this->ai->menu($this->member(), $pilihan));
    }

    public function kembali(): JsonResponse
    {
        return $this->jawab($this->ai->kembaliKePrima($this->member()));
    }

    public function riwayat(Request $request): JsonResponse
    {
        $sebelum = $request->validate(['sebelum' => 'nullable|integer|min:1'])['sebelum'] ?? null;

        return $this->riwayatResponse($this->ai->riwayat($this->member(), $sebelum !== null ? (int) $sebelum : null));
    }

    public function pesanBaru(Request $request): JsonResponse
    {
        $setelah = (int) ($request->validate(['setelah' => 'nullable|integer|min:0'])['setelah'] ?? 0);

        return $this->pesanBaruResponse($this->ai->pesanBaru($this->member(), $setelah), $setelah);
    }

    // ---------- Guest Endpoints (Halaman Publik) ----------

    public function guestBuka(Request $request): JsonResponse
    {
        $guestId = $this->guestId($request);

        return $this->bukaForContext(
            AiService::guestUserId($guestId),
            fn () => $this->ai->menuGuest($guestId, 'start'),
            fn () => $this->ai->riwayatGuest($guestId),
            true
        );
    }

    public function guestChat(Request $request): JsonResponse
    {
        $data = $this->validateChat($request);
        $intentPaksa = $data['intent_paksa'] ?? null;

        if ($intentPaksa === 'periksa_status_membership') {
            return response()->json([
                'ok'    => false,
                'pesan' => 'Fitur cek status membership hanya tersedia untuk member yang sudah masuk.',
            ], 403);
        }

        $guestId = $this->guestId($request);

        return $this->jawab($this->ai->chatGuest($guestId, trim($data['text']), $intentPaksa), true);
    }

    public function guestMenu(Request $request): JsonResponse
    {
        $pilihan = $request->validate([
            'pilihan' => 'required|in:start,menu,info_gym,tips_kebugaran,chat_admin',
        ], [
            'pilihan.in' => 'Menu ini hanya tersedia untuk member yang sudah masuk.',
        ])['pilihan'];

        $guestId = $this->guestId($request);

        return $this->jawab($this->ai->menuGuest($guestId, $pilihan), true);
    }

    public function guestKembali(Request $request): JsonResponse
    {
        return $this->jawab($this->ai->kembaliKePrimaGuest($this->guestId($request)), true);
    }

    public function guestRiwayat(Request $request): JsonResponse
    {
        $sebelum = $request->validate(['sebelum' => 'nullable|integer|min:1'])['sebelum'] ?? null;

        return $this->riwayatResponse(
            $this->ai->riwayatGuest($this->guestId($request), $sebelum !== null ? (int) $sebelum : null)
        );
    }

    public function guestPesanBaru(Request $request): JsonResponse
    {
        $setelah = (int) ($request->validate(['setelah' => 'nullable|integer|min:0'])['setelah'] ?? 0);

        return $this->pesanBaruResponse($this->ai->pesanBaruGuest($this->guestId($request), $setelah), $setelah);
    }

    // ---------- bantuan ----------

    private function member(): Member
    {
        return Auth::guard('member')->user();
    }

    private function guestId(Request $request): string
    {
        $id = $request->session()->get('prima_guest_id');
        if (!is_string($id) || $id === '') {
            $id = Str::random(24);
            $request->session()->put('prima_guest_id', $id);
        }

        return $id;
    }

    private function validateChat(Request $request): array
    {
        return $request->validate([
            'text'         => 'required|string|max:500',
            'intent_paksa' => ['nullable', 'string', 'max:50', 'regex:/^[a-z_]+$/'],
        ], [
            'text.required' => 'Tulis pesannya dulu ya.',
            'text.max'      => 'Pesannya terlalu panjang, maksimal 500 karakter.',
        ]);
    }

    private function bukaForContext(string $aiUserId, callable $startMenu, callable $fetchRiwayat, bool $isGuest): JsonResponse
    {
        $status = $this->ai->get('/handoff/status', ['user_id' => $aiUserId]);
        if (!$status['ok']) {
            return $this->gagal($status);
        }
        $modeAdmin = (bool) ($status['data']['mode_admin'] ?? false);

        $sapaan = null;
        if (!$modeAdmin) {
            $hasil = $startMenu();
            if (!$hasil['ok']) {
                return $this->gagal($hasil);
            }
            $sapaan = $this->balasan($hasil['data'] ?? [], $isGuest);
        }

        $riwayat = $fetchRiwayat();
        $r = $riwayat['ok'] ? $this->rapikanRiwayat($riwayat['data'] ?? []) : ['pesan' => [], 'ada_lebih_lama' => false, 'sebelum' => null];

        return response()->json([
            'ok'         => true,
            'mode_admin' => $modeAdmin,
            'sapaan'     => $sapaan,
            'menu'       => $sapaan['buttons'] ?? [],
            'terakhir'   => collect($r['pesan'])->max('id') ?? 0,
        ] + $r);
    }

    private function riwayatResponse(array $hasil): JsonResponse
    {
        return $hasil['ok']
            ? response()->json(['ok' => true] + $this->rapikanRiwayat($hasil['data'] ?? []))
            : $this->gagal($hasil);
    }

    private function pesanBaruResponse(array $hasil, int $setelah): JsonResponse
    {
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

    private function jawab(array $hasil, bool $isGuest = false): JsonResponse
    {
        return $hasil['ok']
            ? response()->json(['ok' => true] + $this->balasan($hasil['data'] ?? [], $isGuest))
            : $this->gagal($hasil);
    }

    private function gagal(array $hasil): JsonResponse
    {
        $status = in_array($hasil['status'], [400, 404], true) ? $hasil['status'] : 503;

        return response()->json(['ok' => false, 'pesan' => $hasil['pesan'] ?? AiService::PESAN_GAGAL], $status);
    }

    /** Hanya yang perlu ditampilkan; field pengecekan ai-service tidak dikirim ke browser. */
    private function balasan(array $d, bool $isGuest = false): array
    {
        $buttons = collect($d['buttons'] ?? [])
            ->filter(function ($b) use ($isGuest) {
                if (!is_array($b) || !isset($b['label'], $b['payload'])) {
                    return false;
                }
                $payload = (string) $b['payload'];
                if ($isGuest && in_array($payload, self::TOMBOL_KHUSUS_MEMBER, true)) {
                    return false;
                }

                return collect(self::AWALAN_TOMBOL)->contains(fn ($a) => str_starts_with($payload, $a));
            })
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
