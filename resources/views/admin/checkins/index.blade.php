@extends('admin.layout')
@section('title', 'Check-in')

@section('content')
<div class="admin-section-header">
    <h2>Check-in Member</h2>
</div>

{{-- Check-in Form --}}
<div style="background:var(--card);border:1px solid var(--line);padding:24px;margin-bottom:24px;max-width:600px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
        <div style="font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:.08em;">Scan QR / Input Kode Member</div>
        <button type="button" id="toggleQrScannerBtn" class="btn btn-outline btn-sm">Scan Kamera QR</button>
    </div>
    <form method="POST" action="{{ route('admin.checkins.store') }}" id="checkinForm" style="display:flex;flex-direction:column;gap:10px;">
        @csrf
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <input type="text" name="member_code" id="checkinCodeInput" class="form-control" placeholder="Scan QR atau ketik kode member..." value="{{ old('member_code') }}" autofocus style="flex:1;min-width:180px;">
            <button type="submit" class="btn btn-cyan">Check-in</button>
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-size:11px;color:var(--muted);cursor:pointer;">
            <input type="checkbox" name="complete_pt_session" value="1" {{ old('complete_pt_session') ? 'checked' : '' }}>
            Sekalian kurangi 1 sesi PT (jika member punya sesi PT tersisa)
        </label>
    </form>
    @error('member_code')
    <p style="color:var(--red);font-size:11px;margin-top:8px;">{{ $message }}</p>
    @enderror

    <div id="qrScannerBox" style="display:none;margin-top:16px;padding-top:16px;border-top:1px solid var(--line);">
        <div id="qrReader" style="width:100%;max-width:340px;margin:0 auto;border-radius:8px;overflow:hidden;border:1px solid rgba(41,194,236,0.35);"></div>
        <p id="qrScannerHint" style="text-align:center;color:var(--muted);font-size:11px;margin-top:8px;">Arahkan QR Code Member ke kamera.</p>
    </div>
</div>

{{-- Filter --}}
<form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="Cari nama / kode member..." value="{{ request('search') }}">
    <select name="status">
        <option value="">Semua Akses</option>
        <option value="allowed" {{ request('status') === 'allowed' ? 'selected' : '' }}>Diizinkan</option>
        <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Ditolak</option>
    </select>
    <button type="submit" class="btn btn-cyan">Filter</button>
</form>

<div class="admin-table-wrap">
    <table>
        <thead>
            <tr><th>Member</th><th>Waktu</th><th>Akses</th><th>Catatan</th></tr>
        </thead>
        <tbody>
            @forelse($checkIns as $ci)
            <tr>
                <td>
                    <a href="{{ route('admin.members.show', $ci->member) }}" style="color:var(--cyan);font-weight:600;">{{ $ci->member?->full_name }}</a>
                    <div style="color:var(--muted);font-size:9px;">{{ $ci->member?->member_code }}</div>
                </td>
                <td style="color:var(--muted);font-size:11px;">{{ $ci->checked_in_at->format('d M Y, H:i') }}</td>
                <td><span class="badge badge-{{ $ci->access_status }}">{{ $ci->access_status_label }}</span></td>
                <td style="color:var(--muted);font-size:11px;">{{ $ci->notes ?? '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:40px;">Belum ada riwayat check-in.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $checkIns->links('pagination::default') }}</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('toggleQrScannerBtn');
    const scannerBox = document.getElementById('qrScannerBox');
    const hintEl = document.getElementById('qrScannerHint');
    const codeInput = document.getElementById('checkinCodeInput');
    const formEl = document.getElementById('checkinForm');
    if (!toggleBtn || !scannerBox || !codeInput || !formEl) return;

    let qrScanner = null;
    let isRunning = false;

    async function stopScanner() {
        if (qrScanner && isRunning) {
            try {
                await qrScanner.stop();
                await qrScanner.clear();
            } catch (e) {}
        }
        isRunning = false;
        scannerBox.style.display = 'none';
        toggleBtn.textContent = 'Scan Kamera QR';
    }

    toggleBtn.addEventListener('click', async function () {
        if (isRunning) {
            await stopScanner();
            return;
        }

        if (typeof Html5Qrcode === 'undefined') {
            scannerBox.style.display = 'block';
            hintEl.textContent = 'Library kamera QR gagal dimuat. Gunakan scanner USB atau ketik kode secara manual.';
            return;
        }

        scannerBox.style.display = 'block';
        toggleBtn.textContent = 'Tutup Kamera';
        hintEl.textContent = 'Membuka kamera... arahkan QR Code Member ke kotak.';

        qrScanner = new Html5Qrcode('qrReader');
        try {
            await qrScanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                async function (decodedText) {
                    codeInput.value = decodedText.trim();
                    await stopScanner();
                    formEl.submit();
                }
            );
            isRunning = true;
            hintEl.textContent = 'Arahkan QR Code Member ke kamera.';
        } catch (err) {
            isRunning = false;
            hintEl.textContent = 'Kamera tidak tersedia atau izin ditolak. Gunakan scanner USB atau ketik kode manual.';
        }
    });
});
</script>
@endpush
