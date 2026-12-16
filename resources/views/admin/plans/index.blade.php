@extends('admin.layout')
@section('title', 'Kelola Paket')

@push('styles')
<style>
    .plans-tabs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 22px;
        border-bottom: 1px solid var(--line);
        padding-bottom: 14px;
    }
    .plans-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        background: var(--card);
        border: 1px solid var(--line);
        color: var(--muted);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        transition: all 0.15s ease;
    }
    .plans-tab-btn:hover {
        color: var(--text);
        border-color: rgba(41, 194, 236, 0.4);
    }
    .plans-tab-btn.is-active {
        background: rgba(41, 194, 236, 0.12);
        border-color: var(--cyan);
        color: var(--cyan);
    }
    .plans-tab-count {
        padding: 2px 7px;
        background: rgba(255, 255, 255, 0.06);
        font-size: 10px;
        border-radius: 3px;
    }
    .plans-tab-btn.is-active .plans-tab-count {
        background: var(--cyan);
        color: var(--cyan-dark);
    }
    .plans-split-grid {
        display: grid;
        grid-template-columns: 1fr 2fr;
        gap: 24px;
        align-items: start;
    }
    .pt-pkg-rows {
        display: grid;
        gap: 8px;
    }
    .pt-pkg-row {
        display: grid;
        grid-template-columns: 0.7fr 0.7fr 0.85fr 1.15fr auto;
        gap: 8px;
        align-items: center;
    }
    .pt-pkg-row input {
        padding: 8px 10px;
        font-size: 11px;
    }
    .additional-card-form {
        display: grid;
        grid-template-columns: 1.1fr 1.6fr 0.9fr auto;
        gap: 10px;
        align-items: end;
    }
    .additional-card-submit {
        display: flex;
        flex-direction: column;
        gap: 8px;
        align-items: flex-end;
    }
    .pt-meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }
    .pt-pkg-scroll {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .pt-pkg-header {
        display: grid;
        grid-template-columns: 0.7fr 0.7fr 0.85fr 1.15fr auto;
        gap: 8px;
        color: var(--muted);
        font-size: 9px;
        text-transform: uppercase;
        letter-spacing: .06em;
        margin-bottom: 4px;
    }
    @media (max-width: 1024px) {
        .plans-split-grid {
            grid-template-columns: 1fr;
        }
        .additional-card-form {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 640px) {
        .additional-card-form,
        .pt-meta-grid {
            grid-template-columns: 1fr;
        }
        .additional-card-submit {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            margin-top: 4px;
        }
        .additional-card-submit .btn {
            min-width: 110px;
        }
        .pt-pkg-header,
        .pt-pkg-rows {
            min-width: 410px;
        }
    }
</style>
@endpush

@section('content')
<div class="admin-section-header">
    <div>
        <h2>Kelola Paket</h2>
        <div style="color:var(--muted);font-size:11px;margin-top:4px;">
            Kelola <strong style="color:var(--cyan);">Paket Membership</strong> &amp; <strong style="color:var(--cyan);">Paket Personal Trainer (PT)</strong> — perubahan otomatis tersinkron ke halaman Pembayaran dan Beranda Member.
        </div>
    </div>
</div>

@if($errors->any())
<div class="flash flash-error" style="margin-bottom:18px;">
    <div>
        <strong>Periksa input berikut:</strong>
        <ul style="margin:6px 0 0 16px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

{{-- 2 Fitur di dalam Dashboard Paket --}}
<div class="plans-tabs" role="tablist">
    <button
        type="button"
        class="plans-tab-btn {{ $activeTab === 'membership' ? 'is-active' : '' }}"
        data-plans-tab="membership"
        onclick="switchPlansTab('membership')"
    >
        <span>Paket Membership</span>
        <span class="plans-tab-count">{{ $plans->count() }}</span>
    </button>
    <button
        type="button"
        class="plans-tab-btn {{ $activeTab === 'pt' ? 'is-active' : '' }}"
        data-plans-tab="pt"
        onclick="switchPlansTab('pt')"
    >
        <span>Paket Personal Trainer</span>
        <span class="plans-tab-count">{{ $trainers->count() }}</span>
    </button>
</div>

{{-- ═══ PANEL 1: PAKET MEMBERSHIP ═══ --}}
<div id="panelMembership" style="{{ $activeTab === 'membership' ? '' : 'display:none;' }}">
    <div class="plans-split-grid">
        {{-- Add Plan Form --}}
        <div style="background:var(--card);border:1px solid var(--line);padding:22px;">
            <div style="font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:16px;">Tambah Paket Membership</div>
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

        {{-- Plans List + Additional New Card --}}
        <div style="display:grid;gap:18px;align-content:start;">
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
                                    <button type="button" class="btn btn-outline btn-sm" onclick="openEdit({{ $plan->id }}, @js($plan->name), {{ $plan->duration_months }}, {{ $plan->student_price }}, {{ $plan->general_price }}, {{ $plan->is_active ? 1 : 0 }})">Edit</button>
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
                        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:40px;">Belum ada paket membership.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Additional New Card (Denda Kartu Member Hilang Saat Perpanjang) --}}
            <div style="background:var(--card);border:1px solid rgba(41,194,236,0.35);padding:20px 22px;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                    <div>
                        <div style="font-weight:800;font-size:13px;text-transform:uppercase;letter-spacing:.06em;color:var(--cyan);">
                            {{ $additionalNewCard->name }} — {{ $additionalNewCard->price_formatted }}
                        </div>
                        <div style="font-size:11px;color:var(--muted);margin-top:4px;">
                            {{ $additionalNewCard->description }}
                        </div>
                    </div>
                    <span class="badge {{ $additionalNewCard->is_active ? 'badge-active' : 'badge-expired' }}">
                        {{ $additionalNewCard->is_active ? 'Aktif di Pembayaran' : 'Nonaktif' }}
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.plans.additional-card.update') }}" class="additional-card-form">
                    @csrf @method('PUT')
                    <div class="form-group" style="margin:0;">
                        <label>Nama Biaya *</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $additionalNewCard->name) }}" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Keterangan Denda</label>
                        <input type="text" name="description" class="form-control" value="{{ old('description', $additionalNewCard->description) }}">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Harga Denda (Rp) *</label>
                        <input type="number" name="price" class="form-control" value="{{ old('price', $additionalNewCard->price) }}" min="0" required>
                    </div>
                    <div class="additional-card-submit">
                        <label style="display:flex;align-items:center;gap:6px;font-size:11px;color:var(--text);margin:0;">
                            <input type="checkbox" name="is_active" value="1" {{ $additionalNewCard->is_active ? 'checked' : '' }}>
                            Aktif
                        </label>
                        <button type="submit" class="btn btn-cyan btn-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ═══ PANEL 2: PAKET PERSONAL TRAINER (PT) ═══ --}}
