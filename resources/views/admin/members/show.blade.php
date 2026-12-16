@extends('admin.layout')
@section('title', $member->full_name)

@section('content')
<div class="admin-section-header">
    <div>
        <div style="color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.1em;margin-bottom:4px;">{{ $member->member_code }}</div>
        <h2>{{ $member->full_name }}</h2>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="{{ route('admin.members.edit', $member) }}" class="btn btn-cyan">Edit</a>
        <a href="{{ route('admin.members.index') }}" class="btn btn-outline">← Kembali</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">
    {{-- Info Card --}}
    <div class="admin-table-wrap" style="padding:24px;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
            @foreach([
                ['Kategori', $member->category_label],
                ['Paket', $member->plan?->name ?? '—'],
                ['Personal Trainer', $member->personalTrainer ? ($member->personalTrainer->name . ($member->pt_sessions ? ' • ' . $member->pt_session_label : '')) : 'Tidak Memakai PT'],
                ['Progres Sesi PT', $member->personalTrainer && $member->pt_total_sessions > 0 ? ($member->is_pt_ended ? 'Pertemuan sesi berakhir (' . $member->pt_sessions_completed . '/' . $member->pt_total_sessions . ' selesai)' : 'Selesai ' . $member->pt_sessions_completed . 'x dari ' . $member->pt_total_sessions . ' sesi (Sisa ' . $member->pt_remaining_sessions . 'x)') : '—'],
                ['Masa Aktif PT', $member->personalTrainer && $member->pt_expires_at ? ($member->is_pt_expired ? 'Expired sejak ' . $member->pt_expires_at->format('d M Y') . ' (Lewat ' . $member->pt_overdue_days . ' hari • Denda Rp ' . number_format($member->pt_reactivation_penalty, 0, ',', '.') . ')' : ($member->pt_started_at ? $member->pt_started_at->format('d M Y') . ' – ' : 's/d ') . $member->pt_expires_at->format('d M Y') . ' (' . $member->pt_days_remaining . ' hari tersisa)') : '—'],
                ['Mulai Aktif', $member->start_date?->format('d M Y') ?? '—'],
                ['Berakhir', $member->end_date?->format('d M Y') ?? '—'],
                ['Sisa Hari', $member->days_remaining . ' hari'],
                ['Status', $member->status_label],
                ['Pembayaran', $member->payment_status === 'paid' ? 'Lunas' : 'Belum Bayar'],
                ['Email', $member->email ?? '—'],
                ['WhatsApp', $member->phone],
                ['Alamat', $member->address ?? '—'],
            ] as [$label, $value])
            <div>
                <div style="color:var(--muted);font-size:9px;text-transform:uppercase;letter-spacing:.1em;margin-bottom:4px;">{{ $label }}</div>
                <div style="font-size:12px;font-weight:600;">{{ $value }}</div>
            </div>
            @endforeach
        </div>
        @if($member->notes)
        <div style="margin-top:18px;padding-top:18px;border-top:1px solid var(--line);">
            <div style="color:var(--muted);font-size:9px;text-transform:uppercase;letter-spacing:.1em;margin-bottom:6px;">Catatan</div>
            <p style="font-size:12px;">{{ $member->notes }}</p>
        </div>
        @endif
    </div>

    {{-- Check-in Form + Quick Actions --}}
    <div>
        <div style="background:var(--card);border:1px solid var(--line);padding:22px;margin-bottom:16px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;margin-bottom:14px;">Check-in Manual</div>
            <form method="POST" action="{{ route('admin.members.checkin', $member) }}">
                @csrf
                <div style="display:flex;gap:10px;">
                    <div style="flex:1;font-size:12px;padding:12px;background:var(--bg-2);border:1px solid var(--line);color:var(--muted);">
                        {{ $member->member_code }} — {{ $member->full_name }}
                    </div>
                    <button type="submit" class="btn btn-cyan">Check-in</button>
                </div>
                @if($member->personalTrainer && !$member->is_pt_ended && $member->pt_total_sessions > 0)
                <label style="display:flex;align-items:center;gap:8px;margin-top:10px;font-size:11px;color:var(--muted);cursor:pointer;">
                    <input type="checkbox" name="complete_pt_session" value="1">
                    Sekalian catat 1 pertemuan PT selesai (sisa {{ $member->pt_remaining_sessions }}x)
                </label>
                @endif
            </form>
        </div>

        @if($member->personalTrainer && $member->pt_total_sessions > 0)
        <div style="background:var(--card);border:1px solid {{ $member->is_pt_ended ? 'rgba(245,158,11,0.45)' : 'rgba(41,194,236,0.35)' }};padding:22px;margin-bottom:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;">Sesi Personal Trainer ({{ $member->personalTrainer->name }})</div>
                <span style="font-size:11px;font-weight:800;color:{{ $member->is_pt_ended ? '#fbbf24' : 'var(--cyan)' }};">
                    {{ $member->is_pt_ended ? 'Pertemuan sesi berakhir' : 'Sisa ' . $member->pt_remaining_sessions . 'x' }}
                </span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px;">
                <div style="background:var(--bg-2);border:1px solid var(--line);padding:10px;text-align:center;">
                    <div style="font-size:9px;color:var(--muted);text-transform:uppercase;">Sudah Selesai</div>
                    <div style="font-size:18px;font-weight:800;color:var(--cyan);margin-top:2px;">{{ $member->pt_sessions_completed }}x</div>
                </div>
                <div style="background:var(--bg-2);border:1px solid var(--line);padding:10px;text-align:center;">
                    <div style="font-size:9px;color:var(--muted);text-transform:uppercase;">Sisa Sesi</div>
                    <div style="font-size:18px;font-weight:800;color:{{ $member->is_pt_ended ? '#fbbf24' : 'var(--text)' }};margin-top:2px;">{{ $member->pt_remaining_sessions }}x</div>
                </div>
                <div style="background:var(--bg-2);border:1px solid var(--line);padding:10px;text-align:center;">
                    <div style="font-size:9px;color:var(--muted);text-transform:uppercase;">Total Paket</div>
                    <div style="font-size:18px;font-weight:800;margin-top:2px;">{{ $member->pt_total_sessions }}x</div>
                </div>
            </div>

            @if($member->pt_expires_at)
            <div style="padding:8px 12px;margin-bottom:12px;font-size:11px;background:{{ $member->is_pt_expired ? 'rgba(245,158,11,0.1)' : 'rgba(41,194,236,0.08)' }};border:1px solid {{ $member->is_pt_expired ? 'rgba(245,158,11,0.35)' : 'rgba(41,194,236,0.28)' }};color:{{ $member->is_pt_expired ? '#fbbf24' : 'var(--text)' }};display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                <span>
                    @if($member->is_pt_expired)
                        Masa aktif PT berakhir {{ $member->pt_expires_at->format('d M Y') }} (Lewat {{ $member->pt_overdue_days }} hari)
                    @else
                        Masa aktif PT: {{ $member->pt_started_at?->format('d M Y') ?? '—' }} s/d {{ $member->pt_expires_at->format('d M Y') }} ({{ $member->pt_days_remaining }} hari tersisa)
                    @endif
                </span>
                @if($member->is_pt_expired)
                    <strong>Denda Reaktivasi: Rp {{ number_format($member->pt_reactivation_penalty, 0, ',', '.') }}</strong>
                @endif
            </div>
            @endif

            @if(!$member->is_pt_ended)
            <form method="POST" action="{{ route('admin.members.pt-session.complete', $member) }}" style="display:flex;gap:8px;margin-bottom:10px;">
                @csrf
                <input type="text" name="notes" class="form-control" placeholder="Catatan latihan (opsional)..." style="flex:1;padding:9px 12px;font-size:12px;">
                <button type="submit" class="btn btn-cyan">Selesai 1 Pertemuan (-1 Sesi)</button>
            </form>
            @else
            <div style="padding:10px 12px;background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.35);color:#fbbf24;font-size:12px;font-weight:700;margin-bottom:10px;text-align:center;">
                Pertemuan sesi berakhir — seluruh {{ $member->pt_total_sessions }} sesi PT telah selesai.
            </div>
            @endif

            @if($member->pt_sessions_completed > 0)
            <form method="POST" action="{{ route('admin.members.pt-session.undo', $member) }}" onsubmit="return confirm('Batalkan catatan pertemuan PT terakhir?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline btn-sm" style="width:100%;justify-content:center;">↩ Batalkan 1 Pertemuan Terakhir</button>
            </form>
            @endif
        </div>
        @endif

        <div style="background:var(--card);border:1px solid var(--line);padding:22px;margin-bottom:16px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;margin-bottom:14px;">Bayar / Perpanjang</div>
            <a href="{{ route('admin.payments.create', ['member_id' => $member->id]) }}" class="btn btn-cyan" style="width:100%;justify-content:center;">
                + Catat Pembayaran
            </a>
        </div>

        <div style="background:var(--card);border:1px solid var(--line);padding:22px;">
            <form method="POST" action="{{ route('admin.members.destroy', $member) }}" onsubmit="return confirm('Hapus member ini secara permanen?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-red" style="width:100%;justify-content:center;">Hapus Member</button>
            </form>
        </div>
    </div>
