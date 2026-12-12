<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menu Chat admin: chat dari member dan calon member yang dibantu Prima.
 * Semua data chat ada di ai-service (lihat ai-service/docs/API_HALAMAN_CHAT.md); controller ini
 * meneruskan permintaan halaman lalu menyusun ulang datanya dalam bahasa awam untuk admin,
 * dilengkapi data member dari tabel members (paket, pembayaran, check-in).
 */
class ChatController extends Controller
{
    private const ZONA = 'Asia/Jakarta';

    private const WARNA_STATUS = ['hijau' => 'cyan', 'kuning' => 'amber', 'merah' => 'red', 'abu' => 'mute'];

    private const ALASAN = [
        'Keluhan'                   => ['Keluhan', 'red'],
        'Ingin bicara dengan admin' => ['Minta admin', 'amber'],
        'Membalas pengingat'        => ['Balasan pengingat', 'cyan'],
    ];

    private const DITANGANI = [
        'Dijawab Prima'        => 'cyan',
        'Diteruskan ke admin'  => 'amber',
        'Prima bertanya balik' => 'mute',
    ];

    public function __construct(private AiService $ai)
    {
    }

    // ---------- halaman ----------

    public function index()
    {
        $menunggu = $this->ai->jumlahPerluDibalas();
        $aktif = $menunggu !== null;
        $dijawabHariIni = null;

        if ($aktif) {
            $ringkas = $this->ai->get('/admin/ringkasan', ['periode' => 'hari']);
            $dijawabHariIni = $ringkas['ok'] ? (int) ($ringkas['data']['dijawab_prima'] ?? 0) : null;
        }

        if (!$aktif) {
            $headline = AiService::PESAN_GAGAL;
        } else {
            $awal = $dijawabHariIni !== null ? "Hari ini Prima sudah membalas {$dijawabHariIni} chat sendiri. " : '';
            $headline = $awal . ($menunggu > 0
                ? "{$menunggu} orang menunggu balasanmu."
                : 'Semua chat sudah terbalas. Prima melanjutkan sendiri.');
        }

        return view('admin.chat.index', [
            'aktif'    => $aktif,
            'menunggu' => (int) $menunggu,
            'headline' => $headline,
        ]);
    }

    // ---------- tab Perlu dibalas ----------

    public function percakapan(Request $request): JsonResponse
    {
        $status = $request->query('status') === 'Selesai' ? 'Selesai' : 'Baru';
        $hasil = $this->ai->get('/admin/percakapan', ['status' => $status]);

        return $this->jawab($hasil, function (array $data) use ($status) {
            $list = collect($data['percakapan'] ?? []);
            $members = $this->memberDari($list->pluck('user_id'));

            if ($status === 'Baru') {
                // samakan angka merah di sidebar dengan isi daftar terbaru
                $this->ai->lupakanJumlahPerluDibalas();
            }

            return ['percakapan' => $list->map(function (array $p) use ($members, $status) {
                [$alasan, $alasanWarna] = self::ALASAN[$p['alasan'] ?? ''] ?? [$p['alasan'] ?? 'Minta admin', 'amber'];
                $m = $members->get($p['user_id']);

                return [
                    'tiket'          => $p['tiket_id'],
                    'orang'          => $p['user_id'],
                    'nama'           => $p['nama'],
                    'inisial'        => $this->inisial($p['nama']),
                    'alasan'         => $alasan,
                    'alasan_warna'   => $alasanWarna,
                    ...$this->statusOrang($p, $m),
                    'ringkas'        => $p['pesan_terakhir'] ?? $p['pesan_pertama'] ?? '',
                    'menunggu_menit' => $p['menunggu_menit'],
                    'sudah_dibalas'  => (bool) ($p['sudah_dibalas'] ?? false),
                    'selesai'        => $status === 'Selesai',
                    'detail'         => $this->detailMember($m),
                ];
            })->values()->all()];
        });
    }

