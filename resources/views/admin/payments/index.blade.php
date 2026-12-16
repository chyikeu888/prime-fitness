@extends('admin.layout')
@section('title', 'Pembayaran')

@push('styles')
<style>
    .payments-filter-bar {
        background: var(--card);
        border: 1px solid var(--line);
        padding: 16px;
        margin-bottom: 18px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        width: 100%;
        min-width: 0;
    }
    .payments-filter-row1 {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr;
        gap: 10px;
    }
    .payments-filter-row2 {
        display: grid;
        grid-template-columns: repeat(4, 1fr) auto;
        gap: 10px;
        align-items: center;
    }
    .payments-filter-row1 > *,
    .payments-filter-row2 > *,
    .payments-summary-grid > * {
        min-width: 0;
    }
    .payments-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    @media (max-width: 980px) {
        .payments-filter-row1,
        .payments-filter-row2,
        .payments-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 600px) {
        .payments-filter-bar {
            padding: 14px;
        }
        .payments-filter-row1,
        .payments-filter-row2,
        .payments-summary-grid {
            grid-template-columns: 1fr;
        }
        .payments-filter-actions {
            width: 100%;
        }
        .payments-filter-actions .btn {
            flex: 1;
            min-height: 42px;
        }
    }
</style>
@endpush

@section('content')
@php
    $dayNames = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $activeStatus = $filters['status'] ?? '';
    $activePackageType = $filters['package_type'] ?? '';
    $activeDayOfWeek = $filters['day_of_week'] ?? '';
    $activeDay = $filters['day'] ?? '';
    $activeMonth = $filters['month'] ?? '';
    $activeYear = $filters['year'] ?? '';
@endphp

<div class="admin-section-header">
    <div>
        <h2>Riwayat Pembayaran</h2>
        <div style="color:var(--muted);font-size:11px;margin-top:4px;">
            Rincian biaya Paket Membership &amp; Paket Personal Trainer dipisah dan terhitung ke Total Biaya keseluruhan.
        </div>
    </div>
    <a href="{{ route('admin.payments.create') }}" class="btn btn-cyan">+ Catat Pembayaran</a>
</div>

