@extends('admin.layout')
@section('title', 'Kelola Member')

@section('content')
<div class="admin-section-header">
    <div>
        <h2>Semua Member</h2>
        <div style="color:var(--muted);font-size:11px;margin-top:4px;">
            Terintegrasi 2 arah dengan Google Sheets <strong style="color:var(--cyan);">DAFTAR_MEMBER_PRIME_FITNESS</strong>
        </div>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <form method="POST" action="{{ route('admin.members.sync') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-outline">↻ Sinkronkan Sheets</button>
        </form>
        <a href="{{ route('admin.members.create') }}" class="btn btn-cyan">+ Tambah Member</a>
    </div>
</div>

@if(!empty($syncWarning))
<div class="flash flash-error">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
    {{ $syncWarning }}
</div>
@endif

<form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="Cari nama, kode, email, HP..." value="{{ request('search') }}">
    <select name="status">
        <option value="">Semua Status</option>
        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
        <option value="expiring" {{ request('status') === 'expiring' ? 'selected' : '' }}>Hampir Habis</option>
        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Sudah Habis</option>
        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
    </select>
    <button type="submit" class="btn btn-cyan">Cari</button>
    @if(request('search') || request('status'))
    <a href="{{ route('admin.members.index') }}" class="btn btn-outline">Reset</a>
    @endif
</form>

<div class="admin-table-wrap">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Kontak</th>
                <th>Paket</th>
                <th>Kategori</th>
                <th>Status</th>
                <th>Pembayaran</th>
                <th>Berakhir</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($members as $m)
            <tr>
                <td style="font-family:monospace;font-size:11px;color:var(--cyan);">{{ $m->member_code }}</td>
                <td>
                    <a href="{{ route('admin.members.show', $m) }}" style="color:var(--text);font-weight:600;">{{ $m->full_name }}</a>
                </td>
                <td style="color:var(--muted);font-size:11px;">
                    <div>{{ $m->phone }}</div>
                    <div style="font-size:10px;">{{ $m->email }}</div>
                </td>
                <td>
                    <div>{{ $m->plan?->name ?? '—' }}</div>
                    @if($m->personalTrainer)
                    <div style="font-size:10px;color:{{ ($m->is_pt_ended || $m->is_pt_expired) ? '#fbbf24' : 'var(--cyan)' }};margin-top:2px;font-weight:{{ ($m->is_pt_ended || $m->is_pt_expired) ? '700' : '500' }};">
                        PT: {{ strtoupper($m->personalTrainer->short_name) }} — {{ $m->is_pt_ended ? 'Pertemuan sesi berakhir (' . $m->pt_sessions_completed . '/' . $m->pt_total_sessions . ')' : 'Sisa ' . $m->pt_remaining_sessions . 'x (' . $m->pt_sessions_completed . '/' . $m->pt_total_sessions . ' selesai)' }}
                        @if($m->pt_expires_at)
                            <div style="font-size:9px;color:{{ $m->is_pt_expired ? '#fbbf24' : 'var(--muted)' }};font-weight:{{ $m->is_pt_expired ? '700' : '500' }};">
                                @if($m->is_pt_expired)
                                    Expired {{ $m->pt_overdue_days }} hari{{ $m->pt_reactivation_penalty > 0 ? ' • Denda Rp ' . number_format($m->pt_reactivation_penalty, 0, ',', '.') : '' }}
                                @else
                                    Aktif s/d {{ $m->pt_expires_at->format('d M Y') }} ({{ $m->pt_days_remaining }} hari)
                                @endif
                            </div>
                        @endif
                    </div>
                    @endif
                </td>
                <td><span style="font-size:10px;">{{ $m->category_label }}</span></td>
                <td><span class="badge badge-{{ $m->status }}">{{ $m->status_label }}</span></td>
                <td><span class="badge badge-{{ $m->payment_status }}">{{ $m->payment_status === 'paid' ? 'Lunas' : 'Belum Bayar' }}</span></td>
                <td style="color:var(--muted);font-size:11px;">{{ $m->end_date?->format('d M Y') ?? '—' }}</td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="{{ route('admin.members.show', $m) }}" class="btn btn-outline btn-sm">Lihat</a>
                        <a href="{{ route('admin.members.edit', $m) }}" class="btn btn-outline btn-sm">Edit</a>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:40px;">Tidak ada member ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="pagination">
    {{ $members->links('pagination::default') }}
</div>
@endsection