    public function riwayat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'orang'   => 'required|string|max:100',
            'sebelum' => 'nullable|integer|min:1',
        ]);

        $hasil = $this->ai->get('/admin/percakapan/' . rawurlencode($data['orang']) . '/riwayat', array_filter([
            'sebelum' => $data['sebelum'] ?? null,
            'limit'   => 30,
        ]));

        return $this->jawab($hasil, fn (array $d) => [
            'pesan'          => collect($d['pesan'] ?? [])->map(fn (array $p) => [
                'id'    => $p['log_id'],
                'waktu' => $p['waktu'],
                'dari'  => $p['dari'],
                'teks'  => $p['teks'] ?? '',
            ])->all(),
            'ada_lebih_lama' => (bool) ($d['ada_lebih_lama'] ?? false),
            'sebelum'        => $d['sebelum_berikutnya'] ?? null,
        ]);
    }

    public function balas(Request $request, int $tiket): JsonResponse
    {
        $data = $request->validate(['text' => 'required|string|max:2000'], $this->pesanValidasi());
        $hasil = $this->ai->post("/admin/percakapan/{$tiket}/balas", ['text' => trim($data['text'])]);
        $this->ai->lupakanJumlahPerluDibalas();

        return $this->jawab($hasil);
    }

    public function selesai(int $tiket): JsonResponse
    {
        $hasil = $this->ai->post("/admin/percakapan/{$tiket}/selesai?kabari_member=true");
        $this->ai->lupakanJumlahPerluDibalas();

        return $this->jawab($hasil);
    }

    public function saran(int $tiket): JsonResponse
    {
        return $this->jawab($this->ai->get("/admin/saran/{$tiket}"), fn (array $d) => [
            'saran'    => $d['saran_prima'] ?? null,
            'template' => $this->rapikanTemplate($d['template'] ?? []),
        ]);
    }

    // ---------- template balasan ----------

    public function template(): JsonResponse
    {
        return $this->jawab($this->ai->get('/admin/template'), fn (array $d) => [
            'template' => $this->rapikanTemplate($d),
        ]);
    }

    public function simpanTemplate(Request $request): JsonResponse
    {
        return $this->jawab($this->ai->post('/admin/template', $this->dataTemplate($request)));
    }

    public function ubahTemplate(Request $request, int $id): JsonResponse
    {
        return $this->jawab($this->ai->put("/admin/template/{$id}", $this->dataTemplate($request)));
    }

    public function hapusTemplate(int $id): JsonResponse
    {
        return $this->jawab($this->ai->delete("/admin/template/{$id}"));
    }

    // ---------- panel data orang ----------

    public function orang(Request $request): JsonResponse
    {
        $uid = $request->validate(['orang' => 'required|string|max:100'])['orang'];
        $m = $this->memberDari(collect([$uid]))->get($uid);
        $hasil = $this->ai->get('/admin/orang/' . rawurlencode($uid));
        $o = $hasil['ok'] ? ($hasil['data'] ?? []) : [];

        if (!$m && !$hasil['ok']) {
            return $this->jawab($hasil);
        }

        $nama = $m?->full_name ?: ($o['nama'] ?? 'Tanpa nama');
        $status = $this->statusOrang(['jenis' => $m ? 'member' : ($o['jenis'] ?? 'calon member'), 'status_member' => $o['status_member'] ?? null], $m);
        $pertama = !empty($o['pertama_chat']) ? $this->waktuSingkat($o['pertama_chat']) : null;

        if ($m) {
            $rows = $this->dataMember($m);
            if ($pertama) {
                $rows[] = ['Pertama kali chat Prima', $pertama];
            }

            return response()->json(['ok' => true, 'nama' => $nama, ...$status, 'rows' => $rows,
                'catatan'   => 'Data diambil dari halaman Member, jadi selalu sama dengan catatan pembayaran dan check-in.',
                'cta_label' => 'Buka di halaman Member',
                'cta_url'   => route('admin.members.show', $m),
            ]);
        }

        // Pengunjung web tanpa akun: tidak ada nama atau nomor, cukup label Calon member dan riwayat chat
        if (AiService::adalahTamu($uid)) {
            $rows = [['Status', 'Belum punya akun']];
            if ($pertama) {
                $rows[] = ['Pertama kali chat', $pertama];
            }
            if (isset($o['jumlah_chat'])) {
                $rows[] = ['Jumlah chat', $o['jumlah_chat'] . ' pesan'];
            }

            return response()->json(['ok' => true, 'nama' => 'Pengunjung web', ...$status, 'rows' => $rows,
                'catatan'   => 'Pengunjung ini chat dari halaman web tanpa akun. Balasanmu muncul saat ia membuka chat Prima lagi dari perangkat yang sama.',
                'cta_label' => 'Daftarkan jadi member',
                'cta_url'   => route('admin.members.create'),
            ]);
        }

        $rows = [['Status', 'Belum terdaftar']];
        if ($pertama) {
            $rows[] = ['Pertama kali chat', $pertama];
        }
        if (isset($o['jumlah_chat'])) {
            $rows[] = ['Jumlah chat', $o['jumlah_chat'] . ' pesan'];
        }

        return response()->json(['ok' => true, 'nama' => $nama, ...$status, 'rows' => $rows,
            'catatan'   => 'Orang ini belum terdaftar. Data lengkap diisi saat ia mendaftar di resepsionis.',
            'cta_label' => 'Daftarkan jadi member',
            'cta_url'   => route('admin.members.create'),
        ]);
    }

    // ---------- tab Peluang ----------

    public function peluang(): JsonResponse
    {
        return $this->jawab($this->ai->get('/admin/peluang'), function (array $d) {
            $calon = collect($d['calon'] ?? []);
            $perpanjang = collect($d['perpanjang'] ?? []);
            $members = $this->memberDari($perpanjang->pluck('user_id'));

            return [
                'calon' => $calon->map(fn (array $c) => [
                    'orang' => $c['user_id'], 'jenis' => 'calon', 'nama' => $c['nama'],
                    'tag' => 'Belum terdaftar', 'tag_warna' => 'mute',
                    'info' => 'Menanyakan harga atau cara daftar.',
                    'asli' => $c['pesan_asli'] ?? null, 'waktu' => $c['waktu'] ?? null,
                    'draf' => $c['draf'] ?? '', 'aksi' => 'Kirim ajakan',
                ])->values()->all(),
                'perpanjang' => $perpanjang->map(function (array $p) use ($members) {
                    $s = $p['status_member'] ?? [];

                    return [
                        'orang' => $p['user_id'], 'jenis' => 'perpanjang', 'nama' => $p['nama'],
                        'tag' => $s['label'] ?? 'Member', 'tag_warna' => self::WARNA_STATUS[$s['warna'] ?? 'abu'] ?? 'mute',
                        'info' => $this->detailMember($members->get($p['user_id'])) ?: 'Member',
                        'asli' => $p['pesan_asli'] ?? null, 'waktu' => $p['waktu'] ?? null,
                        'draf' => $p['draf'] ?? '', 'aksi' => 'Tawarkan perpanjangan',
                    ];
                })->values()->all(),
            ];
        });
    }

    public function kirimPeluang(Request $request): JsonResponse
    {
        $data = $request->validate([
            'orang' => 'required|string|max:100',
            'jenis' => 'required|in:calon,perpanjang',
            'text'  => 'required|string|max:2000',
        ], $this->pesanValidasi());

        return $this->jawab($this->ai->post('/admin/peluang/kirim', [
            'user_id' => $data['orang'], 'jenis' => $data['jenis'], 'text' => trim($data['text']),
        ]));
    }

    public function lewatiPeluang(Request $request): JsonResponse
    {
        $data = $request->validate([
            'orang' => 'required|string|max:100',
            'jenis' => 'required|in:calon,perpanjang',
        ]);

        return $this->jawab($this->ai->post('/admin/peluang/lewati', ['user_id' => $data['orang'], 'jenis' => $data['jenis']]));
    }

    // ---------- tab Ringkasan dan Ajari Prima ----------

    public function ringkasan(Request $request): JsonResponse
    {
        $periode = in_array($request->query('periode'), ['hari', 'minggu', 'bulan'], true) ? $request->query('periode') : 'hari';
        $hasil = $this->ai->get('/admin/ringkasan', ['periode' => $periode]);
        if (!$hasil['ok']) {
            return $this->jawab($hasil);
        }

        $r = $hasil['data'] ?? [];
        $hari = ['hari' => 1, 'minggu' => 7, 'bulan' => 30][$periode];
        $belum = $this->ai->get('/admin/belum-terjawab', ['hari' => $hari]);
        $kataPeriode = ['hari' => 'hari ini', 'minggu' => 'dalam 7 hari terakhir', 'bulan' => 'dalam 30 hari terakhir'][$periode];

        $total = (int) ($r['total_pesan'] ?? 0);
        $dijawab = (int) ($r['dijawab_prima'] ?? 0);
        $perluAdmin = (int) ($r['perlu_admin'] ?? 0);
        $rata = $r['rata_balas_admin_menit'] ?? null;
        $pernahChat = (int) ($r['member_pernah_chat'] ?? 0);
        $totalMember = Member::count();

        $kpi = [
            ['Chat dijawab Prima sendiri', $this->angka($dijawab) . ' dari ' . $this->angka($total),
                $perluAdmin > 0 ? "{$perluAdmin} chat perlu dibalas admin {$kataPeriode}." : "Tidak ada chat yang perlu dibalas admin {$kataPeriode}.", 'cyan'],
            ['Waktu kerja yang dihemat', $this->durasi((int) ($r['menit_dihemat'] ?? 0)),
                'Perkiraan, jika satu chat butuh 2 menit dibalas manual.', 'text'],
            ['Rata-rata kamu membalas', $rata === null ? '-' : $this->durasi((int) $rata, false),
                $rata === null ? 'Belum ada balasan admin di periode ini.' : 'Target yang baik: di bawah 30 menit.', 'green'],
            ['Member terhubung ke Prima', $this->angka($pernahChat) . ' dari ' . $this->angka($totalMember),
                max(0, $totalMember - $pernahChat) . ' member belum pernah chat Prima.', 'amber'],
        ];

        return response()->json([
            'ok'     => true,
            'kpi'    => array_map(fn ($k) => ['label' => $k[0], 'nilai' => $k[1], 'sub' => $k[2], 'warna' => $k[3]], $kpi),
            'per_jam' => collect($r['per_jam'] ?? [])->map(fn ($j) => ['jam' => (int) $j['jam'], 'jumlah' => (int) $j['jumlah']])->all(),
            'topik'  => collect($r['topik'] ?? [])->map(fn ($t) => ['nama' => $t['nama'], 'jumlah' => (int) $t['jumlah']])->all(),
            'belum_terjawab' => $belum['ok'] ? collect($belum['data']['pertanyaan'] ?? [])->map(fn ($q) => [
                'kunci' => $q['kunci'], 'contoh' => $q['contoh'], 'jumlah' => (int) $q['jumlah'],
            ])->values()->all() : [],
            'kata_periode' => $kataPeriode,
        ]);
    }

    public function ajari(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pertanyaan' => 'required|string|max:500',
            'jawaban'    => 'required|string|max:1500',
            'kunci'      => 'nullable|string|max:500',
        ], ['jawaban.required' => 'Tulis jawabannya dulu ya.']);

        return $this->jawab($this->ai->post('/admin/ajari', [
            'pertanyaan' => trim($data['pertanyaan']), 'jawaban' => trim($data['jawaban']), 'kunci' => $data['kunci'] ?? null,
        ]));
    }

    public function abaikan(Request $request): JsonResponse
    {
        $kunci = $request->validate(['kunci' => 'required|string|max:500'])['kunci'];

        return $this->jawab($this->ai->post('/admin/belum-terjawab/abaikan', ['kunci' => $kunci]));
    }

    // ---------- tab Riwayat chat ----------

    public function riwayatChat(Request $request): JsonResponse
    {
        $cari = trim((string) $request->query('cari', ''));
        // tanpa pencarian: 7 hari terakhir; dengan pencarian: 30 hari terakhir
        $hasil = $this->ai->get('/admin/riwayat-chat', array_filter(['hari' => $cari === '' ? 7 : 30, 'cari' => $cari]));

        return $this->jawab($hasil, fn (array $d) => [
            'pesan' => collect($d['pesan'] ?? [])->map(fn (array $p) => [
                'orang'      => $p['user_id'],
                'nama'       => $p['nama'],
                'waktu'      => $p['waktu'],
                'pesan'      => $p['pesan'],
                'topik'      => $p['topik'] ?? 'Lainnya',
                'oleh'       => $p['ditangani'],
                'oleh_warna' => self::DITANGANI[$p['ditangani']] ?? 'mute',
            ])->values()->all(),
        ]);
    }

    public function kirim(Request $request): JsonResponse
    {
        $data = $request->validate([
            'orang' => 'required|string|max:100',
            'text'  => 'required|string|max:2000',
        ], $this->pesanValidasi());

        return $this->jawab($this->ai->post('/admin/kirim', ['user_id' => $data['orang'], 'text' => trim($data['text'])]));
    }

    // ---------- bantuan ----------

    private function jawab(array $hasil, ?callable $susun = null): JsonResponse
    {
        if (!$hasil['ok']) {
            $status = in_array($hasil['status'], [400, 404], true) ? $hasil['status'] : 503;

            return response()->json(['ok' => false, 'pesan' => $hasil['pesan']], $status);
        }

        return response()->json(['ok' => true] + ($susun ? $susun($hasil['data'] ?? []) : []));
    }

    private function pesanValidasi(): array
    {
        return [
            'text.required' => 'Tulis pesannya dulu.',
            'text.max'      => 'Pesannya terlalu panjang, maksimal 2000 karakter.',
        ];
    }

    /** Member web dari daftar user_id "web:<id member>". */
    private function memberDari(Collection $userIds): Collection
    {
        $ids = $userIds->filter()->mapWithKeys(function ($uid) {
            return preg_match('/^web:(\d+)$/', (string) $uid, $m) ? [$uid => (int) $m[1]] : [];
        });
        if ($ids->isEmpty()) {
            return collect();
        }

        $members = Member::with('plan')->whereIn('id', $ids->values()->unique())->get()->keyBy('id');

        return $ids->map(fn ($id) => $members->get($id))->filter();
    }

    private function statusOrang(array $p, ?Member $m): array
    {
        if (!$m && ($p['jenis'] ?? '') !== 'member') {
            return ['status' => 'Calon member', 'status_warna' => 'mute', 'calon' => true];
        }
        $s = $p['status_member'] ?? null;
        if ($m && (!$s || empty($s['terhubung']))) {
            return ['status' => $m->end_date ? 'Member' : 'Belum aktif', 'status_warna' => $m->end_date ? 'cyan' : 'mute', 'calon' => false];
        }

        return [
            'status'       => $s['label'] ?? 'Member',
            'status_warna' => self::WARNA_STATUS[$s['warna'] ?? 'abu'] ?? 'mute',
            'calon'        => false,
        ];
    }

    private function detailMember(?Member $m): string
    {
        if (!$m) {
            return 'Belum terdaftar sebagai member';
        }
        $bagian = [];
        if ($m->plan) {
            $bagian[] = 'Paket ' . $m->plan->name;
        }
        if ($m->end_date) {
            $tgl = $this->tanggal($m->end_date);
            $bagian[] = $this->sisaHari($m) >= 0 ? "aktif sampai {$tgl}" : "berakhir {$tgl}";
        } else {
            $bagian[] = 'menunggu aktivasi admin';
        }
        if ($m->phone) {
            $bagian[] = $m->phone;
        }

        return implode(' · ', $bagian);
    }

    /** Baris panel "Lihat data member", dari tabel members, payments, dan check_ins. */
    private function dataMember(Member $m): array
    {
        $rows = [];
        if ($m->member_code) {
            $rows[] = ['No. member', $m->member_code];
        }
        $rows[] = ['Paket', $m->plan ? $m->plan->name . ' (' . strtolower($m->category_label) . ')' : '-'];

        if ($m->end_date) {
            $sisa = $this->sisaHari($m);
            if ($sisa >= 0) {
                $rows[] = ['Aktif sampai', $this->tanggal($m->end_date)];
                $rows[] = ['Sisa masa aktif', $sisa === 0 ? 'Hari terakhir' : "{$sisa} hari"];
            } else {
                $rows[] = ['Berakhir', $this->tanggal($m->end_date)];
                $rows[] = ['Lewat masa aktif', abs($sisa) . ' hari'];
            }
        } else {
            $rows[] = ['Status', $m->status_label];
        }

        $bayar = $m->payments()->where('status', 'paid')->orderByDesc('paid_at')->orderByDesc('id')->first();
        $metode = ['cash' => 'tunai', 'transfer' => 'transfer', 'qris' => 'QRIS'];
        $rows[] = ['Pembayaran terakhir', $bayar
            ? 'Rp' . number_format((int) $bayar->amount, 0, ',', '.') . ($bayar->paid_at ? ' · ' . $this->tanggal($bayar->paid_at, false) : '')
                . ($bayar->method ? ', ' . ($metode[$bayar->method] ?? $bayar->method) : '')
            : 'Belum ada'];

        $checkIns = $m->checkIns()->where('access_status', 'allowed');
        $terakhir = (clone $checkIns)->orderByDesc('checked_in_at')->first();
        $rows[] = ['Check-in terakhir', $terakhir?->checked_in_at ? $this->waktuSingkat($terakhir->checked_in_at->copy()->timezone(self::ZONA)) : 'Belum pernah'];
        $awalBulan = now(self::ZONA)->startOfMonth()->timezone(config('app.timezone'));
        $rows[] = ['Datang bulan ini', (clone $checkIns)->where('checked_in_at', '>=', $awalBulan)->count() . ' kali'];

        if ($m->phone) {
            $rows[] = ['No. HP', $m->phone];
        }

        return $rows;
    }

    /** Selisih hari kalender antara hari ini (waktu gym) dan tanggal berakhir; negatif = sudah lewat. */
    private function sisaHari(Member $m): int
    {
        $akhir = Carbon::createFromFormat('Y-m-d', $m->end_date->toDateString(), self::ZONA)->startOfDay();

        return (int) round(now(self::ZONA)->startOfDay()->diffInDays($akhir, false));
    }

    private function rapikanTemplate(array $template): array
    {
        return collect($template)->map(fn ($t) => [
            'id' => $t['id'], 'judul' => $t['judul'] ?? '', 'isi' => $t['isi'] ?? '',
        ])->values()->all();
    }

    private function dataTemplate(Request $request): array
    {
        $data = $request->validate([
            'judul' => 'required|string|max:60',
            'isi'   => 'required|string|max:1000',
        ], [
            'judul.required' => 'Judul template wajib diisi.',
            'isi.required'   => 'Isi template wajib diisi.',
        ]);

        return ['judul' => trim($data['judul']), 'isi' => trim($data['isi'])];
    }

    private function inisial(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];

        return strtoupper(mb_substr($kata[0] ?? '?', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    }

    private function tanggal($tanggal, bool $tahun = true): string
    {
        return Carbon::parse($tanggal)->locale('id')->translatedFormat($tahun ? 'j M Y' : 'j M');
    }

    /** "Hari ini, 09.02", "Kemarin, 18.40", atau "8 Des, 16.05" (waktu lokal gym). */
    private function waktuSingkat($waktu): string
    {
        $w = Carbon::parse($waktu)->locale('id');
        $hariIni = now(self::ZONA)->toDateString();
        $kemarin = now(self::ZONA)->subDay()->toDateString();
        $jam = $w->format('H.i');

        return match ($w->toDateString()) {
            $hariIni => "Hari ini, {$jam}",
            $kemarin => "Kemarin, {$jam}",
            default  => $w->translatedFormat('j M') . ", {$jam}",
        };
    }

    private function angka(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private function durasi(int $menit, bool $kira = true): string
    {
        $awal = $kira ? '± ' : '';
        if ($menit < 60) {
            return $awal . $menit . ' menit';
        }
        $jam = round($menit / 60, 1);

        return $awal . str_replace('.', ',', (string) ($jam == floor($jam) ? (int) $jam : $jam)) . ' jam';
    }
}
