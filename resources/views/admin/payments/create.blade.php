@extends('admin.layout')
@section('title', 'Catat Pembayaran')

@push('styles')
<style>
    .member-search-wrap {
        position: relative;
    }
    .member-search-results {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        z-index: 40;
        max-height: 240px;
        overflow-y: auto;
        background: #131b26;
        border: 1px solid rgba(41, 194, 236, 0.45);
        border-radius: 6px;
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.45);
        display: none;
    }
    .member-search-results.is-open {
        display: block;
    }
    .member-search-item {
        width: 100%;
        padding: 10px 14px;
        border: 0;
        border-bottom: 1px solid rgba(159, 178, 189, 0.08);
        background: transparent;
        color: var(--text);
        text-align: left;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .member-search-item:last-child {
        border-bottom: 0;
    }
    .member-search-item:hover {
        background: rgba(41, 194, 236, 0.12);
    }
    .member-search-code {
        font-family: monospace;
        font-size: 11px;
        color: var(--cyan);
        flex-shrink: 0;
    }
    .member-search-empty {
        padding: 10px 14px;
        color: var(--muted);
        font-size: 11px;
    }
</style>
@endpush

@section('content')
@php
    $selectedMemberId = old('member_id', $preselectedMember?->id);
    $selectedMemberObj = $selectedMemberId ? $members->firstWhere('id', (int) $selectedMemberId) : null;
    $selectedMemberText = $selectedMemberObj ? ($selectedMemberObj->full_name . ' (' . $selectedMemberObj->member_code . ')') : '';
    $memberOptions = $members->map(fn ($m) => [
        'id'    => $m->id,
        'name'  => $m->full_name,
        'code'  => $m->member_code,
        'label' => $m->full_name . ' (' . $m->member_code . ')',
    ])->values();
@endphp

<div class="admin-section-header">
    <h2>Catat Pembayaran</h2>
    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<form method="POST" action="{{ route('admin.payments.store') }}" class="admin-form" id="paymentCreateForm" style="max-width:620px;">
    @csrf
    <div class="form-group">
        <label for="paymentMemberSearch">Member *</label>
        <div class="member-search-wrap">
            <input type="hidden" name="member_id" id="paymentMemberId" value="{{ $selectedMemberId }}">
            <input
                type="text"
                id="paymentMemberSearch"
                class="form-control"
                placeholder="Ketik nama atau nomor member..."
                value="{{ $selectedMemberText }}"
                autocomplete="off"
                required
            >
            <div id="paymentMemberResults" class="member-search-results"></div>
        </div>
        <small id="paymentMemberHint" style="display:none;color:var(--red);font-size:10px;margin-top:4px;">Pilih member dari daftar hasil ketikan terlebih dahulu.</small>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const members = @json($memberOptions);
    const formEl = document.getElementById('paymentCreateForm');
    const hiddenIdEl = document.getElementById('paymentMemberId');
    const searchEl = document.getElementById('paymentMemberSearch');
    const resultsEl = document.getElementById('paymentMemberResults');
    const hintEl = document.getElementById('paymentMemberHint');
    let selectedLabel = searchEl ? searchEl.value : '';

    if (!searchEl || !resultsEl || !hiddenIdEl) return;

    function renderResults(query) {
        const q = query.trim().toLowerCase();
        resultsEl.innerHTML = '';

        if (q === '') {
            resultsEl.classList.remove('is-open');
            return;
        }

        const matches = members.filter(function (m) {
            return m.name.toLowerCase().includes(q) || String(m.code).toLowerCase().includes(q);
        }).slice(0, 12);

        if (matches.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'member-search-empty';
            empty.textContent = 'Member tidak ditemukan.';
            resultsEl.appendChild(empty);
        } else {
            matches.forEach(function (m) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'member-search-item';

                const nameSpan = document.createElement('span');
                nameSpan.textContent = m.name;

                const codeSpan = document.createElement('span');
                codeSpan.className = 'member-search-code';
                codeSpan.textContent = m.code;

                btn.appendChild(nameSpan);
                btn.appendChild(codeSpan);

                btn.addEventListener('click', function () {
                    hiddenIdEl.value = m.id;
                    searchEl.value = m.label;
                    selectedLabel = m.label;
                    resultsEl.classList.remove('is-open');
                    if (hintEl) hintEl.style.display = 'none';
                });

                resultsEl.appendChild(btn);
            });
        }

        resultsEl.classList.add('is-open');
    }

    searchEl.addEventListener('input', function () {
        if (this.value !== selectedLabel) {
            hiddenIdEl.value = '';
        }
        renderResults(this.value);
    });

    searchEl.addEventListener('focus', function () {
        if (this.value.trim() !== '' && hiddenIdEl.value === '') {
            renderResults(this.value);
        }
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.member-search-wrap')) {
            resultsEl.classList.remove('is-open');
        }
    });

    if (formEl) {
        formEl.addEventListener('submit', function (e) {
            if (!hiddenIdEl.value) {
                e.preventDefault();
                if (hintEl) hintEl.style.display = 'block';
                searchEl.focus();
                renderResults(searchEl.value);
            }
        });
    }
});
</script>
@endpush
