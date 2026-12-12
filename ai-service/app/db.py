"""Log percakapan, data member dari web, tiket admin, dan mode admin (SQLite)."""
import sqlite3
from datetime import datetime, timedelta

from . import config

SKEMA = """
CREATE TABLE IF NOT EXISTS log_percakapan (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    waktu TEXT NOT NULL,
    user_id TEXT NOT NULL,
    pesan TEXT NOT NULL,
    intent TEXT,
    confidence REAL,
    balasan TEXT,
    action TEXT,
    sumber TEXT,
    durasi_ms INTEGER
);
-- Tiket admin. log_id = baris log_percakapan pesan pertama. Status Baru / Selesai.
CREATE TABLE IF NOT EXISTS tindak_lanjut (
    log_id INTEGER PRIMARY KEY,
    user_id TEXT NOT NULL,
    admin_msg_id INTEGER,
    status TEXT NOT NULL DEFAULT 'Baru',
    balasan_admin TEXT,
    waktu_selesai TEXT
);
-- Mode admin per member. tiket_id kosong = menunggu pesan pertama (setelah tombol Chat Admin).
CREATE TABLE IF NOT EXISTS sesi_admin (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id TEXT NOT NULL,
    tiket_id INTEGER,
    mulai TEXT NOT NULL,
    terakhir_aktif TEXT NOT NULL,
    aktif INTEGER NOT NULL DEFAULT 1
);
-- Data member yang dikirim web di setiap request (sumber: Google Sheet gym yang disinkron web).
CREATE TABLE IF NOT EXISTS member_web (
    user_id TEXT PRIMARY KEY,
    nama TEXT NOT NULL,
    no_member TEXT,
    no_hp TEXT,
    berakhir TEXT,
    status_web TEXT,
    diperbarui TEXT NOT NULL
);
-- Nama dari akun chat (first_name, nama lengkap), untuk sapaan dan daftar chat admin.
CREATE TABLE IF NOT EXISTS profil_pengguna (
    user_id TEXT PRIMARY KEY,
    first_name TEXT,
    nama_lengkap TEXT,
    username TEXT,
    diperbarui TEXT NOT NULL
);
-- Halaman Chat admin (web): template balasan cepat, jawaban "Ajari Prima", dan tindakan Peluang.
CREATE TABLE IF NOT EXISTS template_balasan (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    judul TEXT NOT NULL,
    isi TEXT NOT NULL,
    dibuat TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS jawaban_admin (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    kunci TEXT,
    pertanyaan TEXT NOT NULL,
    jawaban TEXT NOT NULL,
    dibuat TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS pertanyaan_diabaikan (
    kunci TEXT PRIMARY KEY,
    waktu TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS peluang_tindakan (
    user_id TEXT NOT NULL,
    jenis TEXT NOT NULL,
    aksi TEXT NOT NULL,
    waktu TEXT NOT NULL
);
"""

# Kolom log tambahan (ditambahkan dengan ALTER TABLE bila belum ada; data lama tetap)
KOLOM_LOG_BARU = {
    "intent_model": "TEXT",      # tebakan model (intent final ada di kolom intent)
    "rute": "TEXT",              # langsung / klarifikasi / gemini_ragu / cadangan / admin
    "pilihan_tombol": "TEXT",    # intent yang dipilih member lewat tombol klarifikasi
    "gemini_relevan": "INTEGER", # 1 / 0 / NULL (Gemini tidak dipanggil)
    "tawarkan_admin": "INTEGER", # 1 = Prima belum punya infonya (bahan "Ajari Prima")
}
# Kolom profil tambahan
KOLOM_PROFIL_BARU = {
    "no_hp": "TEXT",  # disiapkan untuk nomor WhatsApp calon member; saat ini tidak dipakai web
}
# Kolom tiket tambahan
KOLOM_TIKET_BARU = {
    "asal": "TEXT",         # model / tombol / pengingat
    "waktu_balas": "TEXT",  # balasan admin pertama (untuk rata-rata waktu balas)
}


def _koneksi():
    con = sqlite3.connect(config.DB_PATH)
    con.row_factory = sqlite3.Row
    return con


def _sekarang() -> datetime:
    return datetime.now()


def _iso(t: datetime) -> str:
    return t.isoformat(timespec="seconds")


