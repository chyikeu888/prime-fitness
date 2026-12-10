@extends('admin.layout')
@section('title', 'Catat Pembayaran')

@section('content')
<div class="admin-section-header">
    <h2>Catat Pembayaran</h2>
    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<form method="POST" action="{{ route('admin.payments.store') }}" class="admin-form" style="max-width:620px;">
    @csrf
    <div class="form-group">
        <label>Member *</label>
        <select name="member_id" class="form-control" required>
            <option value="">Pilih member...</option>
            @foreach($members as $m)
            <option value="{{ $m->id }}" {{ (old('member_id', $preselectedMember?->id) == $m->id) ? 'selected' : '' }}>
                {{ $m->full_name }} ({{ $m->member_code }})
            </option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label>Paket Membership (Opsional)</label>
        <select name="plan_id" class="form-control">
            <option value="">— Tidak mengubah paket / manual —</option>
            @foreach($plans as $plan)
            <option value="{{ $plan->id }}" {{ (int) old('plan_id', $preselectedMember?->plan_id) === (int) $plan->id ? 'selected' : '' }}>
                {{ $plan->name }} ({{ $plan->duration_months }} bulan)
            </option>
            @endforeach
        </select>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="form-group">
            <label>Nominal (Rp) *</label>
            <input type="number" name="amount" class="form-control" value="{{ old('amount') }}" min="1" required>
        </div>
        <div class="form-group">
            <label>Metode *</label>
            <select name="method" class="form-control" required>
                <option value="cash" {{ old('method') === 'cash' ? 'selected' : '' }}>Tunai</option>
                <option value="transfer" {{ old('method') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                <option value="qris" {{ old('method') === 'qris' ? 'selected' : '' }}>QRIS</option>
            </select>
        </div>
        <div class="form-group">
            <label>Status *</label>
            <select name="status" class="form-control" required>
                <option value="paid" {{ old('status', 'paid') === 'paid' ? 'selected' : '' }}>Lunas</option>
                <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
            </select>
        </div>
        <div class="form-group">
            <label>Tanggal Pembayaran</label>
            <input type="date" name="paid_at" class="form-control" value="{{ old('paid_at', today()->toDateString()) }}">
        </div>
        <div class="form-group">
            <label>Periode Mulai *</label>
            <input type="date" name="period_start" class="form-control" value="{{ old('period_start', today()->toDateString()) }}" required>
        </div>
        <div class="form-group">
            <label>Periode Berakhir *</label>
            <input type="date" name="period_end" class="form-control" value="{{ old('period_end') }}" required>
        </div>
    </div>
    <div style="display:flex;gap:10px;padding-top:8px;">
        <button type="submit" class="btn btn-cyan">Simpan Pembayaran</button>
        <a href="{{ route('admin.payments.index') }}" class="btn btn-outline">Batal</a>
    </div>
    <p style="color:var(--muted);font-size:10px;margin-top:4px;">* Jika status lunas, tanggal mulai/berakhir member akan diperbarui otomatis.</p>
</form>
@endsection