<div id="panelPt" style="{{ $activeTab === 'pt' ? '' : 'display:none;' }}">
    <div style="background:rgba(41,194,236,0.06);border:1px solid rgba(41,194,236,0.28);padding:12px 16px;margin-bottom:16px;font-size:11px;display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:center;">
        <div>
            <strong style="color:var(--cyan);">Masa Aktif Standar PT:</strong>
            <span style="color:var(--text);">6 sesi = <strong>21 hari</strong> · 12 sesi = <strong>42 hari</strong> · 18 sesi = <strong>63 hari</strong></span>
        </div>
        <div style="color:var(--muted);">
            <strong style="color:#fbbf24;">Denda Reaktivasi Lewat Expired PT:</strong>
            &ge;3 hari Rp 25.000 · &ge;7 hari Rp 50.000 · &ge;14 hari Rp 100.000 · &ge;21 hari Rp 150.000 · &ge;30 hari Rp 200.000
        </div>
    </div>

    <div class="plans-split-grid">
        {{-- Add PT Form --}}
        <div style="background:var(--card);border:1px solid var(--line);padding:22px;">
            <div style="font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:16px;">Tambah Paket Personal Trainer</div>
            <form method="POST" action="{{ route('admin.plans.trainers.store') }}" class="admin-form">
                @csrf
                <div class="form-group">
                    <label>Nama Coach *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Contoh: Coach Onoy" required>
                </div>
                <div class="pt-meta-grid">
                    <div class="form-group">
                        <label>Nama Badge (Beranda)</label>
                        <input type="text" name="short_name" class="form-control" value="{{ old('short_name') }}" placeholder="Otomatis: ONOY">
                    </div>
                    <div class="form-group">
                        <label>Subjudul / Sertifikasi</label>
                        <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle') }}" placeholder="Contoh: Max academy sertified">
                    </div>
                </div>
                <div class="form-group">
                    <label>Spesialisasi (pisahkan dengan koma)</label>
                    <textarea name="specialties_text" class="form-control" style="min-height:66px;" placeholder="Body recomposition, Muscle gain, Fat loss, Maintenance">{{ old('specialties_text') }}</textarea>
                </div>

                <div class="form-group">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
                        <label style="margin:0;">Paket Sesi &amp; Harga (Rp) *</label>
                        <button type="button" class="btn btn-outline btn-sm" onclick="addPtPackageRow('addPtPkgRows')">+ Tambah Sesi</button>
                    </div>
                    <div class="pt-pkg-scroll">
                        <div class="pt-pkg-header">
                            <span>Sesi</span><span>Free</span><span>Expired (Hari)</span><span>Harga (Rp)</span><span></span>
                        </div>
                        <div id="addPtPkgRows" class="pt-pkg-rows">
                            @foreach([['sessions' => 6, 'bonus' => 0, 'expiry' => 21, 'price' => 600000], ['sessions' => 12, 'bonus' => 1, 'expiry' => 42, 'price' => 1200000], ['sessions' => 18, 'bonus' => 2, 'expiry' => 63, 'price' => 1800000]] as $idx => $defaultPkg)
                            <div class="pt-pkg-row">
                                <input type="number" name="packages[{{ $idx }}][sessions]" class="form-control" value="{{ $defaultPkg['sessions'] }}" min="1" placeholder="6" required>
                                <input type="number" name="packages[{{ $idx }}][bonus_sessions]" class="form-control" value="{{ $defaultPkg['bonus'] }}" min="0" placeholder="0">
                                <input type="number" name="packages[{{ $idx }}][expiry_days]" class="form-control" value="{{ $defaultPkg['expiry'] }}" min="1" max="365" placeholder="21" required>
                                <input type="number" name="packages[{{ $idx }}][price]" class="form-control" value="{{ $defaultPkg['price'] }}" min="0" placeholder="600000" required>
                                <button type="button" class="btn btn-red btn-sm" onclick="removePtPackageRow(this)" title="Hapus baris">×</button>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div style="display:flex;gap:18px;flex-wrap:wrap;">
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text);">
                        <input type="checkbox" name="is_certified" value="1" {{ old('is_certified') ? 'checked' : '' }}>
                        Certified
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text);">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                        Coach Aktif
                    </label>
                </div>

                <button type="submit" class="btn btn-cyan" style="width:100%;justify-content:center;">Tambah Paket PT</button>
            </form>
        </div>

        {{-- PT List --}}
        <div class="admin-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Coach</th>
                        <th>Spesialisasi</th>
                        <th>Paket Sesi &amp; Harga</th>
                        <th>Member</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($trainers as $trainer)
                    <tr>
                        <td>
                            <div style="font-weight:700;">{{ $trainer->name }}</div>
                            <div style="font-size:10px;color:var(--cyan);margin-top:2px;">USING PT "{{ strtoupper($trainer->short_name) }}"</div>
                            @if($trainer->subtitle)
                            <div style="font-size:10px;color:var(--muted);margin-top:2px;">{{ $trainer->subtitle }}</div>
                            @endif
                            @if($trainer->is_certified)
                            <span class="badge badge-paid" style="margin-top:4px;">Certified</span>
                            @endif
                        </td>
                        <td style="font-size:11px;color:var(--muted);max-width:210px;">
                            @if(!empty($trainer->specialties))
                                {{ implode(', ', $trainer->specialties) }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <div style="display:grid;gap:4px;font-size:11px;">
                                @foreach(($trainer->session_packages ?? []) as $pkg)
                                @php
                                    $pkgExp = (int) ($pkg['expiry_days'] ?? \App\Models\PersonalTrainer::defaultExpiryDaysForSessions((int) $pkg['sessions']));
                                @endphp
                                <div style="display:flex;justify-content:space-between;gap:12px;white-space:nowrap;">
                                    <span>
                                        {{ $pkg['sessions'] }}x sesi
                                        @if(!empty($pkg['bonus_sessions']))
                                        <small style="color:#4ade80;">(free {{ $pkg['bonus_sessions'] }} sesi)</small>
                                        @endif
                                        <small style="color:var(--muted);">• Expired {{ $pkgExp }} hari</small>
                                    </span>
                                    <strong style="color:var(--cyan);">Rp {{ number_format((int) $pkg['price'], 0, ',', '.') }}</strong>
                                </div>
                                @endforeach
                            </div>
                        </td>
                        <td>{{ $trainer->members_count }}</td>
                        <td>
                            <span class="badge {{ $trainer->is_active ? 'badge-active' : 'badge-expired' }}">
                                {{ $trainer->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    data-trainer='@json($trainer)'
                                    onclick="openTrainerEdit(this)"
                                >
                                    Edit
                                </button>
                                @if($trainer->members_count === 0)
                                <form method="POST" action="{{ route('admin.plans.trainers.destroy', $trainer) }}" onsubmit="return confirm('Hapus paket Personal Trainer ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-red btn-sm">Hapus</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:40px;">Belum ada paket Personal Trainer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Edit Modal: Paket Membership --}}
<div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.72);z-index:100;place-items:center;padding:20px;">
    <div style="background:var(--card);border:1px solid var(--line);padding:28px;width:min(440px,100%);position:relative;">
        <div style="font-weight:800;font-size:14px;margin-bottom:20px;">Edit Paket Membership</div>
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

{{-- Edit Modal: Paket Personal Trainer --}}
<div id="editTrainerModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.72);z-index:100;place-items:center;padding:20px;overflow-y:auto;">
    <div style="background:var(--card);border:1px solid var(--line);padding:28px;width:min(540px,100%);position:relative;">
        <div style="font-weight:800;font-size:14px;margin-bottom:20px;">Edit Paket Personal Trainer</div>
        <form id="editTrainerForm" method="POST" class="admin-form">
            @csrf @method('PUT')
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>Nama Coach *</label>
                    <input type="text" name="name" id="editTrainerName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Nama Badge (Beranda)</label>
                    <input type="text" name="short_name" id="editTrainerShortName" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Subjudul / Sertifikasi</label>
                <input type="text" name="subtitle" id="editTrainerSubtitle" class="form-control">
            </div>
            <div class="form-group">
                <label>Spesialisasi (pisahkan dengan koma)</label>
                <textarea name="specialties_text" id="editTrainerSpecialties" class="form-control" style="min-height:66px;"></textarea>
            </div>
            <div class="form-group">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
                    <label style="margin:0;">Paket Sesi &amp; Harga (Rp) *</label>
                    <button type="button" class="btn btn-outline btn-sm" onclick="addPtPackageRow('editPtPkgRows')">+ Tambah Sesi</button>
                </div>
                <div class="pt-pkg-scroll">
                    <div class="pt-pkg-header">
                        <span>Sesi</span><span>Free</span><span>Expired (Hari)</span><span>Harga (Rp)</span><span></span>
                    </div>
                    <div id="editPtPkgRows" class="pt-pkg-rows"></div>
                </div>
            </div>
            <div style="display:flex;gap:18px;flex-wrap:wrap;">
                <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text);">
                    <input type="checkbox" name="is_certified" id="editTrainerCertified" value="1"> Certified
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text);">
                    <input type="checkbox" name="is_active" id="editTrainerActive" value="1"> Coach Aktif
                </label>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-cyan">Simpan Perubahan</button>
                <button type="button" class="btn btn-outline" onclick="closeTrainerEdit()">Batal</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
