@extends('admin.layout')
@section('title', 'Kelola Member')

@section('content')
<div class="admin-section-header">
    <h2>Semua Member</h2>
    <a href="{{ route('admin.members.create') }}" class="btn btn-cyan">+ Tambah Member</a>
</div>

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
                <td>{{ $m->plan?->name ?? '—' }}</td>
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