<form method="GET" action="{{ route('admin.payments.index') }}" class="payments-filter-bar">
    <div class="payments-filter-row1">
        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Cari nama member, kode, referensi, paket, atau coach PT..."
            value="{{ $filters['search'] ?? '' }}"
        >
        <select name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="paid" {{ $activeStatus === 'paid' ? 'selected' : '' }}>Lunas</option>
            <option value="pending" {{ $activeStatus === 'pending' ? 'selected' : '' }}>Menunggu</option>
            <option value="cancelled" {{ $activeStatus === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            <option value="membership_only" {{ $activeStatus === 'membership_only' ? 'selected' : '' }}>Pembayaran Membership Saja</option>
            <option value="with_pt" {{ $activeStatus === 'with_pt' ? 'selected' : '' }}>Pembayaran PT (Dengan PT)</option>
        </select>
        <select name="package_type" class="form-control">
            <option value="">Semua Paket (Membership &amp; PT)</option>
            <option value="membership_only" {{ $activePackageType === 'membership_only' ? 'selected' : '' }}>Khusus Membership (Tanpa PT)</option>
            <option value="with_pt" {{ $activePackageType === 'with_pt' ? 'selected' : '' }}>Dengan Paket PT</option>
        </select>
    </div>

    <div class="payments-filter-row2">
        <select name="day_of_week" class="form-control">
            <option value="">Semua Hari</option>
            @foreach($dayNames as $dowNum => $dowLabel)
            <option value="{{ $dowNum }}" {{ (string) $activeDayOfWeek === (string) $dowNum ? 'selected' : '' }}>{{ $dowLabel }}</option>
            @endforeach
        </select>
        <select name="day" class="form-control">
            <option value="">Semua Tanggal</option>
            @for($d = 1; $d <= 31; $d++)
            <option value="{{ $d }}" {{ (string) $activeDay === (string) $d ? 'selected' : '' }}>Tanggal {{ $d }}</option>
            @endfor
        </select>
        <select name="month" class="form-control">
            <option value="">Semua Bulan</option>
            @foreach($monthNames as $mNum => $mLabel)
            <option value="{{ $mNum }}" {{ (string) $activeMonth === (string) $mNum ? 'selected' : '' }}>{{ $mLabel }}</option>
            @endforeach
        </select>
        <select name="year" class="form-control">
            <option value="">Semua Tahun</option>
            @foreach($availableYears as $y)
            <option value="{{ $y }}" {{ (string) $activeYear === (string) $y ? 'selected' : '' }}>{{ $y }}</option>
            @endforeach
        </select>
        <div class="payments-filter-actions" style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-cyan">Cari</button>
            @if(!empty($filters))
            <a href="{{ route('admin.payments.index', ['reset' => 1]) }}" class="btn btn-outline">Reset</a>
            @endif
        </div>
    </div>

    @if(!empty($filters))
    <div style="font-size:11px;color:var(--cyan);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <span style="padding:2px 8px;background:rgba(41,194,236,0.12);border:1px solid rgba(41,194,236,0.3);font-weight:700;">Filter Tersimpan Aktif</span>
        <span style="color:var(--muted);">Pencarian tetap tersimpan sampai Anda menekan Reset.</span>
    </div>
    @endif
</form>

{{-- Ringkasan Pemisahan Biaya & Total Biaya --}}
<div class="payments-summary-grid">
    <div style="background:var(--card);border:1px solid var(--line);padding:14px 16px;">
        <div style="font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;">Total Transaksi</div>
        <div style="font-size:20px;font-weight:800;margin-top:4px;">{{ number_format($summary['count'], 0, ',', '.') }}</div>
        <div style="font-size:10px;color:var(--muted);margin-top:2px;">Sesuai filter aktif</div>
    </div>
    <div style="background:var(--card);border:1px solid var(--line);padding:14px 16px;">
        <div style="font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;">Rincian Biaya Membership</div>
        <div style="font-size:20px;font-weight:800;color:var(--text);margin-top:4px;">Rp {{ number_format($summary['membership_total'], 0, ',', '.') }}</div>
        <div style="font-size:10px;color:var(--muted);margin-top:2px;">
            Paket Rp {{ number_format($summary['package_total'], 0, ',', '.') }}
            @if($summary['registration_total'] > 0) + Daftar Rp {{ number_format($summary['registration_total'], 0, ',', '.') }} @endif
            @if(($summary['additional_card_total'] ?? 0) > 0) + New Card Rp {{ number_format($summary['additional_card_total'], 0, ',', '.') }} @endif
        </div>
    </div>
    <div style="background:var(--card);border:1px solid var(--line);padding:14px 16px;">
        <div style="font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;">Rincian Biaya PT</div>
        <div style="font-size:20px;font-weight:800;color:var(--cyan);margin-top:4px;">Rp {{ number_format($summary['pt_total'], 0, ',', '.') }}</div>
        <div style="font-size:10px;color:var(--muted);margin-top:2px;">
            Paket PT Rp {{ number_format($summary['pt_base_total'], 0, ',', '.') }}
            @if($summary['pt_penalty_total'] > 0) + Denda Rp {{ number_format($summary['pt_penalty_total'], 0, ',', '.') }} @endif
        </div>
    </div>
    <div style="background:var(--card);border:1px solid rgba(41,194,236,0.4);padding:14px 16px;">
        <div style="font-size:10px;color:var(--cyan);text-transform:uppercase;letter-spacing:.08em;font-weight:700;">Total Biaya (Membership + PT)</div>
        <div style="font-size:20px;font-weight:800;color:var(--cyan);margin-top:4px;">Rp {{ number_format($summary['grand_total'], 0, ',', '.') }}</div>
        <div style="font-size:10px;color:var(--muted);margin-top:2px;">Akumulasi keseluruhan</div>
    </div>
</div>

<div class="admin-table-wrap">
    <table>
        <thead>
            <tr>
                <th>Referensi</th>
                <th>Member</th>
                <th>Paket Membership</th>
                <th>Paket PT</th>
                <th>Total Biaya</th>
                <th>Metode</th>
                <th>Status</th>
                <th>Bukti</th>
                <th>Periode</th>
                <th>Hari, Tanggal, Bulan, Tahun</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $pay)
            <tr>
                <td style="font-family:monospace;font-size:11px;">{{ $pay->reference }}</td>
                <td>
                    <a href="{{ route('admin.members.show', $pay->member) }}" style="color:var(--cyan);font-weight:600;">{{ $pay->member?->full_name }}</a>
                    <div style="color:var(--muted);font-size:9px;">{{ $pay->member?->member_code }}</div>
                </td>
                <td style="font-size:11px;">
                    <div style="font-weight:600;color:var(--text);">{{ $pay->plan?->name ?? 'Manual / Lainnya' }}</div>
                    <div style="color:var(--text);font-weight:700;margin-top:2px;">
                        Rp {{ number_format($pay->effective_package_amount, 0, ',', '.') }}
                    </div>
                    @if($pay->registration_fee > 0)
                    <div style="font-size:9px;color:var(--muted);margin-top:2px;">
                        + Daftar Rp {{ number_format($pay->registration_fee, 0, ',', '.') }}
                    </div>
                    @endif
                    @if($pay->additional_card_fee > 0)
                    <div style="font-size:9px;color:#fbbf24;font-weight:700;margin-top:2px;">
                        + Additional New Card Rp {{ number_format($pay->additional_card_fee, 0, ',', '.') }}
                    </div>
                    @endif
                </td>
                <td style="font-size:11px;">
                    @if($pay->personalTrainer)
                    <div style="color:var(--cyan);font-weight:600;">
                        {{ $pay->personalTrainer->name }}
                    </div>
                    <div style="color:var(--muted);font-size:10px;">
                        {{ \App\Models\PersonalTrainer::formatSessionLabel($pay->pt_sessions, (int) $pay->pt_bonus_sessions) }}
                    </div>
                    <div style="color:var(--cyan);font-weight:700;margin-top:2px;">
                        Rp {{ number_format((int) $pay->pt_amount, 0, ',', '.') }}
                    </div>
                    @if($pay->pt_penalty_amount > 0)
                    <div style="color:#fbbf24;font-size:9px;font-weight:700;margin-top:2px;">
                        + Denda PT Rp {{ number_format((int) $pay->pt_penalty_amount, 0, ',', '.') }}
                    </div>
                    @endif
                    @else
                    <div style="color:var(--muted);">Tidak Memakai PT</div>
                    <div style="color:var(--muted);font-size:10px;margin-top:2px;">Rp 0</div>
                    @endif
                </td>
                <td style="color:var(--cyan);font-weight:800;white-space:nowrap;">
                    {{ $pay->amount_formatted }}
                    @if($pay->pt_amount > 0)
                    <div style="font-size:9px;color:var(--muted);font-weight:500;">Membership + PT</div>
                    @endif
                </td>
                <td><span class="badge badge-{{ $pay->method }}">{{ $pay->method_label }}</span></td>
                <td>
                    <span class="badge badge-{{ $pay->status }}">{{ $pay->status_label }}</span>
                    @if($pay->status === 'pending' && $pay->member_confirmed_at)
                        <div style="color:var(--cyan);font-size:9px;margin-top:4px;font-weight:700;">Sudah dibayar member</div>
                    @endif
                </td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                        @if($pay->hasProof())
                            <button
                                type="button"
                                class="btn btn-outline btn-sm"
                                style="border-color:rgba(41,194,236,0.45);color:var(--cyan);"
                                data-proof-url="{{ route('admin.payments.proof', $pay) }}"
                                data-proof-title="Bukti {{ $pay->reference }} — {{ $pay->member?->full_name }}"
                                onclick="openAdminProofModal(this)"
                            >
                                Lihat Bukti
                            </button>
                        @endif
                        @if($pay->status !== 'cancelled')
                            <button
                                type="button"
                                class="btn btn-outline btn-sm"
                                data-upload-action="{{ route('admin.payments.proof.upload', $pay) }}"
                                data-upload-title="{{ $pay->hasProof() ? 'Ganti Foto Bukti' : 'Upload Foto Bukti' }} — {{ $pay->member?->full_name }} ({{ $pay->reference }})"
                                onclick="openAdminUploadModal(this)"
                            >
                                {{ $pay->hasProof() ? 'Ganti Foto' : 'Upload Bukti' }}
                            </button>
                        @elseif(!$pay->hasProof())
                            <span style="color:var(--muted);font-size:11px;">—</span>
                        @endif
                    </div>
                </td>
                <td style="color:var(--muted);font-size:11px;white-space:nowrap;">{{ $pay->period_start->format('d M') }} – {{ $pay->period_end->format('d M Y') }}</td>
                <td style="font-size:11px;white-space:nowrap;">
                    <div style="font-weight:700;color:var(--text);">{{ $pay->display_day_name ?? '—' }}</div>
                    <div style="color:var(--cyan);font-weight:600;margin-top:2px;">{{ $pay->display_full_date ?? '—' }}</div>
                    <div style="font-size:9px;color:var(--muted);margin-top:2px;">
                        {{ $pay->paid_at ? 'Dibayar' : 'Dicatat (Belum Lunas)' }}
                    </div>
                </td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        @if($pay->status === 'pending')
                        <form method="POST" action="{{ route('admin.payments.approve', $pay) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-cyan btn-sm">Konfirmasi Lunas</button>
                        </form>
                        <form method="POST" action="{{ route('admin.payments.cancel', $pay) }}" onsubmit="return confirm('Batalkan pembayaran ini?')">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-outline btn-sm">Batalkan</button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('admin.payments.destroy', $pay) }}" onsubmit="return confirm('Hapus pembayaran ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-red btn-sm">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="11" style="text-align:center;color:var(--muted);padding:40px;">Tidak ada data pembayaran sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $payments->links('pagination::default') }}</div>

