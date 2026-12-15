@extends('admin.layout')
@section('title', 'Edit Member — ' . $member->full_name)

@section('content')
<div class="admin-section-header">
    <h2>Edit Member</h2>
    <a href="{{ route('admin.members.show', $member) }}" class="btn btn-outline">← Kembali</a>
</div>

@if($errors->any())
<div class="flash flash-error">
    <div><strong>Mohon perbaiki:</strong>
        <ul style="margin:6px 0 0 16px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
</div>
@endif

<form method="POST" action="{{ route('admin.members.update', $member) }}" class="admin-form" style="max-width:720px;">
    @csrf @method('PUT')
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="form-group">
            <label>Nama Lengkap *</label>
            <input type="text" name="full_name" class="form-control" value="{{ old('full_name', $member->full_name) }}" required>
        </div>
        <div class="form-group">
            <label>Nomor WhatsApp *</label>
            <input type="tel" name="phone" class="form-control" value="{{ old('phone', $member->phone) }}" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', $member->email) }}">
        </div>
        <div class="form-group">
            <label>Tanggal Lahir</label>
            <input type="date" name="birth_date" class="form-control" value="{{ old('birth_date', $member->birth_date?->toDateString()) }}">
        </div>
        <div class="form-group">
            <label>Kategori *</label>
            <select name="category" class="form-control" required>
                <option value="general" {{ old('category', $member->category) === 'general' ? 'selected' : '' }}>Umum</option>
                <option value="student" {{ old('category', $member->category) === 'student' ? 'selected' : '' }}>Pelajar</option>
            </select>
        </div>
        <div class="form-group">
            <label>Paket *</label>
            <select name="plan_id" class="form-control" required>
                @foreach($plans as $plan)
                <option value="{{ $plan->id }}" {{ old('plan_id', $member->plan_id) == $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Personal Trainer (Opsional)</label>
            @php
                $currentPtVal = old('pt_selection', ($member->personal_trainer_id && $member->pt_sessions) ? ($member->personal_trainer_id . ':' . $member->pt_sessions) : 'none');
            @endphp
            <select name="pt_selection" class="form-control">
                <option value="none" {{ $currentPtVal === 'none' ? 'selected' : '' }}>Tidak Memakai PT</option>
                @foreach($trainers as $trainer)
                    @foreach(($trainer->session_packages ?? []) as $pkg)
                        @php
                            $ptVal = $trainer->id . ':' . $pkg['sessions'];
                            $sesiLabel = \App\Models\PersonalTrainer::formatSessionLabel((int) $pkg['sessions'], (int) ($pkg['bonus_sessions'] ?? 0));
                        @endphp
                        <option value="{{ $ptVal }}" {{ $currentPtVal === $ptVal ? 'selected' : '' }}>
                            {{ $trainer->name }} — {{ $sesiLabel }} (Rp {{ number_format((int) $pkg['price'], 0, ',', '.') }})
                        </option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Sesi PT Sudah Selesai</label>
            <input type="number" name="pt_sessions_used" min="0" class="form-control" value="{{ old('pt_sessions_used', (int) ($member->pt_sessions_used ?? 0)) }}">
            <small style="color:var(--muted);font-size:10px;display:block;margin-top:4px;">Otomatis reset ke 0 jika mengganti Coach/Paket PT atau memilih Tidak Memakai PT.</small>
        </div>
        <div class="form-group">
            <label>Tanggal Mulai PT</label>
            <input type="date" name="pt_started_at" class="form-control" value="{{ old('pt_started_at', $member->pt_started_at?->toDateString()) }}">
        </div>
        <div class="form-group">
            <label>Masa Aktif PT Berakhir</label>
            <input type="date" name="pt_expires_at" class="form-control" value="{{ old('pt_expires_at', $member->pt_expires_at?->toDateString()) }}">
            <small style="color:var(--muted);font-size:10px;display:block;margin-top:4px;">Tersinkron dua arah ke Beranda &amp; Denda Pembayaran Member (6 sesi = 21 hari, 12 = 42 hari, 18 = 63 hari).</small>
        </div>
        <div class="form-group">
            <label>Tanggal Mulai *</label>
            <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $member->start_date?->toDateString()) }}" required>
        </div>
        <div class="form-group">
            <label>Tanggal Berakhir *</label>
            <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $member->end_date?->toDateString()) }}" required>
        </div>
        <div class="form-group">
            <label>Status Masa Aktif *</label>
            <select name="status" class="form-control" required>
                @foreach(['active'=>'Aktif','expiring'=>'Hampir Habis','expired'=>'Sudah Habis','pending'=>'Pending'] as $val=>$lbl)
                <option value="{{ $val }}" {{ old('status', $member->status) === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Status Pembayaran *</label>
            <select name="payment_status" class="form-control" required>
                <option value="paid" {{ old('payment_status', $member->payment_status) === 'paid' ? 'selected' : '' }}>Lunas</option>
                <option value="unpaid" {{ old('payment_status', $member->payment_status) === 'unpaid' ? 'selected' : '' }}>Belum Bayar</option>
            </select>
        </div>
    </div>
    <div class="form-group">
        <label>Alamat</label>
        <textarea name="address" class="form-control">{{ old('address', $member->address) }}</textarea>
    </div>
    <div class="form-group">
        <label>Catatan Internal</label>
        <textarea name="notes" class="form-control">{{ old('notes', $member->notes) }}</textarea>
    </div>
    <div style="display:flex;gap:10px;padding-top:8px;">
        <button type="submit" class="btn btn-cyan">Simpan Perubahan</button>
        <a href="{{ route('admin.members.show', $member) }}" class="btn btn-outline">Batal</a>
    </div>
</form>
@endsection
