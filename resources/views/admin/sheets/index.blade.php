@extends('admin.layout')
@section('title', 'Google Sheets Sync')

@section('content')
<div class="admin-section-header">
    <div>
        <h2>Sinkronisasi Dua Arah Google Sheets</h2>
        <div style="color:var(--muted);font-size:11px;margin-top:4px;">
            Sheet aktif: <strong style="color:var(--text);">{{ $config['sheet_name'] }}</strong> (GID {{ $config['gid'] }}) —
            <a href="{{ $config['spreadsheet_url'] }}" target="_blank" rel="noopener" style="color:var(--cyan);text-decoration:underline;">Buka Spreadsheet ↗</a>
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <form method="POST" action="{{ route('admin.sheets.test') }}">
            @csrf
            <button type="submit" class="btn btn-outline">Tes Koneksi</button>
        </form>
        <form method="POST" action="{{ route('admin.sheets.pull') }}">
            @csrf
            <button type="submit" class="btn btn-outline">↓ Tarik dari Sheet</button>
        </form>
        <form method="POST" action="{{ route('admin.sheets.push') }}">
            @csrf
            <button type="submit" class="btn btn-outline">↑ Kirim ke Sheet</button>
        </form>
        <form method="POST" action="{{ route('admin.sheets.sync') }}">
            @csrf
            <button type="submit" class="btn btn-cyan">⇄ Sync 2 Arah Sekarang</button>
        </form>
    </div>
</div>

{{-- Stats --}}
<div class="admin-stat-grid">
    <div class="admin-stat">
        <div class="admin-stat-label">Total Member DB</div>
        <div class="admin-stat-value">{{ $stats['total_members'] }}</div>
        <div class="admin-stat-sub">terdaftar di sistem</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Sudah Tersinkron</div>
        <div class="admin-stat-value cyan">{{ $stats['synced_members'] }}</div>
        <div class="admin-stat-sub">terhubung ke baris Sheet</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Belum Terkirim</div>
        <div class="admin-stat-value" style="color:#ffa000;">{{ $stats['pending_push'] }}</div>
        <div class="admin-stat-sub">menunggu kirim ke Sheet</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Status Tulis (System → Sheet)</div>
        <div class="admin-stat-value {{ $config['can_write'] ? 'cyan' : 'red' }}" style="font-size:24px;padding-top:6px;">
            {{ $config['can_write'] ? 'SIAP' : 'BELUM AKTIF' }}
        </div>
        <div class="admin-stat-sub">Driver: {{ strtoupper($config['driver']) }}</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.1fr 0.9fr;gap:20px;margin-bottom:24px;">
    {{-- Settings Form --}}
    <div style="background:var(--card);border:1px solid var(--line);padding:24px;">
        <h3 style="font-family:var(--font-barlow);font-style:italic;font-size:20px;margin-bottom:16px;">Konfigurasi Koneksi</h3>
        <form method="POST" action="{{ route('admin.sheets.settings') }}" class="admin-form">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div class="form-group" style="grid-column:span 2;">
                    <label>Spreadsheet ID / URL</label>
                    <input type="text" name="spreadsheet_id" class="form-control" value="{{ old('spreadsheet_id', $config['spreadsheet_id']) }}" required>
                </div>
                <div class="form-group">
                    <label>Sheet GID</label>
                    <input type="text" name="gid" class="form-control" value="{{ old('gid', $config['gid']) }}" required>
                </div>
                <div class="form-group">
                    <label>Nama Tab Sheet</label>
                    <input type="text" name="sheet_name" class="form-control" value="{{ old('sheet_name', $config['sheet_name']) }}" required>
                </div>
                <div class="form-group">
                    <label>Baris Header</label>
                    <input type="number" name="header_row" min="1" max="50" class="form-control" value="{{ old('header_row', $config['header_row']) }}" required>
                </div>
                <div class="form-group">
                    <label>Mode Tulis (System → Sheet)</label>
                    <select name="driver" class="form-control">
                        <option value="apps_script" {{ $config['driver'] === 'apps_script' ? 'selected' : '' }}>Google Apps Script (Web App)</option>
                        <option value="service_account" {{ $config['driver'] === 'service_account' ? 'selected' : '' }}>Service Account JSON (API v4)</option>
                        <option value="csv_only" {{ $config['driver'] === 'csv_only' ? 'selected' : '' }}>CSV Read-Only (Tarik Saja)</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Apps Script Web App URL</label>
                    <input type="url" name="webhook_url" class="form-control" placeholder="https://script.google.com/macros/s/.../exec" value="{{ old('webhook_url', $config['webhook_url']) }}">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Webhook Secret (Untuk 2 Arah Aman)</label>
                    <input type="text" name="webhook_secret" class="form-control" value="{{ old('webhook_secret', $config['webhook_secret']) }}">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Path Credentials Service Account JSON (Opsional)</label>
                    <input type="text" name="credentials_path" class="form-control" value="{{ old('credentials_path', $config['credentials_path']) }}">
                </div>
            </div>

            <div style="display:flex;gap:20px;align-items:center;font-size:12px;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="auto_push" value="1" {{ $config['auto_push'] ? 'checked' : '' }}>
                    Auto-Push saat member dibuat / diubah / dihapus
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="auto_pull" value="1" {{ $config['auto_pull'] ? 'checked' : '' }}>
                    Jadwalkan Auto-Sync berkala (15 menit)
                </label>
            </div>

            <div>
                <button type="submit" class="btn btn-cyan">Simpan Konfigurasi</button>
            </div>
        </form>
    </div>

    {{-- Two-way Setup Guide --}}
    <div style="background:var(--card);border:1px solid var(--line);padding:24px;display:flex;flex-direction:column;gap:14px;">
        <h3 style="font-family:var(--font-barlow);font-style:italic;font-size:20px;">Panduan Aktifkan Sync 2 Arah</h3>
        <div style="font-size:12px;color:var(--muted);line-height:1.6;">
            <p style="margin-bottom:8px;"><strong style="color:var(--text);">1. Sheet → Sistem (Sudah Siap!):</strong><br>
            Klik <strong>Tarik dari Sheet</strong> kapan saja, atau jalankan <code>php artisan sheets:sync</code>. Untuk real-time saat edit di Google Sheets, pasang trigger <code>onEditWebhook</code> yang mengirim ke endpoint:</p>
            <div style="background:var(--bg-2);border:1px solid var(--line);padding:8px 12px;font-family:monospace;font-size:11px;color:var(--cyan);margin-bottom:10px;word-break:break-all;">
                POST {{ $config['laravel_webhook'] }}
            </div>
            <p style="margin-bottom:8px;"><strong style="color:var(--text);">2. Sistem → Sheet (Apps Script — Tanpa Google Cloud Billing):</strong><br>
            Buka Spreadsheet → <em>Extensions</em> → <em>Apps Script</em> → tempel kode di bawah → isi <code>SECRET</code> dan <code>LARAVEL_WEBHOOK_URL</code> → klik <em>Deploy → Web App (Anyone)</em> → tempel URL-nya ke kolom <strong>Apps Script Web App URL</strong> di sebelah kiri.</p>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:10px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);">Kode docs/google-apps-script.gs</span>
            <button type="button" class="btn btn-outline btn-sm" onclick="copyAppsScript()">Salin Kode</button>
        </div>
        <textarea id="appsScriptBox" readonly class="form-control" style="font-family:monospace;font-size:10px;min-height:210px;line-height:1.45;">{{ $appsScriptCode }}</textarea>
    </div>
