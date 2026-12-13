@extends('admin.layout')
@section('title', 'Pembayaran')

@section('content')
<div class="admin-section-header">
    <h2>Riwayat Pembayaran</h2>
    <a href="{{ route('admin.payments.create') }}" class="btn btn-cyan">+ Catat Pembayaran</a>
</div>

<form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="Cari nama member atau referensi..." value="{{ request('search') }}">
    <select name="status">
        <option value="">Semua Status</option>
        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Lunas</option>
        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
    </select>
    <button type="submit" class="btn btn-cyan">Cari</button>
</form>

<div class="admin-table-wrap">
    <table>
        <thead>
            <tr><th>Referensi</th><th>Member</th><th>Paket</th><th>Nominal</th><th>Metode</th><th>Status</th><th>Bukti</th><th>Periode</th><th>Tanggal Bayar</th><th></th></tr>
        </thead>
        <tbody>
            @forelse($payments as $pay)
            <tr>
                <td style="font-family:monospace;font-size:11px;">{{ $pay->reference }}</td>
                <td>
                    <a href="{{ route('admin.members.show', $pay->member) }}" style="color:var(--cyan);font-weight:600;">{{ $pay->member?->full_name }}</a>
                    <div style="color:var(--muted);font-size:9px;">{{ $pay->member?->member_code }}</div>
                </td>
                <td style="font-size:11px;color:var(--muted);">
                    <div>{{ $pay->plan?->name ?? '—' }}</div>
                    @if($pay->personalTrainer)
                    <div style="color:var(--cyan);font-size:10px;margin-top:2px;">
                        PT: {{ $pay->personalTrainer->name }} ({{ \App\Models\PersonalTrainer::formatSessionLabel($pay->pt_sessions, (int) $pay->pt_bonus_sessions) }})
                    </div>
                    @endif
                </td>
                <td style="color:var(--cyan);font-weight:700;">
                    {{ $pay->amount_formatted }}
                    @if($pay->registration_fee > 0 || $pay->pt_amount > 0)
                    <div style="font-size:9px;color:var(--muted);font-weight:500;">
                        Paket Rp {{ number_format($pay->effective_package_amount, 0, ',', '.') }}
                        @if($pay->pt_amount > 0) + PT Rp {{ number_format($pay->pt_amount, 0, ',', '.') }} @endif
                        @if($pay->registration_fee > 0) + Daftar Rp {{ number_format($pay->registration_fee, 0, ',', '.') }} @endif
                    </div>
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
                <td style="color:var(--muted);font-size:11px;">{{ $pay->period_start->format('d M') }} – {{ $pay->period_end->format('d M Y') }}</td>
                <td style="color:var(--muted);font-size:11px;">{{ $pay->paid_at?->format('d M Y') ?? '—' }}</td>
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
            <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:40px;">Belum ada pembayaran.</td></tr>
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
