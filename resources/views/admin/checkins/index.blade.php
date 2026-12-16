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
        <div id="qrFileReader" style="display:none;"></div>
        <p id="qrScannerHint" style="text-align:center;color:var(--muted);font-size:11px;margin-top:8px;line-height:1.5;">Arahkan QR Code Member ke kamera.</p>
        <div style="display:flex;justify-content:center;gap:8px;margin-top:10px;flex-wrap:wrap;">
            <label for="qrPhotoInput" class="btn btn-cyan btn-sm" style="cursor:pointer;">Ambil Foto QR (Kamera HP)</label>
            <input type="file" id="qrPhotoInput" accept="image/*" capture="environment" style="display:none;">
        </div>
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
        if (isRunning || scannerBox.style.display === 'block') {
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

        if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            isRunning = false;
            hintEl.textContent = 'Live kamera tidak bisa memunculkan izin di HTTP LAN (' + window.location.origin + '). Gunakan tombol "Ambil Foto QR (Kamera HP)" di bawah atau buka halaman lewat HTTPS.';
            return;
        }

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
            const errName = (err && err.name) ? err.name : '';
            if (errName === 'NotAllowedError' || errName === 'PermissionDeniedError') {
                hintEl.textContent = 'Izin kamera ditolak oleh browser. Izinkan akses kamera di pengaturan situs browser atau gunakan "Ambil Foto QR (Kamera HP)".';
            } else {
                hintEl.textContent = 'Kamera live tidak tersedia atau diblokir. Gunakan tombol "Ambil Foto QR (Kamera HP)" di bawah, scanner USB, atau ketik kode manual.';
            }
        }
    });

    const photoInput = document.getElementById('qrPhotoInput');
    if (photoInput) {
        photoInput.addEventListener('change', async function () {
            const file = this.files && this.files[0];
            if (!file) return;
            if (typeof Html5Qrcode === 'undefined') {
                hintEl.textContent = 'Library QR gagal dimuat. Ketik kode member secara manual.';
                return;
            }
            scannerBox.style.display = 'block';
            hintEl.textContent = 'Membaca QR Code dari foto...';
            try {
                const fileScanner = new Html5Qrcode('qrFileReader');
                const decodedText = await fileScanner.scanFile(file, false);
                codeInput.value = String(decodedText || '').trim();
                hintEl.textContent = 'QR terbaca! Memproses check-in...';
                formEl.submit();
            } catch (e) {
                hintEl.textContent = 'QR tidak terbaca dari foto. Pastikan kode QR terlihat jelas & fokus, lalu coba lagi.';
            } finally {
                photoInput.value = '';
            }
        });
    }
});
</script>
@endpush