</div>

{{-- PT Session History --}}
@if($member->personalTrainer || $member->ptSessionLogs->isNotEmpty())
<div style="margin-bottom:24px;">
    <div class="admin-section-header">
        <h2>Riwayat Pertemuan Personal Trainer</h2>
    </div>
    <div class="admin-table-wrap">
        <table>
            <thead>
                <tr><th>Pertemuan</th><th>Coach</th><th>Waktu Selesai</th><th>Catatan</th></tr>
            </thead>
            <tbody>
                @forelse($member->ptSessionLogs as $log)
                <tr>
                    <td style="font-weight:700;color:var(--cyan);">Pertemuan ke-{{ $log->session_number }}</td>
                    <td>{{ $log->personalTrainer?->name ?? $member->personalTrainer?->name ?? '—' }}</td>
                    <td style="color:var(--muted);">{{ $log->completed_at->format('d M Y, H:i') }}</td>
                    <td style="color:var(--muted);">{{ $log->notes ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:26px;">Belum ada pertemuan PT yang dicatat selesai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Check-in History --}}
<div style="margin-bottom:24px;">
    <div class="admin-section-header">
        <h2>Riwayat Check-in Terakhir</h2>
    </div>
    <div class="admin-table-wrap">
        <table>
            <thead>
                <tr><th>Waktu</th><th>Status Akses</th><th>Catatan</th></tr>
            </thead>
            <tbody>
                @forelse($member->checkIns as $ci)
                <tr>
                    <td>{{ $ci->checked_in_at->format('d M Y, H:i') }}</td>
                    <td><span class="badge badge-{{ $ci->access_status }}">{{ $ci->access_status_label }}</span></td>
                    <td style="color:var(--muted);">{{ $ci->notes ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:30px;">Belum ada riwayat check-in.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Payment History --}}
<div>
    <div class="admin-section-header">
        <h2>Riwayat Pembayaran</h2>
    </div>
    <div class="admin-table-wrap">
        <table>
            <thead>
                <tr><th>Referensi</th><th>Nominal</th><th>Metode</th><th>Status</th><th>Bukti</th><th>Periode</th><th>Tanggal</th></tr>
            </thead>
            <tbody>
                @forelse($member->payments as $pay)
                <tr>
                    <td style="font-family:monospace;font-size:11px;">{{ $pay->reference }}</td>
                    <td style="color:var(--cyan);font-weight:700;">
                        {{ $pay->amount_formatted }}
                        @if($pay->registration_fee > 0 || $pay->additional_card_fee > 0 || $pay->pt_amount > 0 || $pay->pt_penalty_amount > 0)
                        <div style="font-size:9px;color:var(--muted);font-weight:500;">
                            Paket Rp {{ number_format($pay->effective_package_amount, 0, ',', '.') }}
                            @if($pay->pt_amount > 0) + PT ({{ $pay->personalTrainer?->short_name ?? 'PT' }} {{ $pay->pt_sessions }}x) Rp {{ number_format($pay->pt_amount, 0, ',', '.') }} @endif
                            @if($pay->pt_penalty_amount > 0) + Denda PT Rp {{ number_format($pay->pt_penalty_amount, 0, ',', '.') }} @endif
                            @if($pay->additional_card_fee > 0) + New Card Rp {{ number_format($pay->additional_card_fee, 0, ',', '.') }} @endif
                            @if($pay->registration_fee > 0) + Daftar Rp {{ number_format($pay->registration_fee, 0, ',', '.') }} @endif
                        </div>
                        @endif
                    </td>
                    <td><span class="badge badge-{{ $pay->method }}">{{ $pay->method_label }}</span></td>
                    <td><span class="badge badge-{{ $pay->status }}">{{ $pay->status_label }}</span></td>
                    <td>
                        @if($pay->hasProof())
                            <a href="{{ route('admin.payments.proof', $pay) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" style="border-color:rgba(41,194,236,0.45);color:var(--cyan);">Lihat Bukti</a>
                        @else
                            <span style="color:var(--muted);font-size:11px;">—</span>
                        @endif
                    </td>
                    <td style="color:var(--muted);font-size:11px;">{{ $pay->period_start->format('d M') }} – {{ $pay->period_end->format('d M Y') }}</td>
                    <td style="color:var(--muted);font-size:11px;">{{ $pay->paid_at?->format('d M Y') ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px;">Belum ada riwayat pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
