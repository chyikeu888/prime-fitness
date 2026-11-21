@extends('admin.layout')
@section('title', 'Pembayaran')

@section('content')
<div class="admin-section-header">
    <h2>Riwayat Pembayaran</h2>
    <a href="{{ route('admin.payments.create') }}" class="btn btn-cyan">+ Catat Pembayaran</a>
</div>

<form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="Cari nama member atau referensi..." value="{{ request('search') }}">
    <select name="status">
        <option value="">Semua Status</option>
        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Lunas</option>
        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
    </select>
    <button type="submit" class="btn btn-cyan">Cari</button>
</form>

<div class="admin-table-wrap">
    <table>
        <thead>
            <tr><th>Referensi</th><th>Member</th><th>Nominal</th><th>Metode</th><th>Status</th><th>Periode</th><th>Tanggal Bayar</th><th></th></tr>
        </thead>
        <tbody>
            @forelse($payments as $pay)
            <tr>
                <td style="font-family:monospace;font-size:11px;">{{ $pay->reference }}</td>
                <td>
                    <a href="{{ route('admin.members.show', $pay->member) }}" style="color:var(--cyan);font-weight:600;">{{ $pay->member?->full_name }}</a>
                    <div style="color:var(--muted);font-size:9px;">{{ $pay->member?->member_code }}</div>
                </td>
                <td style="color:var(--cyan);font-weight:700;">{{ $pay->amount_formatted }}</td>
                <td><span class="badge badge-{{ $pay->method }}">{{ $pay->method_label }}</span></td>
                <td><span class="badge badge-{{ $pay->status }}">{{ $pay->status_label }}</span></td>
                <td style="color:var(--muted);font-size:11px;">{{ $pay->period_start->format('d M') }} – {{ $pay->period_end->format('d M Y') }}</td>
                <td style="color:var(--muted);font-size:11px;">{{ $pay->paid_at?->format('d M Y') ?? '—' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.payments.destroy', $pay) }}" onsubmit="return confirm('Hapus pembayaran ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-red btn-sm">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:40px;">Belum ada pembayaran.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $payments->links('pagination::default') }}</div>
@endsection