let ptRowCounter = 100;

function switchPlansTab(tab) {
    const isPt = tab === 'pt';
    const membershipPanel = document.getElementById('panelMembership');
    const ptPanel = document.getElementById('panelPt');
    if (membershipPanel) membershipPanel.style.display = isPt ? 'none' : '';
    if (ptPanel) ptPanel.style.display = isPt ? '' : 'none';

    document.querySelectorAll('[data-plans-tab]').forEach(function (btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-plans-tab') === tab);
    });

    if (window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url.toString());
    }
}

function defaultPtExpiryDays(sessions) {
    const s = Number(sessions || 0);
    if (s === 6) return 21;
    if (s === 12) return 42;
    if (s === 18) return 63;
    return Math.max(7, Math.round(s * 3.5));
}

function buildPtPackageRow(sessions, bonus, expiryDays, price) {
    const idx = ptRowCounter++;
    const row = document.createElement('div');
    row.className = 'pt-pkg-row';
    row.innerHTML =
        '<input type="number" name="packages[' + idx + '][sessions]" class="form-control" min="1" required>' +
        '<input type="number" name="packages[' + idx + '][bonus_sessions]" class="form-control" min="0">' +
        '<input type="number" name="packages[' + idx + '][expiry_days]" class="form-control" min="1" max="365" required>' +
        '<input type="number" name="packages[' + idx + '][price]" class="form-control" min="0" required>' +
        '<button type="button" class="btn btn-red btn-sm" onclick="removePtPackageRow(this)" title="Hapus baris">×</button>';
    const inputs = row.querySelectorAll('input');
    inputs[0].value = sessions ?? '';
    inputs[1].value = bonus ?? 0;
    inputs[2].value = expiryDays || (sessions ? defaultPtExpiryDays(sessions) : 21);
    inputs[3].value = price ?? '';
    return row;
}

