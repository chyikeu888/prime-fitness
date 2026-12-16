{{-- Prima: tombol chat melayang dan panel chat untuk member & pengunjung umum --}}
@php
    $primaMember = $member ?? auth('member')->user();
    $isPrimaMember = $primaMember instanceof \App\Models\Member;
    $primaTeaser = null;
    if ($isPrimaMember) {
        $primaNama = strtok(trim((string) $primaMember->full_name), ' ') ?: 'Kak';
        $primaNama = mb_convert_case(mb_strtolower($primaNama), MB_CASE_TITLE);
        $primaSisa = null;
        if ($primaMember->end_date && $primaMember->end_date->copy()->startOfDay()->gte(now()->startOfDay())) {
            $primaSisa = $primaMember->days_remaining;
        }
        $primaTeaser = $primaSisa !== null && $primaSisa <= 7
            ? ($primaSisa === 0
                ? "Hai {$primaNama}, hari ini hari terakhir masa aktifmu. Mau Prima bantu perpanjang?"
                : "Hai {$primaNama}, masa aktifmu tinggal {$primaSisa} hari. Mau Prima bantu perpanjang?")
            : null;
    }
@endphp

@push('styles')
<style>
    .pr-fab { position: fixed; right: 24px; bottom: 24px; width: 60px; height: 60px; border-radius: 50%; border: 0; background: #29c2ec; color: #04202a; box-shadow: 0 10px 28px rgba(41,194,236,.35); display: flex; align-items: center; justify-content: center; z-index: 90; cursor: pointer; }
    .pr-fab[hidden] { display: none; }
    .pr-fab:hover { background: #4fd0f2; }
    .pr-fab:focus-visible, .pr-panel button:focus-visible, .pr-panel input:focus-visible, .pr-teaser button:focus-visible { outline: 2px solid #29c2ec; outline-offset: 2px; }
    .pr-teaser { position: fixed; right: 24px; bottom: 100px; max-width: 280px; background: #eef6fa; color: #0f131a; padding: 12px 14px; font-size: 14px; line-height: 1.4; box-shadow: 0 12px 30px rgba(0,0,0,.45); display: flex; gap: 8px; align-items: flex-start; z-index: 89; font-family: 'Figtree', sans-serif; }
    .pr-teaser[hidden], .pr-panel[hidden] { display: none; }
    .pr-teaser-text { background: none; border: 0; padding: 0; text-align: left; color: inherit; font: inherit; cursor: pointer; }
    .pr-teaser-x { background: none; border: 0; color: #4a5a66; min-width: 28px; min-height: 28px; font-size: 16px; line-height: 1; cursor: pointer; }
    .pr-panel { position: fixed; inset: 0; width: 100vw; height: 100vh; height: 100dvh; background: #161c26; border: 0; display: flex; flex-direction: column; z-index: 120; color: #eef6fa; font-family: 'Figtree', sans-serif; font-size: 14px; text-align: left; }
    .pr-panel * { box-sizing: border-box; }
    .pr-head { padding: 14px 18px; padding-top: max(14px, env(safe-area-inset-top)); background: #1a212c; border-bottom: 1px solid rgba(159,178,189,.18); display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
    .pr-close { width: 42px; height: 42px; flex: none; border-radius: 8px; border: 1px solid rgba(159,178,189,.28); background: rgba(255,255,255,.04); color: #eef6fa; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: background .15s, border-color .15s, color .15s; -webkit-tap-highlight-color: transparent; }
    .pr-close:hover { background: rgba(41,194,236,.12); border-color: #29c2ec; color: #29c2ec; }
    .pr-av { position: relative; width: 40px; height: 40px; border-radius: 50%; background: #29c2ec; color: #04202a; display: flex; align-items: center; justify-content: center; font: italic 900 18px 'Barlow Condensed', sans-serif; flex: none; }
    .pr-av.admin { background: #ffb84d; }
    .pr-av i { position: absolute; right: 0; bottom: 0; width: 10px; height: 10px; border-radius: 50%; background: #4cd37a; border: 2px solid #1a212c; }
    .pr-log { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 18px max(16px, calc((100vw - 880px) / 2)); display: flex; flex-direction: column; gap: 10px; background: #161c26; }
    .pr-bm { max-width: min(84%, 640px); padding: 10px 14px; font-size: 14px; line-height: 1.45; white-space: pre-line; overflow-wrap: anywhere; }
    .pr-bm.me { align-self: flex-end; background: #29c2ec; color: #04202a; font-weight: 500; }
    .pr-bm.prima { align-self: flex-start; background: #232c39; color: #eef6fa; }
    .pr-bm.admin { align-self: flex-start; background: #2b2f1f; border: 1px solid rgba(255,184,77,.35); color: #eef6fa; }
    .pr-bm.err { align-self: flex-start; background: rgba(226,59,59,.1); border: 1px solid rgba(226,59,59,.3); color: #ffb3b3; }
    .pr-label { color: #ffb84d; font-size: 11px; font-weight: 700; margin-bottom: -6px; }
    .pr-day { align-self: center; color: #7a8f9c; font-size: 11px; }
    .pr-older { align-self: center; background: #141a23; border: 1px solid rgba(159,178,189,.25); color: #b8c7d0; font-size: 12px; padding: 6px 12px; cursor: pointer; }
    .pr-chips { padding: 10px max(12px, calc((100vw - 880px) / 2)) 0; display: flex; gap: 8px; overflow-x: auto; flex-shrink: 0; background: #1a212c; border-top: 1px solid rgba(159,178,189,.12); }
    .pr-chips:empty { display: none; }
    .pr-chip { background: #141a23; border: 1px solid rgba(41,194,236,.45); color: #29c2ec; font-size: 13px; font-weight: 600; padding: 0 14px; min-height: 38px; white-space: nowrap; cursor: pointer; font-family: inherit; }
    .pr-chip:hover { background: rgba(41,194,236,.1); }
    .pr-form { padding: 10px max(12px, calc((100vw - 880px) / 2)) max(12px, env(safe-area-inset-bottom)); display: flex; gap: 8px; flex-shrink: 0; background: #1a212c; }
    .pr-input { flex: 1; min-width: 0; min-height: 44px; background: #141a23; border: 1px solid rgba(159,178,189,.28); color: #eef6fa; font-size: 16px; padding: 0 12px; font-family: inherit; }
    .pr-send { width: 44px; height: 44px; flex: none; border: 0; background: #29c2ec; color: #04202a; display: flex; align-items: center; justify-content: center; cursor: pointer; }
    .pr-send[disabled] { opacity: .6; cursor: wait; }
    .pr-typing { align-self: flex-start; background: #232c39; padding: 12px 14px; display: flex; gap: 4px; }
    .pr-dot { width: 7px; height: 7px; border-radius: 50%; background: #9fb2bd; display: inline-block; animation: prDot 1s infinite ease-in-out; }
    .pr-dot:nth-child(2) { animation-delay: .15s; } .pr-dot:nth-child(3) { animation-delay: .3s; }
    @keyframes prDot { 0%, 80%, 100% { opacity: .3; } 40% { opacity: 1; } }
    @media (prefers-reduced-motion: reduce) { .pr-dot { animation: none; } }
    .pr-sr { position: absolute; left: -9999px; }
    @media (max-width: 520px) { .pr-fab { right: 16px; bottom: 16px; } .pr-teaser { right: 16px; bottom: 88px; } }
</style>
@endpush

@if($primaTeaser)
<div class="pr-teaser" id="primaTeaser" hidden>
    <button type="button" class="pr-teaser-text" id="primaTeaserText">{{ $primaTeaser }}</button>
    <button type="button" class="pr-teaser-x" id="primaTeaserClose" aria-label="Tutup sapaan">×</button>
</div>
@endif

<button type="button" class="pr-fab" id="primaFab" aria-label="Buka chat dengan Prima" aria-expanded="false" aria-controls="primaPanel">
    <svg id="primaIconChat" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
</button>

<section class="pr-panel" id="primaPanel" role="dialog" aria-modal="true" aria-label="Chat dengan Prima" hidden>
    <div class="pr-head">
        <div class="pr-av" id="primaAv">P<i></i></div>
        <div style="flex:1;min-width:0">
            <div style="font-weight:800;font-size:15px" id="primaTitle">Prima</div>
            <div style="color:#9fb2bd;font-size:12px" id="primaSub">Asisten Prime Fitness · biasanya membalas langsung</div>
        </div>
        <button type="button" class="pr-close" id="primaCloseBtn" aria-label="Tutup chat">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>
    <div class="pr-log" id="primaLog" aria-live="polite"></div>
    <div class="pr-chips" id="primaChips"></div>
    <form class="pr-form" id="primaForm" autocomplete="off">
        <label for="primaInput" class="pr-sr">Tulis pesan</label>
        <input id="primaInput" class="pr-input" maxlength="500" placeholder="Tulis pertanyaanmu…">
        <button type="submit" class="pr-send" id="primaSend" aria-label="Kirim"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg></button>
    </form>
</section>

@push('scripts')
<script>
(() => {
    const BASE = @json($isPrimaMember ? url('prima') : url('prima-guest'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const GAGAL = @json(\App\Services\AiService::PESAN_GAGAL);
    const TANYA_PERPANJANG = 'Aku mau perpanjang membership';
    const KEMBALI = { label: 'Kembali ke Prima', payload: 'admin:kembali' };
    const $ = (id) => document.getElementById(id);
    const fab = $('primaFab'), panel = $('primaPanel'), closeBtn = $('primaCloseBtn'), log = $('primaLog'), input = $('primaInput'), sendBtn = $('primaSend');

    const S = { open: false, loaded: false, loading: null, modeAdmin: false, menu: [], chips: [], terakhir: 0, sebelum: null, ada: false, lastText: '', sibuk: false, poll: null };

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const tebal = (s) => esc(s).replace(/\*\*(.+?)\*\*/gs, '<b>$1</b>');
    const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const hariLabel = (iso) => {
        const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})/); if (!m) return '';
        const d = new Date(+m[1], m[2] - 1, +m[3]); const now = new Date();
        const selisih = Math.round((new Date(now.getFullYear(), now.getMonth(), now.getDate()) - d) / 86400000);
        return selisih === 0 ? 'Hari ini' : selisih === 1 ? 'Kemarin' : d.getDate() + ' ' + BULAN[d.getMonth()];
    };

    async function api(method, path, body) {
        let res = null, data = null;
        try {
            res = await fetch(BASE + path, {
                method,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
                body: body ? JSON.stringify(body) : undefined,
                credentials: 'same-origin',
            });
            data = await res.json().catch(() => null);
        } catch (e) { data = null; }
        if (res && res.ok && data && data.ok !== false) return data;
        let pesan = data && data.pesan;
        if (!pesan && data && data.errors) pesan = Object.values(data.errors)[0][0];
        if (res && res.status === 419) pesan = 'Sesi halaman sudah habis. Muat ulang halaman ini, ya.';
        throw new Error(pesan || GAGAL);
    }

    // ---------- tampilan ----------
    function bubbleHtml(dari, teks) {
        if (dari === 'admin') return `<div class="pr-label">Admin Prime Fitness</div><div class="pr-bm admin">${tebal(teks)}</div>`;
        return `<div class="pr-bm ${dari === 'member' || dari === 'me' ? 'me' : dari === 'err' ? 'err' : 'prima'}">${tebal(teks)}</div>`;
    }

    function tambah(dari, teks) {
        if (!String(teks || '').trim()) return;
        hapusMengetik();
        log.insertAdjacentHTML('beforeend', bubbleHtml(dari, teks));
        log.scrollTop = log.scrollHeight;
    }

    function mengetik() {
        if ($('primaTyping')) return;
        log.insertAdjacentHTML('beforeend', '<div class="pr-typing" id="primaTyping" aria-label="Prima sedang mengetik"><span class="pr-dot"></span><span class="pr-dot"></span><span class="pr-dot"></span></div>');
        log.scrollTop = log.scrollHeight;
    }
    function hapusMengetik() { const t = $('primaTyping'); if (t) t.remove(); }

    function riwayatHtml(pesan) {
        let hari = null, html = '';
        for (const p of pesan) {
            const h = hariLabel(p.waktu);
            if (h !== hari) { html += `<div class="pr-day">${esc(h)}</div>`; hari = h; }
            html += bubbleHtml(p.dari, p.teks);
        }
        return html;
    }

    function tombolLebihLama() {
        const lama = $('primaOlder'); if (lama) lama.remove();
        if (S.ada) log.insertAdjacentHTML('afterbegin', '<button type="button" class="pr-older" id="primaOlder">Lihat chat sebelumnya</button>');
    }

    function setMode(admin) {
        S.modeAdmin = admin;
        $('primaTitle').textContent = admin ? 'Admin Prime Fitness' : 'Prima';
        $('primaSub').textContent = admin ? 'Kamu sedang chat dengan admin' : 'Asisten Prime Fitness · biasanya membalas langsung';
        $('primaAv').classList.toggle('admin', admin);
        $('primaAv').firstChild.textContent = admin ? 'A' : 'P';
    }

    function setChips(buttons) {
        S.chips = buttons && buttons.length ? buttons : (S.modeAdmin ? [KEMBALI] : S.menu);
        $('primaChips').innerHTML = S.chips.map((b, i) => `<button type="button" class="pr-chip" data-i="${i}">${esc(b.label)}</button>`).join('');
    }

    function terapkan(d) {
        if (d.reply) tambah('prima', d.reply); else hapusMengetik();
        setMode(!!d.mode_admin);
        if ((d.buttons || []).some((b) => b.payload.startsWith('menu:')) && !d.mode_admin && d.buttons.length >= 3) S.menu = d.buttons;
        setChips(d.buttons);
    }

    // ---------- aksi ----------
    async function jalankan(teksTampil, kerja) {
        if (S.sibuk) return;
        S.sibuk = true; sendBtn.disabled = true;
        if (teksTampil) tambah('me', teksTampil);
        mengetik();
        try { terapkan(await kerja()); }
        catch (e) { hapusMengetik(); tambah('err', e.message); }
        finally { S.sibuk = false; sendBtn.disabled = false; }
    }

    function kirimTeks(teks, intentPaksa = null, tampil = null) {
        teks = String(teks || '').trim();
        if (!teks) return;
        if (!intentPaksa) S.lastText = teks;
        return jalankan(tampil ?? teks, () => api('POST', '/chat', intentPaksa ? { text: teks, intent_paksa: intentPaksa } : { text: teks }));
    }

    function tekanTombol(b) {
        const p = b.payload;
        if (p.startsWith('url:')) { window.open(p.slice(4), '_blank', 'noopener'); return; }
        if (p.startsWith('intent:')) { if (S.lastText) kirimTeks(S.lastText, p.slice(7), b.label); return; }
        if (p === 'admin:kembali') { jalankan(b.label, () => api('POST', '/kembali')); return; }
        if (p.startsWith('menu:')) jalankan(b.label, () => api('POST', '/menu', { pilihan: p.slice(5) }));
    }

    async function muatAwal() {
        if (S.loaded) return;
        if (S.loading) return S.loading;
        mengetik();
        S.loading = (async () => {
            try {
                const d = await api('POST', '/buka');
                hapusMengetik();
                S.terakhir = d.terakhir || 0; S.sebelum = d.sebelum; S.ada = d.ada_lebih_lama;
                S.menu = d.menu || [];
                log.innerHTML = riwayatHtml(d.pesan || []);
                tombolLebihLama();
                setMode(!!d.mode_admin);
                if (d.sapaan) { if ((d.pesan || []).length) log.insertAdjacentHTML('beforeend', '<div class="pr-day">Sekarang</div>'); tambah('prima', d.sapaan.reply); setChips(d.sapaan.buttons); }
                else setChips([]);
                log.scrollTop = log.scrollHeight;
                S.loaded = true;
            } catch (e) {
                hapusMengetik();
                tambah('err', e.message);
                $('primaChips').innerHTML = '<button type="button" class="pr-chip" id="primaRetry">Coba lagi</button>';
            } finally { S.loading = null; }
        })();
        return S.loading;
    }

    async function muatLebihLama(btn) {
        btn.disabled = true;
        try {
            const d = await api('GET', '/riwayat?sebelum=' + encodeURIComponent(S.sebelum));
            const tinggi = log.scrollHeight;
            btn.remove();
            log.insertAdjacentHTML('afterbegin', riwayatHtml(d.pesan || []));
            S.sebelum = d.sebelum; S.ada = d.ada_lebih_lama;
            tombolLebihLama();
            log.scrollTop = log.scrollHeight - tinggi;
        } catch (e) { btn.disabled = false; }
    }

    async function cekPesanBaru() {
        if (!S.loaded || document.hidden) return;
        try {
            const d = await api('GET', '/pesan-baru?setelah=' + S.terakhir);
            for (const p of d.pesan) {
                tambah(p.dari, p.teks);
                // pesan Prima di sini = admin menandai percakapan selesai, jadi kembali ke mode Prima
                if (p.dari === 'prima') { setMode(false); setChips([]); }
            }
            S.terakhir = Math.max(S.terakhir, d.terakhir || 0);
        } catch (e) { /* dicoba lagi 10 detik kemudian */ }
    }

    async function buka(pertanyaan = null) {
        S.open = true;
        panel.hidden = false;
        fab.hidden = true;
        fab.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        sembunyikanTeaser();
        clearInterval(S.poll);
        S.poll = setInterval(cekPesanBaru, 10000);
        await muatAwal();
        if (pertanyaan && S.loaded) await kirimTeks(pertanyaan);
        input.focus();
    }

    function tutup() {
        S.open = false;
        panel.hidden = true;
        fab.hidden = false;
        fab.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        clearInterval(S.poll);
        fab.focus();
    }

    // ---------- sapaan kecil (masa aktif hampir habis) ----------
    const teaser = $('primaTeaser');
    function sembunyikanTeaser() { if (teaser) { teaser.hidden = true; try { sessionStorage.setItem('primaTeaserTutup', '1'); } catch (e) {} } }
    if (teaser) {
        let tutupSebelumnya = false;
        try { tutupSebelumnya = sessionStorage.getItem('primaTeaserTutup') === '1'; } catch (e) {}
        teaser.hidden = tutupSebelumnya;
        $('primaTeaserText').addEventListener('click', () => buka(TANYA_PERPANJANG));
        $('primaTeaserClose').addEventListener('click', sembunyikanTeaser);
    }

    // ---------- event ----------
    fab.addEventListener('click', () => (S.open ? tutup() : buka()));
    if (closeBtn) closeBtn.addEventListener('click', tutup);
    $('primaForm').addEventListener('submit', (ev) => { ev.preventDefault(); const t = input.value; if (!t.trim() || S.sibuk) return; input.value = ''; kirimTeks(t); });
    $('primaChips').addEventListener('click', (ev) => {
        const b = ev.target.closest('button'); if (!b) return;
        if (b.id === 'primaRetry') { log.innerHTML = ''; muatAwal(); return; }
        const tombol = S.chips[+b.dataset.i]; if (tombol) tekanTombol(tombol);
    });
    log.addEventListener('click', (ev) => { if (ev.target.id === 'primaOlder') muatLebihLama(ev.target); });
    panel.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') tutup(); });

    // Tombol lain di halaman bisa membuka Prima: <button data-buka-prima="pertanyaan">
    document.querySelectorAll('[data-buka-prima]').forEach((el) => el.addEventListener('click', (ev) => { ev.preventDefault(); buka(el.dataset.bukaPrima || null); }));
    window.bukaPrima = buka;
})();
</script>
@endpush