def siapkan():
    with _koneksi() as con:
        con.executescript(SKEMA)
        ada = {r["name"] for r in con.execute("PRAGMA table_info(log_percakapan)")}
        for nama, tipe in KOLOM_LOG_BARU.items():
            if nama not in ada:
                con.execute(f"ALTER TABLE log_percakapan ADD COLUMN {nama} {tipe}")
        ada = {r["name"] for r in con.execute("PRAGMA table_info(tindak_lanjut)")}
        for nama, tipe in KOLOM_TIKET_BARU.items():
            if nama not in ada:
                con.execute(f"ALTER TABLE tindak_lanjut ADD COLUMN {nama} {tipe}")
        ada = {r["name"] for r in con.execute("PRAGMA table_info(profil_pengguna)")}
        for nama, tipe in KOLOM_PROFIL_BARU.items():
            if nama not in ada:
                con.execute(f"ALTER TABLE profil_pengguna ADD COLUMN {nama} {tipe}")


# ---------- log ----------

def catat(user_id, pesan, intent, confidence, balasan, action, sumber, durasi_ms,
          intent_model=None, rute=None, pilihan_tombol=None, gemini_relevan=None, tawarkan_admin=None) -> int:
    """Simpan satu baris log, kembalikan id-nya."""
    with _koneksi() as con:
        cur = con.execute(
            "INSERT INTO log_percakapan (waktu, user_id, pesan, intent, confidence, balasan, action, sumber,"
            " durasi_ms, intent_model, rute, pilihan_tombol, gemini_relevan, tawarkan_admin)"
            " VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            (_iso(_sekarang()), user_id, pesan, intent, confidence, balasan, action, sumber, durasi_ms,
             intent_model, rute, pilihan_tombol,
             None if gemini_relevan is None else int(bool(gemini_relevan)),
             1 if tawarkan_admin else None),
        )
        return cur.lastrowid


def terbaru(n=20):
    with _koneksi() as con:
        rows = con.execute("SELECT * FROM log_percakapan ORDER BY id DESC LIMIT ?", (n,)).fetchall()
    return [dict(r) for r in rows]


def pernah_chat(user_id) -> bool:
    with _koneksi() as con:
        return con.execute("SELECT 1 FROM log_percakapan WHERE user_id=? LIMIT 1", (user_id,)).fetchone() is not None


# ---------- profil ----------

def profil(user_id) -> dict:
    with _koneksi() as con:
        r = con.execute("SELECT * FROM profil_pengguna WHERE user_id=?", (user_id,)).fetchone()
    return dict(r) if r else {}


def simpan_profil(user_id, first_name=None, nama_lengkap=None, username=None, no_hp=None) -> bool:
    """Perbarui profil (nilai kosong tidak menimpa yang lama). True bila user ini baru pertama kali."""
    with _koneksi() as con:
        baru = con.execute("SELECT 1 FROM profil_pengguna WHERE user_id=?", (user_id,)).fetchone() is None
        con.execute(
            "INSERT INTO profil_pengguna (user_id, first_name, nama_lengkap, username, no_hp, diperbarui)"
            " VALUES (?,?,?,?,?,?)"
            " ON CONFLICT(user_id) DO UPDATE SET first_name=COALESCE(excluded.first_name, first_name),"
            " nama_lengkap=COALESCE(excluded.nama_lengkap, nama_lengkap),"
            " username=COALESCE(excluded.username, username), no_hp=COALESCE(excluded.no_hp, no_hp),"
            " diperbarui=excluded.diperbarui",
            (user_id, first_name, nama_lengkap, username, no_hp, _iso(_sekarang())))
    return baru


# ---------- member dari web ----------

def simpan_member_web(user_id, nama, no_member=None, no_hp=None, berakhir=None, status_web=None):
    with _koneksi() as con:
        con.execute("INSERT OR REPLACE INTO member_web VALUES (?,?,?,?,?,?,?)",
                    (user_id, nama, no_member, no_hp, berakhir, status_web, _iso(_sekarang())))


def hapus_member_web(user_id):
    """Web mengirim member=null eksplisit: akun ini bukan (lagi) member."""
    with _koneksi() as con:
        con.execute("DELETE FROM member_web WHERE user_id=?", (user_id,))


def member_web(user_id):
    with _koneksi() as con:
        r = con.execute("SELECT * FROM member_web WHERE user_id=?", (user_id,)).fetchone()
    return dict(r) if r else None


def semua_member_web():
    with _koneksi() as con:
        return [dict(r) for r in con.execute("SELECT * FROM member_web ORDER BY user_id")]


