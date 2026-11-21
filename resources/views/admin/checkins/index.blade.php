@extends('admin.layout')
@section('title', 'Check-in')

@section('content')
<div class="admin-section-header">
    <h2>Check-in Member</h2>
</div>

{{-- Check-in Form --}}
<div style="background:var(--card);border:1px solid var(--line);padding:24px;margin-bottom:24px;max-width:520px;">
    <div style="font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:14px;">Scan / Input Kode Member</div>
    <form method="POST" action="{{ route('admin.checkins.store') }}" style="display:flex;gap:10px;">
        @csrf
        <input type="text" name="member_code" class="form-control" placeholder="Ketik kode member (contoh: PRM-2024-0001)" value="{{ old('member_code') }}" autofocus style="flex:1;">
        <button type="submit" class="btn btn-cyan">Check-in</button>
    </form>
    @error('member_code')
    <p style="color:var(--red);font-size:11px;margin-top:8px;">{{ $message }}</p>
    @enderror
</div>

{{-- Filter --}}
<form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="Cari nama / kode member..." value="{{ request('search') }}">
    <select name="status">
        <option value="">Semua Akses</option>
        <option value="allowed" {{ request('status') === 'allowed' ? 'selected' : '' }}>Diizinkan</option>
        <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Ditolak</option>
    </select>
    <button type="submit" class="btn btn-cyan">Filter</button>
</form>

<div class="admin-table-wrap">
    <table>
        <thead>
            <tr><th>Member</th><th>Waktu</th><th>Akses</th><th>Catatan</th></tr>
        </thead>
        <tbody>
            @forelse($checkIns as $ci)
            <tr>
                <td>
                    <a href="{{ route('admin.members.show', $ci->member) }}" style="color:var(--cyan);font-weight:600;">{{ $ci->member?->full_name }}</a>
                    <div style="color:var(--muted);font-size:9px;">{{ $ci->member?->member_code }}</div>
                </td>
                <td style="color:var(--muted);font-size:11px;">{{ $ci->checked_in_at->format('d M Y, H:i') }}</td>
                <td><span class="badge badge-{{ $ci->access_status }}">{{ $ci->access_status_label }}</span></td>
                <td style="color:var(--muted);font-size:11px;">{{ $ci->notes ?? '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:40px;">Belum ada riwayat check-in.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $checkIns->links('pagination::default') }}</div>
@endsection
