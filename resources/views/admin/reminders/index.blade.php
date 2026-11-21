@extends('admin.layout')
@section('title', 'Pengingat Perpanjangan')

@section('content')
<div class="admin-section-header">
    <h2>Pengingat Perpanjangan</h2>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:24px;align-items:start;">
    {{-- Add Reminder --}}
    <div style="background:var(--card);border:1px solid var(--line);padding:22px;">
        <div style="font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:16px;">Jadwalkan Pengingat</div>
        <form method="POST" action="{{ route('admin.reminders.store') }}" class="admin-form">
            @csrf
            <div class="form-group">
                <label>Member *</label>
                <select name="member_id" class="form-control" required>
                    <option value="">Pilih member...</option>
                    @foreach(App\Models\Member::orderBy('full_name')->get() as $m)
                    <option value="{{ $m->id }}">{{ $m->full_name }} ({{ $m->member_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Jadwal Kirim *</label>
                <input type="datetime-local" name="scheduled_at" class="form-control" value="{{ old('scheduled_at') }}" required>
            </div>
            <div class="form-group">
                <label>Pesan *</label>
                <textarea name="message" class="form-control" rows="4" placeholder="Halo {nama}, membership Anda akan berakhir..." required>{{ old('message') }}</textarea>
            </div>
            <button type="submit" class="btn btn-cyan" style="width:100%;justify-content:center;">Jadwalkan</button>
        </form>
    </div>

    {{-- Reminders List --}}
    <div>
        <form method="GET" class="search-bar">
            <select name="status">
                <option value="">Semua Status</option>
                <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Terjadwal</option>
                <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Terkirim</option>
                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Gagal</option>
            </select>
            <button type="submit" class="btn btn-cyan">Filter</button>
        </form>

        <div class="admin-table-wrap">
            <table>
                <thead>
                    <tr><th>Member</th><th>Jadwal</th><th>Status</th><th>Pesan</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($reminders as $r)
                    <tr>
                        <td>
                            <a href="{{ route('admin.members.show', $r->member) }}" style="color:var(--cyan);font-weight:600;">{{ $r->member?->full_name }}</a>
                        </td>
                        <td style="color:var(--muted);font-size:11px;">{{ $r->scheduled_at->format('d M Y, H:i') }}</td>
                        <td><span class="badge badge-{{ $r->status === 'scheduled' ? 'pending' : ($r->status === 'sent' ? 'paid' : 'expired') }}">{{ $r->status_label }}</span></td>
                        <td style="color:var(--muted);font-size:11px;max-width:200px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">{{ $r->message }}</td>
                        <td>
                            <div style="display:flex;gap:6px;">
                                @if($r->status === 'scheduled')
                                <form method="POST" action="{{ route('admin.reminders.sent', $r) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-outline btn-sm">Tandai Terkirim</button>
                                </form>
                                @endif
                                <form method="POST" action="{{ route('admin.reminders.destroy', $r) }}" onsubmit="return confirm('Hapus pengingat ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-red btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:40px;">Belum ada pengingat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $reminders->links('pagination::default') }}</div>
    </div>
</div>
@endsection