# ---------- tiket admin ----------

def buat_tiket(log_id, user_id, asal=None):
    with _koneksi() as con:
        con.execute("INSERT OR IGNORE INTO tindak_lanjut (log_id, user_id, asal) VALUES (?,?,?)",
                    (log_id, user_id, asal))


def tiket(tiket_id):
    with _koneksi() as con:
        r = con.execute("SELECT t.*, l.pesan, l.intent FROM tindak_lanjut t JOIN log_percakapan l"
                        " ON l.id = t.log_id WHERE t.log_id=?", (tiket_id,)).fetchone()
    return dict(r) if r else None


def tambah_balasan_admin(tiket_id, balasan):
    with _koneksi() as con:
        con.execute("UPDATE tindak_lanjut SET balasan_admin = CASE WHEN balasan_admin IS NULL THEN ?"
                    " ELSE balasan_admin || char(10) || ? END, waktu_balas=COALESCE(waktu_balas, ?)"
                    " WHERE log_id=?", (balasan, balasan, _iso(_sekarang()), tiket_id))


def selesaikan_tiket(tiket_id):
    with _koneksi() as con:
        con.execute("UPDATE tindak_lanjut SET status='Selesai', waktu_selesai=COALESCE(waktu_selesai, ?)"
                    " WHERE log_id=?", (_iso(_sekarang()), tiket_id))


def daftar_tindak_lanjut(status=None):
    q = ("SELECT t.log_id, l.waktu, t.user_id, l.intent, l.pesan, t.status, t.balasan_admin, t.waktu_selesai"
         " FROM tindak_lanjut t JOIN log_percakapan l ON l.id = t.log_id")
    with _koneksi() as con:
        rows = con.execute(q + (" WHERE t.status=?" if status else "") + " ORDER BY l.id DESC",
                           (status,) if status else ()).fetchall()
    return [dict(r) for r in rows]


# ---------- mode admin ----------

def sesi_aktif(user_id):
    """Sesi admin yang masih aktif. Sesi yang diam lebih dari batas diakhiri di sini (diam-diam)."""
    batas = _sekarang() - timedelta(hours=config.BATAS_DIAM_ADMIN_JAM)
    with _koneksi() as con:
        con.execute("UPDATE sesi_admin SET aktif=0 WHERE user_id=? AND aktif=1 AND terakhir_aktif < ?",
                    (user_id, _iso(batas)))
        r = con.execute("SELECT * FROM sesi_admin WHERE user_id=? AND aktif=1 ORDER BY id DESC LIMIT 1",
                        (user_id,)).fetchone()
    return dict(r) if r else None


def mulai_sesi(user_id, tiket_id=None) -> dict:
    """Aktifkan mode admin. Sesi aktif sebelumnya milik user ini ditutup dulu."""
    t = _iso(_sekarang())
    with _koneksi() as con:
        con.execute("UPDATE sesi_admin SET aktif=0 WHERE user_id=? AND aktif=1", (user_id,))
        cur = con.execute("INSERT INTO sesi_admin (user_id, tiket_id, mulai, terakhir_aktif) VALUES (?,?,?,?)",
                          (user_id, tiket_id, t, t))
        r = con.execute("SELECT * FROM sesi_admin WHERE id=?", (cur.lastrowid,)).fetchone()
    return dict(r)


def segarkan_sesi(sesi_id, tiket_id=None):
    with _koneksi() as con:
        con.execute("UPDATE sesi_admin SET terakhir_aktif=?, tiket_id=COALESCE(tiket_id, ?) WHERE id=?",
                    (_iso(_sekarang()), tiket_id, sesi_id))


def segarkan_sesi_tiket(tiket_id):
    """Balasan admin ikut menyegarkan sesi yang masih aktif untuk tiket ini."""
    with _koneksi() as con:
        con.execute("UPDATE sesi_admin SET terakhir_aktif=? WHERE tiket_id=? AND aktif=1",
                    (_iso(_sekarang()), tiket_id))


def akhiri_sesi(user_id) -> dict | None:
    """Tutup sesi aktif user ini. Mengembalikan sesi yang ditutup (atau None)."""
    s = sesi_aktif(user_id)
    with _koneksi() as con:
        con.execute("UPDATE sesi_admin SET aktif=0 WHERE user_id=? AND aktif=1", (user_id,))
    return s