</div>

{{-- Sync Logs --}}
<div class="admin-section-header">
    <h2>Riwayat Sinkronisasi</h2>
</div>
<div class="admin-table-wrap">
    <table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Arah</th>
                <th>Aksi</th>
                <th>Status</th>
                <th>Statistik</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
            <tr>
                <td style="color:var(--muted);font-size:11px;">{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                <td style="font-size:11px;">{{ $log->direction }}</td>
                <td style="font-family:monospace;font-size:11px;">{{ $log->action }}</td>
                <td>
                    <span class="badge {{ $log->status === 'success' ? 'badge-active' : 'badge-expired' }}">
                        {{ strtoupper($log->status) }}
                    </span>
                </td>
                <td style="font-size:11px;color:var(--muted);">
                    Diproses: {{ $log->processed_count }} · Baru: {{ $log->created_count }} · Update: {{ $log->updated_count }} · Hapus: {{ $log->deleted_count }}
                </td>
                <td style="font-size:11px;">{{ $log->message }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="text-align:center;color:var(--muted);padding:32px;">Belum ada riwayat sinkronisasi. Klik "Tarik dari Sheet" atau "Tes Koneksi" untuk memulai.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
function copyAppsScript() {
    const box = document.getElementById('appsScriptBox');
    box.select();
    navigator.clipboard.writeText(box.value).then(() => {
        alert('Kode Google Apps Script berhasil disalin!');
    });
}
</script>
@endpush
@endsection
