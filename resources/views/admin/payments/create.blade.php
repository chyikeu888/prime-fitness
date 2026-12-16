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
        'id'                    => $m->id,
        'name'                  => $m->full_name,
        'code'                  => $m->member_code,
        'label'                 => $m->full_name . ' (' . $m->member_code . ')',
        'category'              => $m->category,
        'needs_registration_fee'=> $m->shouldPayRegistrationFee(),
        'is_pt_expired'         => $m->is_pt_expired,
        'pt_overdue_days'       => $m->pt_overdue_days,
        'pt_penalty'            => $m->pt_reactivation_penalty,
        'pt_name'               => $m->personalTrainer?->name,
        'pt_remaining'          => $m->pt_remaining_sessions,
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
        <select name="plan_id" id="adminPlanSelect" class="form-control">
            <option value="">— Tidak mengubah paket / manual —</option>
            @foreach($plans as $plan)
            <option
                value="{{ $plan->id }}"
                data-student-price="{{ $plan->student_price }}"
                data-general-price="{{ $plan->general_price }}"
                data-months="{{ $plan->duration_months }}"
                {{ (int) old('plan_id', $preselectedMember?->plan_id) === (int) $plan->id ? 'selected' : '' }}
            >
                {{ $plan->name }} ({{ $plan->duration_months }} bulan)
            </option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label>Personal Trainer (Opsional)</label>
        @php
            $preselectedPt = old('pt_selection', ($preselectedMember?->personal_trainer_id && $preselectedMember?->pt_sessions) ? ($preselectedMember->personal_trainer_id . ':' . $preselectedMember->pt_sessions) : 'none');
        @endphp
        <select name="pt_selection" id="adminPtSelect" class="form-control">
            <option value="none" data-pt-price="0" data-applies-penalty="0" {{ $preselectedPt === 'none' ? 'selected' : '' }}>Tidak Memakai PT (Rp 0)</option>
            <option value="reactivate" id="adminPtReactivateOption" data-pt-price="0" data-applies-penalty="1" style="{{ ($preselectedMember && $preselectedMember->is_pt_expired) ? '' : 'display:none;' }}" {{ ($preselectedMember && $preselectedMember->is_pt_expired) ? 'selected' : '' }}>
                Aktifkan Kembali PT Saat Ini (Bayar Denda Keterlambatan Saja)
            </option>
            @foreach($trainers as $trainer)
                @foreach(($trainer->session_packages ?? []) as $pkg)
                    @php
                        $ptVal = $trainer->id . ':' . $pkg['sessions'];
                        $sesiLabel = \App\Models\PersonalTrainer::formatSessionLabel((int) $pkg['sessions'], (int) ($pkg['bonus_sessions'] ?? 0));
                        $pkgExp = (int) ($pkg['expiry_days'] ?? \App\Models\PersonalTrainer::defaultExpiryDaysForSessions((int) $pkg['sessions']));
                    @endphp
                    <option value="{{ $ptVal }}" data-pt-price="{{ (int) $pkg['price'] }}" data-applies-penalty="1" {{ (!($preselectedMember && $preselectedMember->is_pt_expired) && $preselectedPt === $ptVal) ? 'selected' : '' }}>
                        {{ $trainer->name }} — {{ $sesiLabel }} • Expired {{ $pkgExp }} hari (Rp {{ number_format((int) $pkg['price'], 0, ',', '.') }})
                    </option>
                @endforeach
            @endforeach
        </select>
    </div>
    @if($additionalCardAddon->is_active)
    <div class="form-group" style="margin-bottom:0;">
        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:12px;color:#fbbf24;cursor:pointer;">
            <input type="checkbox" name="additional_new_card" id="adminAdditionalNewCard" value="1" data-card-fee="{{ (int) $additionalCardAddon->price }}" {{ old('additional_new_card') ? 'checked' : '' }}>
            {{ $additionalCardAddon->name }} (+ {{ $additionalCardAddon->price_formatted }}) — {{ $additionalCardAddon->description }}
        </label>
    </div>
    @endif
    <div id="adminFeeBreakdownBox" style="display:none;margin-bottom:16px;padding:12px 14px;background:var(--bg-2);border:1px solid var(--line);font-size:12px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
            <span style="color:var(--muted);">Harga Paket</span>
            <strong id="adminPackagePriceText">Rp 0</strong>
        </div>
        <div id="adminCardFeeRow" style="display:none;justify-content:space-between;margin-bottom:6px;">
            <span style="color:#fbbf24;">{{ $additionalCardAddon->name }} (Kartu Hilang)</span>
            <strong id="adminCardFeeText" style="color:#fbbf24;">{{ $additionalCardAddon->price_formatted }}</strong>
        </div>
        <div id="adminPtFeeRow" style="display:none;justify-content:space-between;margin-bottom:6px;">
            <span style="color:var(--muted);">Biaya Personal Trainer</span>
            <strong id="adminPtPriceText" style="color:var(--cyan);">Rp 0</strong>
        </div>
        <div id="adminPtPenaltyRow" style="display:none;justify-content:space-between;margin-bottom:6px;">
            <span style="color:#fbbf24;" id="adminPtPenaltyLabel">Denda Reaktivasi PT</span>
            <strong id="adminPtPenaltyText" style="color:#fbbf24;">Rp 0</strong>
        </div>
        <div id="adminRegFeeRow" style="display:none;justify-content:space-between;margin-bottom:6px;">
            <span style="color:var(--muted);">Biaya Pendaftaran (Member Baru Website)</span>
            <strong style="color:var(--cyan);">Rp 25.000</strong>
        </div>
        <div style="display:flex;justify-content:space-between;padding-top:6px;border-top:1px solid var(--line);">
            <span style="color:var(--muted);">Total Nominal</span>
            <strong id="adminTotalPriceText" style="color:var(--cyan);">Rp 0</strong>
        </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="form-group">
            <label>Nominal (Rp) *</label>
            <input type="number" name="amount" id="adminAmountInput" class="form-control" value="{{ old('amount') }}" min="1" required>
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
    const planSelectEl = document.getElementById('adminPlanSelect');
    const ptSelectEl = document.getElementById('adminPtSelect');
    const amountInputEl = document.getElementById('adminAmountInput');
    const feeBoxEl = document.getElementById('adminFeeBreakdownBox');
    const pkgPriceEl = document.getElementById('adminPackagePriceText');
    const cardFeeCheckboxEl = document.getElementById('adminAdditionalNewCard');
    const cardFeeRowEl = document.getElementById('adminCardFeeRow');
    const cardFeeTextEl = document.getElementById('adminCardFeeText');
    const ptFeeRowEl = document.getElementById('adminPtFeeRow');
    const ptPriceEl = document.getElementById('adminPtPriceText');
    const ptPenaltyRowEl = document.getElementById('adminPtPenaltyRow');
    const ptPenaltyLabelEl = document.getElementById('adminPtPenaltyLabel');
    const ptPenaltyTextEl = document.getElementById('adminPtPenaltyText');
    const ptReactivateOpt = document.getElementById('adminPtReactivateOption');
    const regFeeRowEl = document.getElementById('adminRegFeeRow');
    const totalPriceEl = document.getElementById('adminTotalPriceText');
    let selectedLabel = searchEl ? searchEl.value : '';

    if (!searchEl || !resultsEl || !hiddenIdEl) return;

    function formatRp(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function updateAdminFeeBreakdown() {
        if (!feeBoxEl || !planSelectEl || !amountInputEl) return;
        const selectedMember = members.find((m) => String(m.id) === String(hiddenIdEl.value));
        const selectedOpt = planSelectEl.options[planSelectEl.selectedIndex];
        const hasPlan = selectedOpt && selectedOpt.value !== '';
        const selectedPtOpt = ptSelectEl ? ptSelectEl.options[ptSelectEl.selectedIndex] : null;
        const ptFee = selectedPtOpt ? (Number(selectedPtOpt.dataset.ptPrice || 0) || 0) : 0;
        const appliesPenalty = selectedPtOpt && selectedPtOpt.dataset.appliesPenalty === '1';
        const isPtExpired = selectedMember ? Boolean(selectedMember.is_pt_expired) : false;
        if (ptReactivateOpt) {
            ptReactivateOpt.style.display = isPtExpired ? '' : 'none';
            if (isPtExpired && selectedMember.pt_name) {
                ptReactivateOpt.textContent = 'Aktifkan Kembali ' + selectedMember.pt_name + ' (Sisa ' + (selectedMember.pt_remaining || 0) + 'x sesi — Denda Saja)';
            }
        }
        const ptPenalty = (appliesPenalty && isPtExpired && selectedMember) ? (Number(selectedMember.pt_penalty || 0) || 0) : 0;
        const needsRegFee = selectedMember ? Boolean(selectedMember.needs_registration_fee) : false;
        const regFee = needsRegFee ? 25000 : 0;
        const cardFee = (cardFeeCheckboxEl && cardFeeCheckboxEl.checked)
            ? (Number(cardFeeCheckboxEl.dataset.cardFee || 0) || 0)
            : 0;

        if (!hasPlan && !needsRegFee && cardFee === 0 && ptFee === 0 && ptPenalty === 0) {
            feeBoxEl.style.display = 'none';
            return;
        }

        let pkgPrice = 0;
        if (hasPlan) {
            const isStudent = selectedMember && selectedMember.category === 'student';
            pkgPrice = Number(isStudent ? selectedOpt.dataset.studentPrice : selectedOpt.dataset.generalPrice) || 0;
            amountInputEl.value = pkgPrice + regFee + cardFee + ptFee + ptPenalty;
        } else {
            pkgPrice = Math.max(0, (Number(amountInputEl.value) || 0) - regFee - cardFee - ptFee - ptPenalty);
            if ((cardFee + ptFee + ptPenalty) > 0 && Number(amountInputEl.value || 0) < cardFee + ptFee + ptPenalty + regFee) {
                amountInputEl.value = pkgPrice + regFee + cardFee + ptFee + ptPenalty;
            }
        }

        feeBoxEl.style.display = 'block';
        if (pkgPriceEl) pkgPriceEl.textContent = formatRp(pkgPrice);
        if (cardFeeRowEl) cardFeeRowEl.style.display = cardFee > 0 ? 'flex' : 'none';
        if (cardFeeTextEl) cardFeeTextEl.textContent = formatRp(cardFee);
        if (ptFeeRowEl) ptFeeRowEl.style.display = ptFee > 0 ? 'flex' : 'none';
        if (ptPriceEl) ptPriceEl.textContent = formatRp(ptFee);
        if (ptPenaltyRowEl) ptPenaltyRowEl.style.display = ptPenalty > 0 ? 'flex' : 'none';
        if (ptPenaltyLabelEl) {
            ptPenaltyLabelEl.textContent = selectedMember && selectedMember.pt_overdue_days
                ? 'Denda Reaktivasi PT (Lewat ' + selectedMember.pt_overdue_days + ' hari)'
                : 'Denda Reaktivasi PT';
        }
        if (ptPenaltyTextEl) ptPenaltyTextEl.textContent = formatRp(ptPenalty);
        if (regFeeRowEl) regFeeRowEl.style.display = needsRegFee ? 'flex' : 'none';
        if (totalPriceEl) totalPriceEl.textContent = formatRp(pkgPrice + regFee + cardFee + ptFee + ptPenalty);
    }

    if (planSelectEl) {
        planSelectEl.addEventListener('change', updateAdminFeeBreakdown);
    }
    if (ptSelectEl) {
        ptSelectEl.addEventListener('change', updateAdminFeeBreakdown);
    }
    if (cardFeeCheckboxEl) {
        cardFeeCheckboxEl.addEventListener('change', updateAdminFeeBreakdown);
    }
    if (amountInputEl) {
        amountInputEl.addEventListener('input', function () {
            if (!planSelectEl || planSelectEl.value === '') {
                updateAdminFeeBreakdown();
            }
        });
    }
    updateAdminFeeBreakdown();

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
                    updateAdminFeeBreakdown();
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