function addPtPackageRow(containerId) {
    const container = document.getElementById(containerId);
    if (container) {
        container.appendChild(buildPtPackageRow('', 0, 21, ''));
    }
}

function removePtPackageRow(btn) {
    const container = btn.closest('.pt-pkg-rows');
    if (!container || container.querySelectorAll('.pt-pkg-row').length <= 1) {
        return;
    }
    btn.closest('.pt-pkg-row').remove();
}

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

function openTrainerEdit(btn) {
    const trainer = JSON.parse(btn.getAttribute('data-trainer'));
    document.getElementById('editTrainerModal').style.display = 'grid';
    document.getElementById('editTrainerForm').action = '/admin/plans/trainers/' + trainer.id;
    document.getElementById('editTrainerName').value = trainer.name || '';
    document.getElementById('editTrainerShortName').value = trainer.short_name || '';
    document.getElementById('editTrainerSubtitle').value = trainer.subtitle || '';
    document.getElementById('editTrainerSpecialties').value = Array.isArray(trainer.specialties) ? trainer.specialties.join(', ') : '';
    document.getElementById('editTrainerCertified').checked = Boolean(trainer.is_certified);
    document.getElementById('editTrainerActive').checked = Boolean(trainer.is_active);

    const container = document.getElementById('editPtPkgRows');
    container.innerHTML = '';
    const pkgs = Array.isArray(trainer.session_packages) && trainer.session_packages.length
        ? trainer.session_packages
        : [{ sessions: 6, bonus_sessions: 0, expiry_days: 21, price: 600000 }];
    pkgs.forEach(function (pkg) {
        container.appendChild(buildPtPackageRow(pkg.sessions, pkg.bonus_sessions || 0, pkg.expiry_days || defaultPtExpiryDays(pkg.sessions), pkg.price));
    });
}
function closeTrainerEdit() { document.getElementById('editTrainerModal').style.display = 'none'; }
</script>
@endpush
@endsection
