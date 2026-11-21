@extends('admin.layout')
@section('title', 'Paket Membership')

@section('content')
<div class="admin-section-header">
    <h2>Kelola Paket</h2>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:24px;align-items:start;">
    {{-- Add Plan Form --}}
    <div style="background:var(--card);border:1px solid var(--line);padding:22px;">
        <div style="font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:16px;">Tambah Paket Baru</div>
        <form method="POST" action="{{ route('admin.plans.store') }}" class="admin-form">
            @csrf
            <div class="form-group">
                <label>Nama Paket *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Contoh: 1 Bulan" required>
            </div>
            <div class="form-group">
                <label>Durasi (bulan) *</label>
                <input type="number" name="duration_months" class="form-control" value="{{ old('duration_months') }}" min="1" required>
            </div>
            <div class="form-group">
                <label>Harga Pelajar (Rp) *</label>
                <input type="number" name="student_price" class="form-control" value="{{ old('student_price') }}" min="0" required>
            </div>
            <div class="form-group">
                <label>Harga Umum (Rp) *</label>
                <input type="number" name="general_price" class="form-control" value="{{ old('general_price') }}" min="0" required>
            </div>
            <div class="form-group" style="flex-direction:row;align-items:center;gap:8px;">
                <label style="margin:0;text-transform:none;letter-spacing:0;font-weight:600;font-size:12px;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }} style="margin-right:6px;">
                    Paket Aktif
                </label>
            </div>
            <button type="submit" class="btn btn-cyan" style="width:100%;justify-content:center;">Tambah Paket</button>
        </form>
    </div>

    {{-- Plans List --}}
    <div class="admin-table-wrap">
        <table>
            <thead>
                <tr><th>Nama</th><th>Durasi</th><th>Harga Pelajar</th><th>Harga Umum</th><th>Member</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($plans as $plan)
                <tr>
                    <td style="font-weight:700;">{{ $plan->name }}</td>
                    <td>{{ $plan->duration_months }} bulan</td>
                    <td style="color:var(--cyan);font-weight:700;">{{ $plan->student_price_formatted }}</td>
                    <td style="color:var(--cyan);font-weight:700;">{{ $plan->general_price_formatted }}</td>
                    <td>{{ $plan->members_count }}</td>
                    <td>
                        <span class="badge {{ $plan->is_active ? 'badge-active' : 'badge-expired' }}">
                            {{ $plan->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <button class="btn btn-outline btn-sm" onclick="openEdit({{ $plan->id }}, '{{ $plan->name }}', {{ $plan->duration_months }}, {{ $plan->student_price }}, {{ $plan->general_price }}, {{ $plan->is_active ? 1 : 0 }})">Edit</button>
                            @if($plan->members_count === 0)
                            <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" onsubmit="return confirm('Hapus paket ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-red btn-sm">Hapus</button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:40px;">Belum ada paket.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Edit Modal --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:100;display:none;place-items:center;">
    <div style="background:var(--card);border:1px solid var(--line);padding:28px;width:min(440px,90%);position:relative;">
        <div style="font-weight:800;font-size:14px;margin-bottom:20px;">Edit Paket</div>
        <form id="editForm" method="POST" class="admin-form">
            @csrf @method('PUT')
            <div class="form-group"><label>Nama</label><input type="text" name="name" id="editName" class="form-control" required></div>
            <div class="form-group"><label>Durasi (bulan)</label><input type="number" name="duration_months" id="editDuration" class="form-control" min="1" required></div>
            <div class="form-group"><label>Harga Pelajar</label><input type="number" name="student_price" id="editStudent" class="form-control" min="0" required></div>
            <div class="form-group"><label>Harga Umum</label><input type="number" name="general_price" id="editGeneral" class="form-control" min="0" required></div>
            <div class="form-group"><label style="display:flex;align-items:center;gap:8px;text-transform:none;font-size:12px;"><input type="checkbox" name="is_active" id="editActive" value="1"> Paket Aktif</label></div>
            <div style="display:flex;gap:10px;"><button type="submit" class="btn btn-cyan">Simpan</button><button type="button" class="btn btn-outline" onclick="closeEdit()">Batal</button></div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openEdit(id, name, duration, student, general, isActive) {
    document.getElementById('editModal').style.display = 'grid';
    document.getElementById('editForm').action = '/admin/plans/' + id;
    document.getElementById('editName').value = name;
    document.getElementById('editDuration').value = duration;
    document.getElementById('editStudent').value = student;
    document.getElementById('editGeneral').value = general;
    document.getElementById('editActive').checked = isActive === 1;
}
function closeEdit() { document.getElementById('editModal').style.display = 'none'; }
</script>
@endpush
@endsection
