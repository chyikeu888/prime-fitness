@extends('layouts.member')
@section('title', 'Google Sheets Integration')

@section('content')
<div class="page-transition">
<main class="member-page">
    <header class="member-header">
        <a href="{{ route('home') }}" class="brand">
            <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness">
            <span>PRIME <small>FITNESS STUDIO</small></span>
        </a>
        <nav>
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('google-sheets.index') }}" class="active">Google Sheets</a>
        </nav>
    </header>

    <div class="container member-main profile-main">
        <section class="profile-hero" style="margin-bottom: 20px;">
            <div class="profile-hero-left">
                <div class="profile-hero-copy">
                    <span class="dashboard-eyebrow">Google Sheets API</span>
                    <h1>DATA <span>SPREADSHEET</span></h1>
                    <p>Pengujian koneksi Laravel ke Google Sheets menggunakan Service Account.</p>
                    <div class="profile-hero-meta">
                        <span class="profile-meta-code">ID: {{ $spreadsheetId ?: 'Belum diisi' }}</span>
                        <span>Kredensial: {{ $configuredPath }}</span>
                        @if($diagnostics['client_email'])
                        <span>Service Account: {{ $diagnostics['client_email'] }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="profile-hero-actions">
                <a href="{{ route('google-sheets.index', ['range' => $range, 'format' => 'json']) }}" class="angle-btn angle-btn--outline profile-link-btn">
                    <span>Lihat Output JSON</span>
                </a>
            </div>
        </section>

        @if($error)
        <div class="flash-message profile-flash profile-flash--error" style="align-items:flex-start;flex-direction:column;gap:8px;">
            <strong>Koneksi Google Sheets belum berhasil:</strong>
            <span>{{ $error }}</span>
            @if(!$diagnostics['exists'])
            <small style="color:var(--muted);">
                Letakkan file JSON Service Account Anda di <code>{{ $diagnostics['path'] }}</code>, lalu refresh halaman ini.
            </small>
            @elseif($diagnostics['client_email'])
            <small style="color:var(--muted);">
                Pastikan Google Sheets API aktif di Google Cloud Project <code>{{ $diagnostics['project_id'] }}</code> dan spreadsheet sudah di-share ke <code>{{ $diagnostics['client_email'] }}</code>.
            </small>
            @endif
        </div>
        @endif

        <article class="profile-card">
            <div class="profile-card-head">
                <div>
                    <span class="dashboard-eyebrow">{{ $result['spreadsheet_title'] ?? 'Spreadsheet Reader' }}</span>
                    <h2>{{ $result ? 'Isi Spreadsheet (' . $result['range'] . ')' : 'Status Koneksi' }}</h2>
                </div>
                <form method="GET" action="{{ route('google-sheets.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <input
                        type="text"
                        name="range"
                        value="{{ $range }}"
                        placeholder="Sheet1!A1:Z100"
                        style="padding:10px 12px;background:var(--bg-2);border:1px solid var(--line);color:var(--text);font-size:12px;"
                    >
                    <button type="submit" class="angle-btn">
                        <span style="min-height:40px;padding:0 18px;">Muat Range</span>
                    </button>
                </form>
            </div>

            @if($result)
                @php
                    $activeSheetName = trim(explode('!', $result['range'], 2)[0], "'\" ");
                @endphp
                @if(!empty($result['sheets']))
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px;">
                    <div style="display:flex;flex-wrap:wrap;gap:8px;">
                        @foreach($result['sheets'] as $sheet)
                        @php $isActiveTab = $sheet['title'] === $activeSheetName; @endphp
                        <a
                            href="{{ route('google-sheets.index', ['range' => $sheet['title'] . '!A1:Z200']) }}"
                            style="padding:7px 14px;background:{{ $isActiveTab ? 'rgba(41,194,236,0.14)' : 'var(--bg-2)' }};border:1px solid {{ $isActiveTab ? 'var(--cyan)' : 'var(--line)' }};color:{{ $isActiveTab ? 'var(--cyan)' : 'var(--muted)' }};font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;text-decoration:none;"
                        >
                            {{ $sheet['title'] }}
                        </a>
                        @endforeach
                    </div>
                    <span style="color:var(--muted);font-size:11px;">
                        Total baris terisi: <strong style="color:var(--cyan);">{{ $result['total_rows'] }}</strong>
                    </span>
                </div>
                @endif

                @if(empty($result['raw_values']))
                <div class="profile-empty-activity">
                    <strong>Range kosong</strong>
                    <p>Tidak ada data pada range <code>{{ $result['range'] }}</code>.</p>
                </div>
                @else
                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;font-size:13px;">
                        <thead>
                            <tr>
                                @foreach($result['headers'] as $header)
                                <th style="text-align:left;padding:12px 14px;background:var(--bg-2);border:1px solid var(--line);color:var(--cyan);font-size:11px;text-transform:uppercase;letter-spacing:.08em;">
                                    {{ $header }}
                                </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($result['rows'] as $row)
                            <tr>
                                @for($i = 0; $i < count($result['headers']); $i++)
                                <td style="padding:11px 14px;border:1px solid var(--line);color:var(--text);">
                                    {{ $row[$i] ?? '' }}
                                </td>
                                @endfor
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ max(1, count($result['headers'])) }}" style="padding:16px;border:1px solid var(--line);color:var(--muted);text-align:center;">
                                    Hanya baris header yang ditemukan.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif
            @else
                <div class="profile-fields-grid">
                    <div class="profile-field-box">
                        <small>Spreadsheet ID (.env)</small>
                        <strong class="is-cyan">{{ $spreadsheetId ?: 'Belum diisi' }}</strong>
                    </div>
                    <div class="profile-field-box">
                        <small>File Kredensial</small>
                        <strong>{{ $diagnostics['exists'] ? ($diagnostics['valid'] ? 'Valid Service Account JSON' : 'Format JSON tidak valid') : 'Belum ditemukan di ' . $configuredPath }}</strong>
                    </div>
                </div>
            @endif
        </article>
    </div>
</main>
</div>
@endsection