{{-- Modal Preview Bukti Pembayaran --}}
<div id="adminProofModal" style="display:none;position:fixed;inset:0;z-index:120;background:rgba(7,10,15,0.82);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:24px;">
    <div style="background:var(--card);border:1px solid rgba(41,194,236,0.35);max-width:560px;width:100%;padding:22px;position:relative;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;">
            <strong id="adminProofModalTitle" style="font-size:13px;color:var(--text);">Bukti Pembayaran</strong>
            <button type="button" onclick="closeAdminProofModal()" class="btn btn-outline btn-sm">Tutup</button>
        </div>
        <div style="background:var(--bg-2);border:1px solid var(--line);padding:12px;text-align:center;margin-bottom:14px;">
            <img id="adminProofModalImg" src="" alt="Bukti Pembayaran" style="max-width:100%;max-height:420px;object-fit:contain;margin:0 auto;">
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;">
            <a id="adminProofModalLink" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-cyan btn-sm">Buka Ukuran Penuh</a>
        </div>
    </div>
</div>

{{-- Modal Upload Foto Bukti Pembayaran (Manual oleh Admin dari M-Banking Member) --}}
<div id="adminUploadModal" style="display:none;position:fixed;inset:0;z-index:120;background:rgba(7,10,15,0.82);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:24px;">
    <div style="background:var(--card);border:1px solid rgba(41,194,236,0.35);max-width:480px;width:100%;padding:22px;position:relative;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;">
            <strong id="adminUploadModalTitle" style="font-size:13px;color:var(--text);">Upload Foto Bukti Pembayaran</strong>
            <button type="button" onclick="closeAdminUploadModal()" class="btn btn-outline btn-sm">Tutup</button>
        </div>
        <form id="adminUploadModalForm" method="POST" action="" enctype="multipart/form-data">
            @csrf
            <div class="form-group" style="margin-bottom:14px;">
                <label for="adminProofInput">Foto Bukti M-Banking QRIS / Struk *</label>
                <input
                    type="file"
                    id="adminProofInput"
                    name="payment_proof"
                    accept="image/*"
                    capture="environment"
                    class="form-control"
                    required
                >
                <small style="color:var(--muted);font-size:10px;">Ambil foto langsung dari kamera atau pilih gambar (JPG/PNG/WEBP, maks. 5 MB).</small>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" onclick="closeAdminUploadModal()" class="btn btn-outline btn-sm">Batal</button>
                <button type="submit" class="btn btn-cyan btn-sm">Simpan Foto Bukti</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openAdminProofModal(btn) {
    const modal = document.getElementById('adminProofModal');
    const img = document.getElementById('adminProofModalImg');
    const title = document.getElementById('adminProofModalTitle');
    const link = document.getElementById('adminProofModalLink');
    const url = btn.getAttribute('data-proof-url');
    if (!modal || !img || !url) return;
    img.src = url;
    if (title) title.textContent = btn.getAttribute('data-proof-title') || 'Bukti Pembayaran';
    if (link) link.href = url;
    modal.style.display = 'flex';
}
function closeAdminProofModal() {
    const modal = document.getElementById('adminProofModal');
    const img = document.getElementById('adminProofModalImg');
    if (modal) modal.style.display = 'none';
    if (img) img.src = '';
}
function openAdminUploadModal(btn) {
    const modal = document.getElementById('adminUploadModal');
    const form = document.getElementById('adminUploadModalForm');
    const title = document.getElementById('adminUploadModalTitle');
    const action = btn.getAttribute('data-upload-action');
    if (!modal || !form || !action) return;
    form.action = action;
    if (title) title.textContent = btn.getAttribute('data-upload-title') || 'Upload Foto Bukti Pembayaran';
    modal.style.display = 'flex';
}
function closeAdminUploadModal() {
    const modal = document.getElementById('adminUploadModal');
    if (modal) modal.style.display = 'none';
}
document.getElementById('adminProofModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeAdminProofModal();
});
document.getElementById('adminUploadModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeAdminUploadModal();
});
</script>
@endpush
