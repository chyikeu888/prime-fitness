@extends('admin.layout')
@section('title', 'Tambah Member')

@section('content')
<div class="admin-section-header">
    <h2>Tambah Member Baru</h2>
    <a href="{{ route('admin.members.index') }}" class="btn btn-outline">← Kembali</a>
</div>

@if($errors->any())
<div class="flash flash-error" style="margin-bottom:20px;">
    <div><strong>Mohon perbaiki:</strong>
        <ul style="margin:6px 0 0 16px;">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
</div>
@endif

<form method="POST" action="{{ route('admin.members.store') }}" class="admin-form" style="max-width:720px;">
    @csrf
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="form-group">
            <label>Nama Lengkap *</label>
            <input type="text" name="full_name" class="form-control" value="{{ old('full_name') }}" required>
        </div>
        <div class="form-group">
            <label>Nomor WhatsApp *</label>
            <input type="tel" name="phone" class="form-control" value="{{ old('phone') }}" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email') }}">
        </div>
        <div class="form-group">
            <label>Tanggal Lahir</label>
            <input type="date" name="birth_date" class="form-control" value="{{ old('birth_date') }}">
        </div>
        <div class="form-group">
            <label>Kategori *</label>
            <select name="category" class="form-control" required>
                <option value="general" {{ old('category') === 'general' ? 'selected' : '' }}>Umum</option>
                <option value="student" {{ old('category') === 'student' ? 'selected' : '' }}>Pelajar / Mahasiswa</option>
            </select>
        </div>
        <div class="form-group">
            <label>Paket *</label>
            <select name="plan_id" class="form-control" required>
                <option value="">Pilih paket...</option>
                @foreach($plans as $plan)
                <option value="{{ $plan->id }}" {{ old('plan_id') == $plan->id ? 'selected' : '' }}>
                    {{ $plan->name }} ({{ $plan->duration_months }} bln)
                </option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Personal Trainer (Opsional)</label>
            <select name="pt_selection" class="form-control">
                <option value="none" {{ old('pt_selection', 'none') === 'none' ? 'selected' : '' }}>Tidak Memakai PT</option>
                @foreach($trainers as $trainer)
                    @foreach(($trainer->session_packages ?? []) as $pkg)
                        @php
                            $ptVal = $trainer->id . ':' . $pkg['sessions'];
                            $sesiLabel = \App\Models\PersonalTrainer::formatSessionLabel((int) $pkg['sessions'], (int) ($pkg['bonus_sessions'] ?? 0));
                        @endphp
                        <option value="{{ $ptVal }}" {{ old('pt_selection') === $ptVal ? 'selected' : '' }}>
                            {{ $trainer->name }} — {{ $sesiLabel }} (Rp {{ number_format((int) $pkg['price'], 0, ',', '.') }})
                        </option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Tanggal Mulai Aktif *</label>
            <input type="date" name="start_date" class="form-control" value="{{ old('start_date', today()->toDateString()) }}" required>
        </div>
        <div class="form-group">
            <label>Status Pembayaran *</label>
            <select name="payment_status" class="form-control" required>
                <option value="paid" {{ old('payment_status') === 'paid' ? 'selected' : '' }}>Lunas</option>
                <option value="unpaid" {{ old('payment_status') === 'unpaid' ? 'selected' : '' }}>Belum Bayar</option>
            </select>
        </div>
    </div>
    <div class="form-group">
        <label>Alamat</label>
        <textarea name="address" class="form-control">{{ old('address') }}</textarea>
    </div>
    <div class="form-group">
        <label>Catatan Internal</label>
        <textarea name="notes" class="form-control">{{ old('notes') }}</textarea>
    </div>
    <div style="display:flex;gap:10px;padding-top:8px;">
        <button type="submit" class="btn btn-cyan">Simpan Member</button>
        <a href="{{ route('admin.members.index') }}" class="btn btn-outline">Batal</a>
    </div>
    <p style="color:var(--muted);font-size:10px;">* Password acak sementara akan dibuat otomatis setelah member disimpan.</p>
</form>
@endsection
