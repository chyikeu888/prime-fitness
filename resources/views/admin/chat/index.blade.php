@extends('admin.layout')
@section('title', 'Chat')

@push('styles')
<style>
    .ch { color: var(--text); font-size: 14px; }
    .ch [hidden] { display: none !important; }
    .ch button { font-family: inherit; cursor: pointer; }
    .ch button:focus-visible, .ch input:focus-visible, .ch textarea:focus-visible, .ch a:focus-visible { outline: 2px solid var(--cyan); outline-offset: 2px; }
    .ch textarea, .ch input { font-family: inherit; }
    .ch-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; }
    .ch-title { margin: 0; font: italic 900 34px/1.05 var(--font-barlow); }
    .ch-sub { margin-top: 4px; color: var(--cyan); font-size: 13px; font-weight: 600; }
    .ch-headline { margin: 8px 0 0; color: var(--muted); font-size: 14px; }
    .ch-live { display: flex; align-items: center; gap: 8px; color: var(--muted); font-size: 13px; padding-bottom: 4px; }
    .ch-live i { width: 9px; height: 9px; border-radius: 50%; background: #4cd37a; box-shadow: 0 0 0 4px rgba(76,211,122,.15); }
    .ch-live.off i { background: var(--red); box-shadow: 0 0 0 4px rgba(226,59,59,.15); }
    .ch-tabs { display: flex; flex-wrap: wrap; gap: 28px; margin-top: 14px; border-bottom: 1px solid var(--line); margin-bottom: 24px; }
    .ch-tab { background: none; border: 0; border-bottom: 2px solid transparent; color: var(--muted); font-size: 14px; font-weight: 700; padding: 14px 2px; min-height: 48px; display: flex; align-items: center; gap: 8px; }
    .ch-tab:hover { color: var(--text); }
    .ch-tab.on { color: var(--text); border-bottom-color: var(--cyan); }
    .ch-count { background: var(--red); color: #fff; font-size: 11px; font-weight: 800; padding: 1px 7px; }
    .ch-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .ch-chip { background: var(--card); border: 1px solid rgba(159,178,189,.2); color: var(--muted); font-size: 12px; font-weight: 600; padding: 0 14px; min-height: 36px; }
    .ch-chip:hover { color: var(--text); }
    .ch-chip.on { background: rgba(41,194,236,.12); border-color: var(--cyan); color: var(--cyan); }
    .ch-box { background: var(--card); border: 1px solid var(--line); }
    .ch-inbox { display: flex; flex-wrap: wrap; gap: 20px; align-items: stretch; }
    .ch-list { flex: 1 1 300px; max-width: 100%; align-self: flex-start; }
    .ch-tk { display: flex; gap: 12px; width: 100%; text-align: left; background: none; border: 0; border-bottom: 1px solid rgba(159,178,189,.1); border-left: 3px solid transparent; padding: 14px 16px; color: var(--text); }
    .ch-tk:hover { background: rgba(255,255,255,.025); }
    .ch-tk.on { background: rgba(41,194,236,.07); border-left-color: var(--cyan); }
    .ch-tk.done { opacity: .55; }
    .ch-av { flex: none; width: 40px; height: 40px; border-radius: 50%; background: #232c39; color: var(--cyan); font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; }
    .ch-tk-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 5px; }
    .ch-tk-top { display: flex; justify-content: space-between; gap: 8px; }
    .ch-tk-text { color: var(--muted); font-size: 13px; line-height: 1.4; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .ch-wait { font-size: 12px; font-weight: 700; white-space: nowrap; }
    .ch-wait.high { color: #ff7a7a; } .ch-wait.mid { color: #ffb84d; } .ch-wait.low { color: var(--muted); }
    .ch-tag { display: inline-flex; align-items: center; align-self: center; padding: 4px 10px; font-size: 10px; font-weight: 800; line-height: 1.2; letter-spacing: .06em; text-transform: uppercase; white-space: nowrap; border-radius: 4px; }
    .ch-tag.red { background: rgba(226,59,59,.14); color: #ff7a7a; }
    .ch-tag.amber { background: rgba(255,160,0,.13); color: #ffb84d; }
    .ch-tag.cyan { background: rgba(41,194,236,.13); color: var(--cyan); }
    .ch-tag.green { background: rgba(126,200,126,.13); color: #8fd68f; }
    .ch-tag.mute { background: rgba(159,178,189,.12); color: #b8c7d0; }
    .ch-conv { flex: 999 1 460px; min-width: 0; display: flex; flex-direction: column; }
    .ch-conv-head { padding: 16px 20px; border-bottom: 1px solid rgba(159,178,189,.14); display: flex; flex-wrap: wrap; gap: 12px 24px; align-items: center; justify-content: space-between; }
    .ch-name { font: italic 900 24px/1.05 var(--font-barlow); }
    .ch-detail { color: var(--muted); font-size: 13px; margin-top: 4px; }
    .ch-thread { display: flex; flex-direction: column; gap: 10px; padding: 20px; flex: 1; background: #161c26; min-height: 300px; max-height: 440px; overflow-y: auto; }
    .ch-day { align-self: center; background: #232c39; color: #b8c7d0; font-size: 11px; font-weight: 700; padding: 4px 12px; margin: 6px 0; }
    .ch-note { align-self: center; color: #7a8f9c; font-size: 12px; }
    .ch-msg { display: flex; flex-direction: column; gap: 3px; }
    .ch-bm { max-width: 78%; padding: 10px 14px; font-size: 14px; line-height: 1.45; white-space: pre-line; overflow-wrap: anywhere; }
    .ch-bm.member { align-self: flex-start; background: #232c39; color: var(--text); }
    .ch-bm.prima { align-self: flex-start; background: var(--bg-2); border: 1px solid rgba(159,178,189,.18); color: #d5e0e5; }
    .ch-bm.admin { align-self: flex-end; background: var(--cyan); color: var(--cyan-dark); font-weight: 500; }
    .ch-meta { color: #7a8f9c; font-size: 11px; align-self: flex-start; }
    .ch-meta.admin { align-self: flex-end; }
    .ch-compose { padding: 16px 20px; border-top: 1px solid rgba(159,178,189,.14); display: flex; flex-direction: column; gap: 12px; }
    .ch-small { color: var(--muted); font-size: 12px; }
    .ch-small b { font-weight: 700; }
    .ch-qr { background: var(--bg-2); border: 1px solid rgba(159,178,189,.2); color: #d5e0e5; font-size: 12px; padding: 8px 12px; min-height: 36px; text-align: left; max-width: 100%; }
    .ch-qr:hover { border-color: var(--cyan); color: var(--text); }
    .ch-qr .ch-tag { margin-right: 8px; }
    .ch-row { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
    .ch-input { background: var(--bg-2); border: 1px solid rgba(159,178,189,.28); color: var(--text); font-size: 16px; padding: 12px 14px; }
    .ch-input:focus { border-color: var(--cyan); outline: none; }
    textarea.ch-input { resize: vertical; min-height: 52px; line-height: 1.45; }
    .ch-btn { border: 0; font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; padding: 0 18px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; }
    .ch-btn.cyan { background: var(--cyan); color: var(--cyan-dark); }
    .ch-btn.cyan:hover { background: #4fd0f2; }
    .ch-btn.line { background: transparent; border: 1px solid rgba(159,178,189,.28); color: #d5e0e5; }
    .ch-btn.line:hover { border-color: var(--cyan); color: var(--cyan); }
    .ch-btn.ok { background: rgba(126,200,126,.14); color: #8fd68f; cursor: default; }
    .ch-btn[disabled] { opacity: .55; cursor: wait; }
    .ch-link { background: none; border: 0; padding: 0; color: var(--cyan); font-size: 12px; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
    .ch-namebtn { background: none; border: 0; padding: 0; color: var(--text); font-weight: 700; font-size: 13px; text-align: left; text-decoration: underline; text-decoration-color: rgba(41,194,236,.5); text-underline-offset: 3px; min-height: 28px; }
    .ch-namebtn:hover { color: var(--cyan); }
    .ch-msgbtn { background: none; border: 0; padding: 0; color: #d5e0e5; font-size: 13px; text-align: left; line-height: 1.45; min-height: 28px; }
    .ch-msgbtn:hover { color: var(--cyan); text-decoration: underline; text-underline-offset: 3px; }
    .ch-empty { padding: 40px 20px; text-align: center; color: var(--muted); }
    .ch-intro { margin: 0 0 20px; color: var(--muted); font-size: 14px; max-width: 760px; line-height: 1.5; }
    .ch-cols { display: flex; flex-wrap: wrap; gap: 20px; }
    .ch-sec { flex: 1 1 420px; min-width: 0; }
    .ch-sec-head { padding: 18px 22px; border-bottom: 1px solid rgba(159,178,189,.14); }
    .ch-h2 { margin: 0; font: italic 900 24px var(--font-barlow); }
    .ch-opp { padding: 16px 22px; border-bottom: 1px solid rgba(159,178,189,.08); display: flex; flex-direction: column; gap: 10px; }
    .ch-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 28px; }
    .ch-kpi { padding: 20px 22px; }
    .ch-kpi-val { font: italic 900 40px/1.1 var(--font-barlow); margin: 8px 0 6px; }
    .ch-kpi-val.cyan { color: var(--cyan); } .ch-kpi-val.text { color: var(--text); } .ch-kpi-val.green { color: #8fd68f; } .ch-kpi-val.amber { color: #ffb84d; }
    .ch-panel { padding: 20px 22px; }
    .ch-bars { display: flex; gap: 4px; height: 170px; align-items: stretch; border-bottom: 1px solid rgba(159,178,189,.25); padding-bottom: 2px; }
    .ch-hb { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: 4px; min-width: 0; }
    .ch-hb i { display: block; width: 100%; background: #2b5f73; }
    .ch-hb i.peak { background: var(--cyan); }
    .ch-hb .top { height: 14px; line-height: 14px; color: var(--cyan); font-size: 11px; font-weight: 800; }
    .ch-hb .lbl { height: 14px; line-height: 14px; color: var(--muted); font-size: 10px; white-space: nowrap; }
    .ch-table-wrap { overflow-x: auto; }
    .ch-t { width: 100%; min-width: 760px; border-collapse: separate; border-spacing: 0; font-size: 13px; }
    .ch-t th { background: var(--bg-2); color: var(--muted); font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; text-align: left; padding: 12px 16px; border-bottom: 1px solid var(--line); }
    .ch-t td { padding: 13px 16px; border-bottom: 1px solid rgba(159,178,189,.08); vertical-align: top; color: #d5e0e5; }
    .ch-t tbody tr:last-child td { border-bottom: 0; }
    .ch-overlay { position: fixed; inset: 0; background: rgba(5,8,12,.65); display: flex; z-index: 60; }
    .ch-overlay[hidden] { display: none; }
    .ch-overlay.center { align-items: center; justify-content: center; padding: 16px; }
    .ch-overlay.right { justify-content: flex-end; }
    .ch-dialog { width: 100%; max-width: 440px; background: var(--card); border: 1px solid rgba(159,178,189,.25); padding: 24px; box-shadow: 0 20px 50px rgba(0,0,0,.55); }
    .ch-dialog h2 { margin: 0; font: italic 900 26px/1.1 var(--font-barlow); }
    .ch-dialog p { margin: 10px 0 22px; color: var(--muted); font-size: 14px; line-height: 1.5; }
    .ch-drawer { width: 100%; height: 100%; box-sizing: border-box; background: var(--card); border-left: 1px solid rgba(159,178,189,.25); display: flex; flex-direction: column; }
    .ch-close { width: 44px; height: 44px; flex: none; background: none; border: 1px solid rgba(159,178,189,.25); color: var(--text); display: flex; align-items: center; justify-content: center; }
    .ch-pf-row { display: flex; justify-content: space-between; gap: 16px; padding-bottom: 12px; border-bottom: 1px solid rgba(159,178,189,.1); font-size: 14px; }
    .ch-pf-row span { color: var(--muted); }
    .ch-pf-row b { text-align: right; }
    .ch-toast { position: fixed; left: 50%; bottom: 28px; transform: translateX(-50%); background: var(--text); color: var(--bg); font-size: 14px; font-weight: 600; padding: 12px 20px; box-shadow: 0 10px 30px rgba(0,0,0,.5); display: flex; gap: 10px; align-items: center; max-width: 90vw; z-index: 80; }
    .ch-toast[hidden] { display: none; }
    .ch-toast.err svg { display: none; }
    .ch-tpl { padding: 12px 0; border-top: 1px solid rgba(159,178,189,.1); display: flex; gap: 12px; align-items: flex-start; }
    .ch-sr { position: absolute; left: -9999px; }

    @media (max-width: 768px) {
        .ch-head {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        .ch-title { font-size: 28px; }
        .ch-headline { font-size: 13px; line-height: 1.5; }
        .ch-live {
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(76, 211, 122, 0.08);
            border: 1px solid rgba(76, 211, 122, 0.24);
            font-size: 12px;
        }
        .ch-live.off {
            background: rgba(226, 59, 59, 0.08);
            border-color: rgba(226, 59, 59, 0.24);
        }
        .ch-tabs {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
            padding: 6px;
            margin: 14px 0 16px;
            border-radius: 10px;
            background: var(--bg-2);
            border: 1px solid var(--line);
        }
        .ch-tab {
            width: 100%;
            justify-content: center;
            text-align: center;
            white-space: nowrap;
            min-height: 40px;
            padding: 8px 10px;
            border-radius: 7px;
            border-bottom: 0;
            font-size: 12.5px;
        }
        .ch-tab.on {
            color: var(--cyan);
            background: rgba(41, 194, 236, 0.14);
            box-shadow: inset 0 0 0 1px rgba(41, 194, 236, 0.34);
        }
        .ch-chips { gap: 8px; margin-bottom: 14px; }
        .ch-chip {
            border-radius: 8px;
            min-height: 36px;
            padding: 0 12px;
            font-size: 12px;
        }
        .ch-box { border-radius: 10px; overflow: hidden; }
        .ch-inbox {
            flex-direction: column;
            gap: 14px;
        }
        .ch-list, .ch-conv {
            flex: none;
            width: 100%;
        }
        .ch-conv-head { padding: 14px 16px; gap: 10px; }
        .ch-name { font-size: 22px; }
        .ch-thread {
            padding: 14px;
            min-height: 220px;
            max-height: 52vh;
        }
        .ch-thread:empty {
            min-height: 0;
            padding: 0;
            display: none;
        }
        .ch-bm { max-width: 88%; border-radius: 10px; }
        .ch-compose { padding: 14px 16px; gap: 12px; }
        .ch-row { gap: 10px; }
        .ch-row .ch-btn { width: 100%; border-radius: 8px; }
        .ch-btn { border-radius: 8px; min-height: 44px; }
        .ch-intro { font-size: 13px; margin-bottom: 16px; }
        .ch-cols { gap: 16px; }
        .ch-sec { flex: 1 1 100%; }
        .ch-sec-head { padding: 16px; }
        .ch-opp { padding: 16px; gap: 12px; }
        .ch-opp textarea.ch-input {
            min-height: 118px;
            border-radius: 8px;
            line-height: 1.5;
        }
        .ch-opp-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .ch-opp-actions .ch-btn { flex: 1 1 130px; }
        .ch-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }
        .ch-kpi { padding: 14px 16px; }
        .ch-kpi-val { font-size: 30px; }
        .ch-panel { padding: 16px; }
        .ch-overlay.center { padding: 14px; }
        .ch-dialog { padding: 20px 16px; border-radius: 10px; }
        .ch-drawer { max-width: 100% !important; }
        .ch-drawer .ch-row { padding-bottom: max(14px, env(safe-area-inset-bottom)) !important; }
        #chCari { max-width: 100% !important; width: 100%; border-radius: 8px; }
        .ch-table-wrap {
            overflow-x: visible;
            background: transparent;
            border: 0;
        }
        .ch-t {
            min-width: 0 !important;
            width: 100%;
            display: block;
        }
        .ch-t thead {
            display: none;
        }
        .ch-t tbody {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .ch-t tr {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 10px 12px;
            padding: 14px 16px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 10px;
            align-items: center;
        }
        .ch-t td {
            display: block;
            padding: 0;
            border: 0;
            min-width: 0;
        }
        .ch-t td:nth-child(1) {
            grid-column: 2;
            grid-row: 1;
            font-size: 11px;
            text-align: right;
        }
        .ch-t td:nth-child(2) {
            grid-column: 1;
            grid-row: 1;
        }
        .ch-t td:nth-child(3) {
            grid-column: 1 / -1;
            grid-row: 2;
            padding: 10px 12px;
            background: var(--bg-2);
            border: 1px solid rgba(159, 178, 189, 0.14);
            border-radius: 8px;
        }
        .ch-t td:nth-child(3) .ch-msgbtn {
            display: block;
            width: 100%;
            white-space: normal;
            overflow-wrap: break-word;
            line-height: 1.5;
            min-height: 0;
        }
        .ch-t td:nth-child(4) {
            grid-column: 1;
            grid-row: 3;
            justify-self: start;
        }
        .ch-t td:nth-child(5) {
            grid-column: 2;
            grid-row: 3;
            justify-self: end;
        }
    }
</style>
@endpush

@section('content')
<div class="ch" id="chatApp">
    <div class="ch-head">
        <div>
            <h2 class="ch-title">Chat</h2>
            <div class="ch-sub">Dari member dan calon member, dibantu Prima</div>
            <p class="ch-headline" id="chHeadline">{{ $headline }}</p>
        </div>
        <div class="ch-live {{ $aktif ? '' : 'off' }}" id="chLive"><i></i><span>{{ $aktif ? 'Prima sedang aktif membalas chat' : 'Prima sedang tidak bisa dihubungi' }}</span></div>
    </div>

    <div class="ch-tabs" role="tablist">
        <button class="ch-tab on" role="tab" data-tab="inbox">Perlu dibalas <span class="ch-count" id="chTabInbox" @if(!$menunggu) hidden @endif>{{ $menunggu }}</span></button>
        <button class="ch-tab" role="tab" data-tab="peluang">Peluang <span class="ch-count" id="chTabPeluang" hidden></span></button>
        <button class="ch-tab" role="tab" data-tab="ringkasan">Ringkasan</button>
        <button class="ch-tab" role="tab" data-tab="riwayat">Riwayat chat</button>
    </div>

    {{-- Perlu dibalas --}}
    <div data-panel="inbox">
        <div class="ch-chips" id="chFilters"></div>
        <div class="ch-inbox">
            <div class="ch-box ch-list" id="chList"><div class="ch-empty">Memuat chat…</div></div>
            <section class="ch-box ch-conv">
                <div class="ch-conv-head">
                    <div>
                        <div class="ch-name" id="chCurName">Pilih chat</div>
                        <div class="ch-detail" id="chCurDetail">Klik salah satu chat di sebelah kiri untuk membacanya.</div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap" id="chCurActions"></div>
                </div>
                <div class="ch-thread" id="chThread"></div>
                <div class="ch-compose" id="chCompose" hidden>
                    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
                        <div class="ch-small"><b>Balasan cepat.</b> Klik untuk memakai, lalu ubah kalau perlu.</div>
                        <button type="button" class="ch-link" data-act="tpl-open">Atur template</button>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px" id="chQuick"></div>
                    <label for="chDraft" class="ch-sr">Tulis balasan</label>
                    <div class="ch-row">
                        <textarea id="chDraft" class="ch-input" rows="2" placeholder="Tulis balasan…" style="flex:1 1 260px"></textarea>
                        <button type="button" class="ch-btn cyan" data-act="send">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Kirim balasan
                        </button>
                    </div>
                    <div class="ch-small">Balasanmu langsung masuk ke chat member di web. Kalau urusannya sudah beres, tekan Tandai selesai supaya Prima kembali melayani orang ini.</div>
                </div>
            </section>
        </div>
    </div>

    {{-- Peluang --}}
    <div data-panel="peluang" hidden>
        <p class="ch-intro">Orang yang dari isi chatnya terlihat tertarik daftar atau perpanjang. Prima sudah menyiapkan pesannya. Baca chat aslinya, ubah kalimatnya kalau perlu, lalu kirim.</p>
        <div class="ch-cols" id="chPeluang"><div class="ch-empty">Memuat…</div></div>
    </div>

    {{-- Ringkasan --}}
    <div data-panel="ringkasan" hidden>
        <div class="ch-chips" id="chPeriods"></div>
        <div id="chRingkasan"><div class="ch-empty">Memuat…</div></div>
    </div>

    {{-- Riwayat chat --}}
    <div data-panel="riwayat" hidden>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;align-items:center">
            <label for="chCari" class="ch-sr">Cari chat</label>
            <input id="chCari" type="search" class="ch-input" placeholder="Cari nama atau isi chat…" style="flex:1 1 260px;max-width:420px;min-height:44px;padding:0 14px">
            <div class="ch-chips" id="chBy" style="margin:0"></div>
        </div>
        <div class="ch-small" id="chRiwayatNote" style="margin-bottom:10px">Chat 7 hari terakhir. Klik isi chat untuk membuka percakapannya.</div>
        <div class="ch-box ch-table-wrap">
            <table class="ch-t">
                <thead><tr><th scope="col" style="width:13%">Waktu</th><th scope="col" style="width:17%">Nama</th><th scope="col" style="width:40%">Chat (klik untuk membuka)</th><th scope="col" style="width:15%">Topik</th><th scope="col" style="width:15%">Dijawab oleh</th></tr></thead>
                <tbody id="chRiwayat"></tbody>
            </table>
            <div class="ch-empty" id="chRiwayatEmpty" hidden>Tidak ada chat yang cocok.</div>
        </div>
    </div>

    {{-- Konfirmasi Tandai selesai --}}
    <div class="ch-overlay center" id="chConfirm" hidden>
        <div class="ch-dialog" role="dialog" aria-modal="true" aria-labelledby="chConfirmTitle">
            <h2 id="chConfirmTitle">Tandai chat ini selesai?</h2>
            <p id="chConfirmText"></p>
            <div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap">
                <button type="button" class="ch-btn line" data-act="confirm-close">Batal</button>
                <button type="button" class="ch-btn cyan" data-act="done">Ya, tandai selesai</button>
            </div>
        </div>
    </div>

    {{-- Laci percakapan (dari Riwayat chat) --}}
    <div class="ch-overlay right" id="chDrawer" hidden>
        <aside class="ch-drawer" style="max-width:560px" role="dialog" aria-modal="true" aria-labelledby="chCvName">
            <div style="padding:18px 20px;border-bottom:1px solid rgba(159,178,189,.14);display:flex;justify-content:space-between;align-items:flex-start;gap:10px">
                <div>
                    <h2 id="chCvName" class="ch-h2" style="font-size:26px"></h2>
                    <div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap"><span id="chCvStatus"></span><button type="button" class="ch-namebtn" data-act="cv-profile" style="font-size:12px;font-weight:600">Lihat data</button></div>
                </div>
                <button type="button" class="ch-close" aria-label="Tutup" data-act="cv-close"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
            </div>
            <div class="ch-thread" id="chCvThread" style="max-height:none"></div>
            <div style="padding:14px 20px;border-top:1px solid rgba(159,178,189,.14)" class="ch-row">
                <textarea id="chCvDraft" class="ch-input" rows="2" aria-label="Tulis pesan" style="flex:1 1 240px"></textarea>
                <button type="button" class="ch-btn cyan" data-act="cv-send">Kirim pesan</button>
            </div>
        </aside>
    </div>

    {{-- Panel data member --}}
    <div class="ch-overlay right" id="chProfile" hidden>
        <aside class="ch-drawer" style="max-width:400px;background:var(--bg-2);padding:24px;gap:18px;overflow-y:auto" role="dialog" aria-modal="true" aria-labelledby="chPfName">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px">
                <div><h2 id="chPfName" class="ch-h2" style="font-size:28px"></h2><div style="margin-top:8px" id="chPfStatus"></div></div>
                <button type="button" class="ch-close" aria-label="Tutup" data-act="pf-close"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
            </div>
            <div id="chPfRows" style="display:flex;flex-direction:column;gap:12px"></div>
            <p id="chPfNote" style="margin:0;color:var(--muted);font-size:13px;line-height:1.5"></p>
            <a id="chPfCta" class="ch-btn cyan" href="#" hidden></a>
        </aside>
    </div>

    {{-- Atur template balasan --}}
    <div class="ch-overlay center" id="chTpl" hidden>
        <div class="ch-dialog" style="max-width:600px;max-height:90vh;overflow-y:auto" role="dialog" aria-modal="true" aria-labelledby="chTplTitle">
            <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start">
                <h2 id="chTplTitle">Template balasan</h2>
                <button type="button" class="ch-close" aria-label="Tutup" data-act="tpl-close"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
            </div>
            <p style="margin:8px 0 12px">Kalimat yang sering kamu kirim. Muncul sebagai balasan cepat di setiap chat.</p>
            <div id="chTplList"></div>
            <div style="border-top:1px solid rgba(159,178,189,.1);padding-top:14px;display:flex;flex-direction:column;gap:10px">
                <div class="ch-small" id="chTplFormTitle"><b>Tambah template</b></div>
                <input id="chTplJudul" class="ch-input" maxlength="60" placeholder="Judul singkat, misalnya: Cek dulu" aria-label="Judul template">
                <textarea id="chTplIsi" class="ch-input" rows="3" maxlength="1000" placeholder="Isi balasan" aria-label="Isi template"></textarea>
                <div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap">
                    <button type="button" class="ch-btn line" data-act="tpl-reset">Batal</button>
                    <button type="button" class="ch-btn cyan" data-act="tpl-save">Simpan template</button>
                </div>
            </div>
        </div>
    </div>

    <div class="ch-toast" id="chToast" role="status" hidden><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1f8a4c" stroke-width="2.6" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span></span></div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const BASE = @json(url('admin/chat'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const GAGAL = @json(\App\Services\AiService::PESAN_GAGAL);
    const $ = (id) => document.getElementById(id);
    const app = $('chatApp');

    const S = {
        tab: 'inbox', filter: 'all', list: null, done: null, sel: null, drafts: {}, threads: {}, saran: {},
        templates: null, tplEdit: null, peluang: null, period: 'hari', ringkasan: {}, teach: null,
        riwayat: null, by: 'all', cv: null, pf: null, menunggu: {{ (int) $menunggu }},
    };

    // ---------- bantuan ----------
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const tebal = (s) => esc(s).replace(/\*\*(.+?)\*\*/gs, '<b>$1</b>');
    const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const tgl = (iso) => { const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/); return m ? new Date(+m[1], m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0)) : null; };
    const jam = (d) => d ? String(d.getHours()).padStart(2, '0') + '.' + String(d.getMinutes()).padStart(2, '0') : '';
    const hariLabel = (d) => {
        if (!d) return '';
        const now = new Date(); const a = new Date(now.getFullYear(), now.getMonth(), now.getDate()); const b = new Date(d.getFullYear(), d.getMonth(), d.getDate());
        const selisih = Math.round((a - b) / 86400000);
        if (selisih === 0) return 'Hari ini';
        if (selisih === 1) return 'Kemarin';
        return d.getDate() + ' ' + BULAN[d.getMonth()] + (d.getFullYear() !== now.getFullYear() ? ' ' + d.getFullYear() : '');
    };
    const waktuPendek = (iso) => { const d = tgl(iso); return d ? (hariLabel(d) === 'Hari ini' ? 'Hari ini, ' : hariLabel(d) + ', ') + jam(d) : ''; };
    const tag = (label, warna) => `<span class="ch-tag ${esc(warna || 'mute')}">${esc(label)}</span>`;

    let toastTimer;
    function toast(msg, err = false) {
        const t = $('chToast');
        t.querySelector('span').textContent = msg;
        t.classList.toggle('err', err);
        t.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { t.hidden = true; }, 3200);
    }

    async function api(method, path, body) {
        let res, data = null;
        try {
            res = await fetch(BASE + path, {
                method,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
                body: body ? JSON.stringify(body) : undefined,
                credentials: 'same-origin',
            });
            data = await res.json().catch(() => null);
        } catch (e) {
            data = null;
        }
        if (res && res.ok && data && data.ok !== false) return data;
        let pesan = data && data.pesan;
        if (!pesan && data && data.errors) pesan = Object.values(data.errors)[0][0];
        if (res && res.status === 419) pesan = 'Sesi login sudah habis. Muat ulang halaman ini.';
        const err = new Error(pesan || GAGAL);
        toast(err.message, true);
        throw err;
    }

    function setMenunggu(n) {
        S.menunggu = n;
        const tb = $('chTabInbox');
        tb.textContent = n; tb.hidden = !n;
        let nav = document.getElementById('chatNavBadge');
        const link = document.querySelector('.admin-nav a[href$="/admin/chat"]');
        if (!nav && n && link) {
            nav = document.createElement('span');
            nav.id = 'chatNavBadge';
            nav.style.cssText = 'margin-left:auto;background:var(--red);color:#fff;font-size:11px;font-weight:800;min-width:22px;height:20px;padding:0 6px;display:inline-flex;align-items:center;justify-content:center;';
            link.appendChild(nav);
        }
        if (nav) { nav.textContent = n; nav.hidden = !n; nav.style.display = n ? 'inline-flex' : 'none'; }
    }

    function bubbles(pesan) {
        let hari = null, html = '';
        for (const p of pesan) {
            const d = tgl(p.waktu); const h = hariLabel(d);
            if (h !== hari) { html += `<div class="ch-day">${esc(h)}</div>`; hari = h; }
            const kelas = p.dari === 'admin' ? 'admin' : p.dari === 'member' ? 'member' : 'prima';
            const siapa = p.dari === 'prima' ? 'Prima · ' : p.dari === 'admin' ? 'Admin · ' : p.dari === 'pengingat' ? 'Pengingat otomatis · ' : '';
            html += `<div class="ch-msg"><div class="ch-bm ${kelas}">${tebal(p.teks)}</div><div class="ch-meta ${kelas === 'admin' ? 'admin' : ''}">${esc(siapa + jam(d))}</div></div>`;
        }
        return html;
    }

    // ---------- tab ----------
    function pilihTab(id) {
        S.tab = id;
        app.querySelectorAll('.ch-tab').forEach((b) => { b.classList.toggle('on', b.dataset.tab === id); b.setAttribute('aria-selected', b.dataset.tab === id); });
        app.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== id; });
        if (id === 'inbox' && !S.list) muatInbox();
        if (id === 'peluang' && !S.peluang) muatPeluang();
        if (id === 'ringkasan') muatRingkasan();
        if (id === 'riwayat' && !S.riwayat) muatRiwayat();
    }

    // ---------- Perlu dibalas ----------
    const FILTERS = [['all', 'Semua'], ['Keluhan', 'Keluhan'], ['Minta admin', 'Minta admin'], ['Balasan pengingat', 'Balasan pengingat'], ['done', 'Sudah selesai']];

    function tungguLabel(t) {
        if (t.selesai) return ['Selesai', 'low'];
        if (t.sudah_dibalas || t.menunggu_menit === null) return ['Sudah dibalas', 'low'];
        const m = t.menunggu_menit;
        const teks = m >= 1440 ? 'menunggu ' + Math.floor(m / 1440) + ' hari' : m >= 60 ? 'menunggu ' + Math.floor(m / 60) + ' jam' : 'menunggu ' + m + ' mnt';
        return [teks, m >= 60 ? 'high' : m >= 30 ? 'mid' : 'low'];
    }

    function daftarTampil() {
        if (S.filter === 'done') return S.done || [];
        return (S.list || []).filter((t) => S.filter === 'all' || t.alasan === S.filter);
    }

    function renderFilters() {
        const adaPengingat = (S.list || []).some((t) => t.alasan === 'Balasan pengingat');
        $('chFilters').innerHTML = FILTERS.filter(([id]) => id !== 'Balasan pengingat' || adaPengingat || S.filter === id)
            .map(([id, label]) => `<button type="button" class="ch-chip ${S.filter === id ? 'on' : ''}" data-act="filter" data-id="${esc(id)}">${esc(label)}</button>`).join('');
    }

    function renderList() {
        renderFilters();
        const box = $('chList');
        if ((S.filter === 'done' && !S.done) || (S.filter !== 'done' && !S.list)) { box.innerHTML = '<div class="ch-empty">Memuat chat…</div>'; return; }
        const list = daftarTampil();
        if (!list.length) {
            box.innerHTML = `<div class="ch-empty">${S.filter === 'all' ? 'Belum ada chat yang perlu dibalas. Prima melanjutkan sendiri.' : 'Tidak ada chat di kategori ini.'}</div>`;
            return;
        }
        box.innerHTML = list.map((t) => {
            const [w, wc] = tungguLabel(t);
            return `<button type="button" class="ch-tk ${S.sel && S.sel.tiket === t.tiket ? 'on' : ''} ${t.selesai ? 'done' : ''}" data-act="pick" data-tiket="${t.tiket}">
                <span class="ch-av">${esc(t.inisial)}</span>
                <span class="ch-tk-body">
                    <span class="ch-tk-top"><b style="font-size:14px">${esc(t.nama)}</b><span class="ch-wait ${wc}">${esc(w)}</span></span>
                    <span class="ch-tk-text">${esc(t.ringkas)}</span>
                    <span style="display:flex;gap:6px;flex-wrap:wrap">${tag(t.alasan, t.alasan_warna)}${tag(t.status, t.status_warna)}</span>
                </span></button>`;
        }).join('');
    }

    async function muatInbox(diam = false) {
        try {
            const d = await api('GET', '/percakapan?status=Baru');
            const lama = S.list;
            S.list = d.percakapan;
            setMenunggu(S.list.filter((t) => !t.sudah_dibalas).length);
            if (S.filter !== 'done') {
                if (S.sel && !S.sel.selesai) {
                    const baru = S.list.find((t) => t.tiket === S.sel.tiket);
                    const lamaT = (lama || []).find((t) => t.tiket === S.sel.tiket);
                    if (baru) { S.sel = baru; if (lamaT && lamaT.ringkas !== baru.ringkas) muatThread(baru.orang, true); renderHead(); }
                }
                if (!S.sel) { const pertama = daftarTampil()[0]; if (pertama) pilihTiket(pertama.tiket); else renderHead(); }
            }
            renderList();
        } catch (e) {
            if (!S.list) { $('chList').innerHTML = `<div class="ch-empty">${esc(e.message)}</div>`; }
        }
    }

    async function muatSelesai() {
        try {
            const d = await api('GET', '/percakapan?status=Selesai');
            S.done = d.percakapan;
            renderList();
            if (S.filter === 'done' && S.done.length && (!S.sel || !S.sel.selesai)) pilihTiket(S.done[0].tiket);
        } catch (e) { $('chList').innerHTML = `<div class="ch-empty">${esc(e.message)}</div>`; }
    }

    function cariTiket(id) {
        return (S.list || []).concat(S.done || []).find((t) => t.tiket === id);
    }

    function pilihTiket(id) {
        if (S.sel) S.drafts[S.sel.tiket] = $('chDraft').value;
        S.sel = cariTiket(id) || null;
        $('chDraft').value = S.sel ? (S.drafts[S.sel.tiket] || '') : '';
        renderList();
        renderHead();
        if (!S.sel) { $('chThread').innerHTML = ''; return; }
        renderThread();
        if (!S.threads[S.sel.orang]) muatThread(S.sel.orang);
        if (!S.sel.selesai) muatSaran(S.sel.tiket);
    }

    function renderHead() {
        const t = S.sel;
        $('chCompose').hidden = !t || t.selesai;
        if (!t) {
            $('chCurName').textContent = 'Pilih chat';
            $('chCurDetail').textContent = (S.list && S.list.length) ? 'Klik salah satu chat di sebelah kiri untuk membacanya.' : 'Belum ada chat yang perlu dibalas.';
            $('chCurActions').innerHTML = '';
            $('chThread').innerHTML = '';
            return;
        }
        $('chCurName').textContent = t.nama;
        $('chCurDetail').textContent = t.detail;
        $('chCurActions').innerHTML = `<button type="button" class="ch-btn line" data-act="profile" data-orang="${esc(t.orang)}">${t.calon ? 'Info calon member' : 'Lihat data member'}</button>`
            + (t.selesai ? '<span class="ch-btn ok">Selesai</span>' : '<button type="button" class="ch-btn line" data-act="ask-done">Tandai selesai</button>');
        $('chDraft').placeholder = 'Tulis balasan untuk ' + t.nama + '…';
    }

    async function muatThread(orang, keBawah = true, lebihLama = false) {
        const th = S.threads[orang] || { pesan: [], ada: false, sebelum: null };
        const q = '/riwayat?orang=' + encodeURIComponent(orang) + (lebihLama && th.sebelum ? '&sebelum=' + th.sebelum : '');
        try {
            const d = await api('GET', q);
            S.threads[orang] = lebihLama
                ? { pesan: d.pesan.concat(th.pesan), ada: d.ada_lebih_lama, sebelum: d.sebelum }
                : { pesan: d.pesan, ada: d.ada_lebih_lama, sebelum: d.sebelum };
        } catch (e) { if (!S.threads[orang]) S.threads[orang] = { pesan: [], ada: false, sebelum: null, gagal: e.message }; }
        if (S.sel && S.sel.orang === orang) renderThread(!lebihLama && keBawah);
        if (S.cv && S.cv.orang === orang) renderCv();
    }

    function threadHtml(orang, nama) {
        const th = S.threads[orang];
        if (!th) return '<div class="ch-note">Memuat chat…</div>';
        if (th.gagal) return `<div class="ch-note">${esc(th.gagal)}</div>`;
        const atas = th.ada
            ? `<button type="button" class="ch-qr" style="align-self:center" data-act="older" data-orang="${esc(orang)}">Muat chat lebih lama</button>`
            : `<div class="ch-note">${th.pesan.length ? 'Awal percakapan dengan ' + esc(nama) : 'Belum ada chat dengan ' + esc(nama)}</div>`;
        return atas + bubbles(th.pesan);
    }

    function renderThread(keBawah = true) {
        const el = $('chThread');
        const tinggiLama = el.scrollHeight;
        el.innerHTML = threadHtml(S.sel.orang, S.sel.nama);
        el.scrollTop = keBawah ? el.scrollHeight : el.scrollHeight - tinggiLama;
    }

    async function muatSaran(tiket) {
        if (!S.saran[tiket]) {
            $('chQuick').innerHTML = '<span class="ch-small">Prima sedang menyiapkan saran balasan…</span>';
            try {
                const d = await api('GET', '/saran/' + tiket);
                S.saran[tiket] = d.saran || '';
                S.templates = d.template;
            } catch (e) { S.saran[tiket] = ''; }
        }
        if (S.sel && S.sel.tiket === tiket) renderQuick();
    }

    function renderQuick() {
        const items = [];
        const saran = S.sel ? S.saran[S.sel.tiket] : '';
        if (saran) items.push(['Saran Prima', 'cyan', saran]);
        (S.templates || []).forEach((t) => items.push(['Template', 'mute', t.isi, t.judul]));
        $('chQuick').innerHTML = items.length ? items.map(([src, w, teks, judul], i) =>
            `<button type="button" class="ch-qr" data-act="quick" data-i="${i}" title="${esc(judul || '')}">${tag(src, w)}${esc(teks.length > 110 ? teks.slice(0, 110) + '…' : teks)}</button>`).join('')
            : '<span class="ch-small">Belum ada template. Tambahkan lewat Atur template.</span>';
        $('chQuick')._items = items;
    }

    async function kirimBalasan(btn) {
        const t = S.sel; const teks = $('chDraft').value.trim();
        if (!t) return;
        if (!teks) { toast('Tulis balasan dulu, atau klik salah satu balasan cepat.', true); return; }
        btn.disabled = true;
        try {
            await api('POST', `/percakapan/${t.tiket}/balas`, { text: teks });
            $('chDraft').value = ''; S.drafts[t.tiket] = '';
            toast('Terkirim ke chat member ' + t.nama + '.');
            await muatThread(t.orang);
            await muatInbox(true);
        } catch (e) { /* pesan sudah tampil */ } finally { btn.disabled = false; }
    }

    async function tandaiSelesai(btn) {
        const t = S.sel; if (!t) return;
        btn.disabled = true;
        try {
            await api('POST', `/percakapan/${t.tiket}/selesai`);
            $('chConfirm').hidden = true;
            toast('Chat ' + t.nama + ' ditandai selesai.');
            S.sel = null; S.done = null; delete S.threads[t.orang];
            await muatInbox(true);
        } catch (e) { /* pesan sudah tampil */ } finally { btn.disabled = false; }
    }

    // ---------- template ----------
    async function bukaTemplate() {
        $('chTpl').hidden = false;
        resetTemplateForm();
        if (!S.templates) {
            $('chTplList').innerHTML = '<div class="ch-small">Memuat…</div>';
            try { S.templates = (await api('GET', '/template')).template; } catch (e) { S.templates = []; }
        }
        renderTemplateList();
    }

    function renderTemplateList() {
        $('chTplList').innerHTML = (S.templates || []).length ? S.templates.map((t) => `<div class="ch-tpl">
                <div style="flex:1;min-width:0"><b>${esc(t.judul)}</b><div class="ch-small" style="margin-top:4px;white-space:pre-line">${esc(t.isi)}</div></div>
                <button type="button" class="ch-link" data-act="tpl-edit" data-id="${t.id}">Ubah</button>
                <button type="button" class="ch-link" style="color:#ff7a7a" data-act="tpl-del" data-id="${t.id}">Hapus</button></div>`).join('')
            : '<div class="ch-small" style="padding:8px 0 14px">Belum ada template.</div>';
    }

    function resetTemplateForm() {
        S.tplEdit = null; $('chTplJudul').value = ''; $('chTplIsi').value = '';
        $('chTplFormTitle').innerHTML = '<b>Tambah template</b>';
    }

    async function simpanTemplate(btn) {
        const body = { judul: $('chTplJudul').value.trim(), isi: $('chTplIsi').value.trim() };
        if (!body.judul || !body.isi) { toast('Isi judul dan isi template dulu.', true); return; }
        btn.disabled = true;
        try {
            await api(S.tplEdit ? 'PUT' : 'POST', '/template' + (S.tplEdit ? '/' + S.tplEdit : ''), body);
            S.templates = (await api('GET', '/template')).template;
            toast(S.tplEdit ? 'Template diperbarui.' : 'Template ditambahkan.');
            resetTemplateForm(); renderTemplateList(); if (S.sel) renderQuick();
        } catch (e) { /* pesan sudah tampil */ } finally { btn.disabled = false; }
    }

    async function hapusTemplate(id) {
        try {
            await api('DELETE', '/template/' + id);
            S.templates = S.templates.filter((t) => t.id !== id);
            toast('Template dihapus.');
            renderTemplateList(); if (S.sel) renderQuick();
        } catch (e) { /* pesan sudah tampil */ }
    }

    // ---------- panel data member ----------
    async function bukaProfil(orang) {
        S.pf = orang;
        $('chProfile').hidden = false;
        $('chPfName').textContent = 'Memuat…'; $('chPfStatus').innerHTML = ''; $('chPfRows').innerHTML = ''; $('chPfNote').textContent = ''; $('chPfCta').hidden = true;
        try {
            const d = await api('GET', '/orang?orang=' + encodeURIComponent(orang));
            if (S.pf !== orang) return;
            $('chPfName').textContent = d.nama;
            $('chPfStatus').innerHTML = tag(d.status, d.status_warna);
            $('chPfRows').innerHTML = d.rows.map(([k, v]) => `<div class="ch-pf-row"><span>${esc(k)}</span><b>${esc(v)}</b></div>`).join('');
            $('chPfNote').textContent = d.catatan;
            const cta = $('chPfCta'); cta.textContent = d.cta_label; cta.href = d.cta_url; cta.hidden = false;
        } catch (e) { $('chPfName').textContent = 'Data belum bisa dibuka'; $('chPfNote').textContent = e.message; }
    }

    // ---------- Peluang ----------
    async function muatPeluang() {
        try {
            const d = await api('GET', '/peluang');
            S.peluang = { calon: d.calon.map((o) => ({ ...o, state: 'idle', text: o.draf })), perpanjang: d.perpanjang.map((o) => ({ ...o, state: 'idle', text: o.draf })) };
            renderPeluang();
        } catch (e) { $('chPeluang').innerHTML = `<div class="ch-empty">${esc(e.message)}</div>`; }
    }

    function oppHtml(o, g, i) {
        const asli = o.asli
            ? `<div class="ch-msg"><div class="ch-bm member" style="max-width:100%">${esc(o.asli)}</div><div class="ch-meta">Chat dari ${esc(o.nama)} · ${esc(waktuPendek(o.waktu))}</div></div>`
            : '<div class="ch-small">Belum pernah chat Prima.</div>';
        let bawah;
        if (o.state === 'sent') {
            bawah = `<div class="ch-msg"><div class="ch-bm admin" style="max-width:100%">${esc(o.text)}</div><div class="ch-meta admin">Admin · baru saja</div></div><div><span class="ch-btn ok">Terkirim ke chat member</span></div>`;
        } else if (o.state === 'skip') {
            bawah = '<div class="ch-small" style="font-size:13px">Dilewati</div>';
        } else {
            bawah = `<label class="ch-small" style="font-weight:700">Pesan yang akan dikirim (bisa diubah)
                    <textarea class="ch-input" rows="4" data-opp="${g}:${i}" style="display:block;width:100%;margin-top:8px;font-size:16px;padding:12px;font-weight:400">${esc(o.text)}</textarea></label>
                <div class="ch-opp-actions" style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="ch-btn cyan" data-act="opp-send" data-g="${g}" data-i="${i}">${esc(o.aksi)}</button><button type="button" class="ch-btn line" data-act="opp-skip" data-g="${g}" data-i="${i}">Lewati</button></div>`;
        }
        return `<div class="ch-opp" id="opp-${g}-${i}">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap"><button type="button" class="ch-namebtn" style="font-size:15px" data-act="profile" data-orang="${esc(o.orang)}">${esc(o.nama)}</button>${tag(o.tag, o.tag_warna)}</div>
            <div class="ch-small" style="font-size:13px">${esc(o.info)}</div>${asli}${bawah}</div>`;
    }

    function renderPeluang() {
        const grup = [
            ['calon', 'Calon member', 'Belum terdaftar, sudah menanyakan harga atau cara daftar.'],
            ['perpanjang', 'Siap perpanjang', 'Member yang masa aktifnya hampir habis atau baru lewat.'],
        ];
        $('chPeluang').innerHTML = grup.map(([g, judul, sub]) => `<section class="ch-box ch-sec">
            <div class="ch-sec-head"><h2 class="ch-h2">${judul}</h2><div class="ch-small" style="font-size:13px;margin-top:3px">${sub}</div></div>
            ${S.peluang[g].length ? S.peluang[g].map((o, i) => oppHtml(o, g, i)).join('') : '<div class="ch-empty">Belum ada untuk saat ini.</div>'}</section>`).join('');
        hitungPeluang();
    }

    function hitungPeluang() {
        const n = S.peluang ? S.peluang.calon.concat(S.peluang.perpanjang).filter((o) => o.state === 'idle').length : 0;
        const el = $('chTabPeluang'); el.textContent = n; el.hidden = !n;
    }

    async function aksiPeluang(g, i, kirim, btn) {
        const o = S.peluang[g][i];
        const ta = app.querySelector(`[data-opp="${g}:${i}"]`);
        if (ta) o.text = ta.value;
        if (kirim && !o.text.trim()) { toast('Pesannya masih kosong.', true); return; }
        btn.disabled = true;
        try {
            if (kirim) await api('POST', '/peluang/kirim', { orang: o.orang, jenis: o.jenis, text: o.text.trim() });
            else await api('POST', '/peluang/lewati', { orang: o.orang, jenis: o.jenis });
            o.state = kirim ? 'sent' : 'skip';
            if (kirim) toast('Pesan terkirim ke chat member ' + o.nama + '.');
            $(`opp-${g}-${i}`).outerHTML = oppHtml(o, g, i);
            hitungPeluang();
            delete S.threads[o.orang];
        } catch (e) { btn.disabled = false; }
    }

    // ---------- Ringkasan ----------
    const PERIODS = [['hari', 'Hari ini'], ['minggu', '7 hari terakhir'], ['bulan', '30 hari terakhir']];

    async function muatRingkasan() {
        $('chPeriods').innerHTML = PERIODS.map(([id, label]) => `<button type="button" class="ch-chip ${S.period === id ? 'on' : ''}" data-act="period" data-id="${id}">${label}</button>`).join('');
        const p = S.period;
        if (!S.ringkasan[p]) $('chRingkasan').innerHTML = '<div class="ch-empty">Memuat…</div>';
        try {
            S.ringkasan[p] = await api('GET', '/ringkasan?periode=' + p);
            if (S.period === p) renderRingkasan();
        } catch (e) { if (!S.ringkasan[p]) $('chRingkasan').innerHTML = `<div class="ch-empty">${esc(e.message)}</div>`; }
    }

    function renderRingkasan() {
        const r = S.ringkasan[S.period];
        const jamData = r.per_jam; const mx = Math.max(0, ...jamData.map((j) => j.jumlah));
        const puncak = mx ? jamData.findIndex((j) => j.jumlah === mx) : -1;
        const bars = jamData.map((j, i) => {
            const pk = i === puncak;
            const hh = String(j.jam).padStart(2, '0');
            return `<div class="ch-hb" title="${hh}.00: ${j.jumlah} chat"><span class="top">${pk ? j.jumlah : ''}</span><i class="${pk ? 'peak' : ''}" style="height:calc((100% - 40px) * ${mx ? Math.max(0.02, j.jumlah / mx).toFixed(3) : 0.02})"></i><span class="lbl">${i % 2 ? '&nbsp;' : hh}</span></div>`;
        }).join('');
        const ramai = puncak >= 0
            ? `Paling ramai pukul ${String(jamData[puncak].jam).padStart(2, '0')}.00 sampai ${String(jamData[puncak].jam + 1).padStart(2, '0')}.00. Pastikan ada admin yang siaga di jam ini.`
            : 'Belum ada chat di periode ini.';
        const topMax = Math.max(1, ...r.topik.map((t) => t.jumlah));
        const topik = r.topik.length ? r.topik.map((t) => `<div>
                <div style="display:flex;justify-content:space-between;gap:10px;font-size:14px"><b>${esc(t.nama)}</b><span class="ch-small" style="font-size:14px;white-space:nowrap">${t.jumlah} chat</span></div>
                <div style="height:8px;background:var(--bg-2);margin:6px 0 4px"><div style="height:100%;background:var(--cyan);width:${Math.round(t.jumlah / topMax * 100)}%"></div></div></div>`).join('')
            : '<div class="ch-small">Belum ada data di periode ini.</div>';
        $('chRingkasan').innerHTML = `
            <div class="ch-kpis">${r.kpi.map((k) => `<div class="ch-box ch-kpi"><div class="ch-small" style="font-weight:700">${esc(k.label)}</div><div class="ch-kpi-val ${esc(k.warna)}">${esc(k.nilai)}</div><div class="ch-small" style="font-size:13px;line-height:1.4">${esc(k.sub)}</div></div>`).join('')}</div>
            <div class="ch-cols">
                <section class="ch-box ch-panel ch-sec"><h2 class="ch-h2">Jam paling ramai</h2><p class="ch-small" style="font-size:13px;margin:4px 0 18px">${esc(ramai)}</p><div class="ch-bars">${bars}</div></section>
                <section class="ch-box ch-panel ch-sec"><h2 class="ch-h2">Yang paling sering ditanyakan</h2><p class="ch-small" style="font-size:13px;margin:4px 0 14px">Bahan untuk promo, poster, atau info di meja resepsionis.</p><div style="display:flex;flex-direction:column;gap:14px">${topik}</div></section>
                <section class="ch-box ch-panel" style="flex:1 1 100%;min-width:0">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:baseline"><h2 class="ch-h2">Pertanyaan yang belum bisa dijawab Prima</h2><span class="ch-small" style="font-size:13px">Isi jawabannya sekali, berikutnya Prima menjawab sendiri.</span></div>
                    <div style="display:flex;flex-direction:column;margin-top:12px" id="chUnknown">${unknownHtml()}</div>
                </section>
            </div>`;
    }

    function unknownHtml() {
        const r = S.ringkasan[S.period];
        if (!r.belum_terjawab.length) return '<div class="ch-small" style="padding:14px 0;border-top:1px solid rgba(159,178,189,.1)">Semua pertanyaan sudah bisa dijawab Prima.</div>';
        return r.belum_terjawab.map((u, i) => {
            let aksi;
            if (u.state === 'learned') aksi = '<span class="ch-btn ok">Prima sudah tahu</span>';
            else if (S.teach === i) aksi = `<div style="flex:1 1 100%;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end">
                    <textarea id="chTeach" class="ch-input" rows="2" aria-label="Jawaban untuk Prima" placeholder="Tulis jawabannya seperti kamu menjawab member, misalnya: Bisa Kak, cuti maksimal 14 hari…" style="flex:1 1 300px;border-color:var(--cyan)"></textarea>
                    <button type="button" class="ch-btn cyan" data-act="teach-save" data-i="${i}">Simpan jawaban</button><button type="button" class="ch-btn line" data-act="teach-cancel">Batal</button></div>`;
            else aksi = `<button type="button" class="ch-btn line" data-act="teach" data-i="${i}">Ajari Prima</button><button type="button" class="ch-link" style="color:var(--muted)" data-act="ignore" data-i="${i}">Abaikan</button>`;
            return `<div style="display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center;padding:14px 0;border-top:1px solid rgba(159,178,189,.1)">
                <div style="flex:1 1 320px;min-width:0"><div style="font-size:15px">“${esc(u.contoh)}”</div><div class="ch-small" style="margin-top:3px">Ditanyakan ${u.jumlah} kali ${esc(r.kata_periode)}</div></div>${aksi}</div>`;
        }).join('');
    }

    function renderUnknown() { const el = $('chUnknown'); if (el) el.innerHTML = unknownHtml(); const ta = $('chTeach'); if (ta) ta.focus(); }

    async function simpanAjari(i, btn) {
        const u = S.ringkasan[S.period].belum_terjawab[i];
        const jawaban = ($('chTeach') || {}).value || '';
        if (!jawaban.trim()) { toast('Tulis jawabannya dulu ya.', true); return; }
        btn.disabled = true;
        try {
            await api('POST', '/ajari', { pertanyaan: u.contoh, jawaban: jawaban.trim(), kunci: u.kunci });
            u.state = 'learned'; S.teach = null;
            toast('Tersimpan. Mulai sekarang Prima memakai jawaban ini.');
            renderUnknown();
        } catch (e) { btn.disabled = false; }
    }

    async function abaikanPertanyaan(i) {
        const r = S.ringkasan[S.period];
        try {
            await api('POST', '/abaikan', { kunci: r.belum_terjawab[i].kunci });
            r.belum_terjawab.splice(i, 1); S.teach = null;
            toast('Pertanyaan disembunyikan dari daftar.');
            renderUnknown();
        } catch (e) { /* pesan sudah tampil */ }
    }

    // ---------- Riwayat chat ----------
    const BY = [['all', 'Semua'], ['Dijawab Prima', 'Dijawab Prima'], ['Diteruskan ke admin', 'Diteruskan ke admin']];

    async function muatRiwayat() {
        const cari = $('chCari').value.trim();
        $('chRiwayatNote').textContent = cari ? 'Hasil pencarian dari chat 30 hari terakhir.' : 'Chat 7 hari terakhir. Klik isi chat untuk membuka percakapannya.';
        try {
            const d = await api('GET', '/riwayat-chat' + (cari ? '?cari=' + encodeURIComponent(cari) : ''));
            if ($('chCari').value.trim() !== cari) return;
            S.riwayat = d.pesan;
            renderRiwayat();
        } catch (e) { $('chRiwayat').innerHTML = ''; $('chRiwayatEmpty').hidden = false; $('chRiwayatEmpty').textContent = e.message; }
    }

    function renderRiwayat() {
        $('chBy').innerHTML = BY.map(([id, label]) => `<button type="button" class="ch-chip ${S.by === id ? 'on' : ''}" data-act="by" data-id="${esc(id)}">${esc(label)}</button>`).join('');
        const rows = (S.riwayat || []).filter((r) => S.by === 'all' || r.oleh === S.by);
        $('chRiwayat').innerHTML = rows.map((r, i) => {
            const d = tgl(r.waktu);
            return `<tr><td style="color:var(--muted);white-space:nowrap">${esc(d ? d.getDate() + ' ' + BULAN[d.getMonth()] + ' ' + jam(d) : '')}</td>
                <td><button type="button" class="ch-namebtn" data-act="profile" data-orang="${esc(r.orang)}">${esc(r.nama)}</button></td>
                <td><button type="button" class="ch-msgbtn" data-act="cv" data-orang="${esc(r.orang)}" data-nama="${esc(r.nama)}">${esc(r.pesan)}</button></td>
                <td>${tag(r.topik, 'mute')}</td><td>${tag(r.oleh, r.oleh_warna)}</td></tr>`;
        }).join('');
        $('chRiwayatEmpty').textContent = 'Tidak ada chat yang cocok.';
        $('chRiwayatEmpty').hidden = rows.length > 0;
    }

    // ---------- laci percakapan ----------
    function bukaCv(orang, nama) {
        S.cv = { orang, nama };
        $('chDrawer').hidden = false;
        $('chCvName').textContent = nama;
        $('chCvStatus').innerHTML = '';
        $('chCvDraft').placeholder = 'Tulis pesan untuk ' + nama + '…';
        $('chCvDraft').value = '';
        renderCv();
        muatThread(orang);
        api('GET', '/orang?orang=' + encodeURIComponent(orang)).then((d) => { if (S.cv && S.cv.orang === orang) $('chCvStatus').innerHTML = tag(d.status, d.status_warna); }).catch(() => {});
    }

    function renderCv() {
        const el = $('chCvThread');
        el.innerHTML = threadHtml(S.cv.orang, S.cv.nama);
        el.scrollTop = el.scrollHeight;
    }

    async function kirimCv(btn) {
        const teks = $('chCvDraft').value.trim();
        if (!teks) { toast('Tulis pesannya dulu.', true); return; }
        btn.disabled = true;
        try {
            await api('POST', '/kirim', { orang: S.cv.orang, text: teks });
            $('chCvDraft').value = '';
            toast('Terkirim ke chat member ' + S.cv.nama + '.');
            await muatThread(S.cv.orang);
        } catch (e) { /* pesan sudah tampil */ } finally { btn.disabled = false; }
    }

    // ---------- event ----------
    app.addEventListener('click', (ev) => {
        const tabBtn = ev.target.closest('.ch-tab');
        if (tabBtn) { pilihTab(tabBtn.dataset.tab); return; }
        if (ev.target.classList.contains('ch-overlay')) { ev.target.hidden = true; return; }
        const b = ev.target.closest('[data-act]');
        if (!b) return;
        const act = b.dataset.act;
        if (act === 'filter') {
            S.filter = b.dataset.id;
            if (S.filter === 'done') { S.sel = null; renderHead(); if (!S.done) { renderList(); muatSelesai(); } else { renderList(); if (S.done.length) pilihTiket(S.done[0].tiket); } }
            else { const first = daftarTampil()[0]; if (S.sel && S.sel.selesai) S.sel = null; if (first) pilihTiket(first.tiket); else { S.sel = null; renderHead(); renderList(); } }
        }
        else if (act === 'pick') pilihTiket(+b.dataset.tiket);
        else if (act === 'older') muatThread(b.dataset.orang, false, true);
        else if (act === 'quick') { const it = $('chQuick')._items[+b.dataset.i]; if (it) { $('chDraft').value = it[2]; $('chDraft').focus(); } }
        else if (act === 'send') kirimBalasan(b);
        else if (act === 'ask-done') {
            const t = S.sel;
            $('chConfirmTitle').textContent = t.sudah_dibalas ? 'Tandai chat ini selesai?' : 'Tandai selesai tanpa membalas?';
            $('chConfirmText').textContent = (t.sudah_dibalas ? '' : 'Kamu belum membalas ' + t.nama + '. ')
                + 'Prima akan memberi tahu ' + t.nama + ' bahwa percakapan dengan admin sudah selesai, lalu kembali melayani. Chat ini pindah ke Sudah selesai.';
            $('chConfirm').hidden = false;
        }
        else if (act === 'confirm-close') $('chConfirm').hidden = true;
        else if (act === 'done') tandaiSelesai(b);
        else if (act === 'profile') bukaProfil(b.dataset.orang);
        else if (act === 'pf-close') $('chProfile').hidden = true;
        else if (act === 'tpl-open') bukaTemplate();
        else if (act === 'tpl-close') $('chTpl').hidden = true;
        else if (act === 'tpl-reset') resetTemplateForm();
        else if (act === 'tpl-save') simpanTemplate(b);
        else if (act === 'tpl-edit') { const t = S.templates.find((x) => x.id === +b.dataset.id); if (t) { S.tplEdit = t.id; $('chTplJudul').value = t.judul; $('chTplIsi').value = t.isi; $('chTplFormTitle').innerHTML = '<b>Ubah template</b>'; $('chTplJudul').focus(); } }
        else if (act === 'tpl-del') hapusTemplate(+b.dataset.id);
        else if (act === 'opp-send' || act === 'opp-skip') aksiPeluang(b.dataset.g, +b.dataset.i, act === 'opp-send', b);
        else if (act === 'period') { S.period = b.dataset.id; S.teach = null; if (S.ringkasan[S.period]) renderRingkasan(); muatRingkasan(); }
        else if (act === 'teach') { S.teach = +b.dataset.i; renderUnknown(); }
        else if (act === 'teach-cancel') { S.teach = null; renderUnknown(); }
        else if (act === 'teach-save') simpanAjari(+b.dataset.i, b);
        else if (act === 'ignore') abaikanPertanyaan(+b.dataset.i);
        else if (act === 'by') { S.by = b.dataset.id; renderRiwayat(); }
        else if (act === 'cv') bukaCv(b.dataset.orang, b.dataset.nama);
        else if (act === 'cv-close') { $('chDrawer').hidden = true; S.cv = null; }
        else if (act === 'cv-profile') bukaProfil(S.cv.orang);
        else if (act === 'cv-send') kirimCv(b);
    });

    document.addEventListener('keydown', (ev) => {
        if (ev.key !== 'Escape') return;
        for (const id of ['chProfile', 'chConfirm', 'chTpl', 'chDrawer']) { if (!$(id).hidden) { $(id).hidden = true; if (id === 'chDrawer') S.cv = null; break; } }
    });

    let cariTimer;
    $('chCari').addEventListener('input', () => { clearTimeout(cariTimer); cariTimer = setTimeout(muatRiwayat, 400); });

    // daftar Perlu dibalas diperbarui tiap 30 detik selama halaman terbuka
    setInterval(() => { if (S.tab === 'inbox' && !document.hidden && S.filter !== 'done') muatInbox(true); }, 30000);

    renderFilters();
    muatInbox();
})();
</script>
@endpush
