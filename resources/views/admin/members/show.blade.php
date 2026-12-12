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
            </form>
        </div>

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
                        @if($pay->registration_fee > 0)
                        <div style="font-size:9px;color:var(--muted);font-weight:500;">Paket Rp {{ number_format($pay->effective_package_amount, 0, ',', '.') }} + Daftar Rp {{ number_format($pay->registration_fee, 0, ',', '.') }}</div>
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
