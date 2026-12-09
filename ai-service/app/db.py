"""Log percakapan, akun terhubung, pengingat, tiket admin, dan mode admin (SQLite)."""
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
CREATE TABLE IF NOT EXISTS akun_terhubung (
    user_id TEXT PRIMARY KEY,
    no_hp TEXT NOT NULL,
    waktu TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS pengingat_terkirim (
    user_id TEXT NOT NULL,
    jenis TEXT NOT NULL,
    berakhir TEXT NOT NULL,
    waktu TEXT NOT NULL,
    PRIMARY KEY (user_id, jenis, berakhir)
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
-- Setiap pesan bot di chat admin (K1, K2) yang bisa di-reply admin, dipetakan ke tiketnya.
CREATE TABLE IF NOT EXISTS pesan_admin (
    admin_msg_id INTEGER PRIMARY KEY,
    tiket_id INTEGER NOT NULL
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
-- message_id pesan pengingat yang terkirim, supaya reply member atasnya diteruskan ke admin.
CREATE TABLE IF NOT EXISTS pesan_pengingat (
    user_id TEXT NOT NULL,
    message_id INTEGER NOT NULL,
    jenis TEXT NOT NULL,
    waktu TEXT NOT NULL,
    PRIMARY KEY (user_id, message_id)
);
-- Nama dari kanal chat (first_name, nama lengkap, username), untuk sapaan dan notifikasi admin.
CREATE TABLE IF NOT EXISTS profil_pengguna (
    user_id TEXT PRIMARY KEY,
    first_name TEXT,
    nama_lengkap TEXT,
    username TEXT,
    diperbarui TEXT NOT NULL
);
"""

# Kolom log tambahan (ditambahkan dengan ALTER TABLE bila belum ada; data lama tetap)
KOLOM_LOG_BARU = {
    "intent_model": "TEXT",      # tebakan model (intent final ada di kolom intent)
    "rute": "TEXT",              # langsung / klarifikasi / gemini_ragu / cadangan / admin
    "pilihan_tombol": "TEXT",    # intent yang dipilih member lewat tombol klarifikasi
    "gemini_relevan": "INTEGER", # 1 / 0 / NULL (Gemini tidak dipanggil)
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


# ---------- log ----------

def catat(user_id, pesan, intent, confidence, balasan, action, sumber, durasi_ms,
          intent_model=None, rute=None, pilihan_tombol=None, gemini_relevan=None) -> int:
    """Simpan satu baris log, kembalikan id-nya."""
    with _koneksi() as con:
        cur = con.execute(
            "INSERT INTO log_percakapan (waktu, user_id, pesan, intent, confidence, balasan, action, sumber,"
            " durasi_ms, intent_model, rute, pilihan_tombol, gemini_relevan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
            (_iso(_sekarang()), user_id, pesan, intent, confidence, balasan, action, sumber, durasi_ms,
             intent_model, rute, pilihan_tombol,
             None if gemini_relevan is None else int(bool(gemini_relevan))),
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


def simpan_profil(user_id, first_name=None, nama_lengkap=None, username=None) -> bool:
    """Perbarui profil (nilai kosong tidak menimpa yang lama). True bila user ini baru pertama kali."""
    with _koneksi() as con:
        baru = con.execute("SELECT 1 FROM profil_pengguna WHERE user_id=?", (user_id,)).fetchone() is None
        con.execute(
            "INSERT INTO profil_pengguna (user_id, first_name, nama_lengkap, username, diperbarui) VALUES (?,?,?,?,?)"
            " ON CONFLICT(user_id) DO UPDATE SET first_name=COALESCE(excluded.first_name, first_name),"
            " nama_lengkap=COALESCE(excluded.nama_lengkap, nama_lengkap),"
            " username=COALESCE(excluded.username, username), diperbarui=excluded.diperbarui",
            (user_id, first_name, nama_lengkap, username, _iso(_sekarang())))
    return baru


# ---------- akun terhubung ----------

def simpan_akun(user_id, no_hp):
    with _koneksi() as con:
        con.execute("INSERT OR REPLACE INTO akun_terhubung (user_id, no_hp, waktu) VALUES (?,?,?)",
                    (user_id, no_hp, _iso(_sekarang())))


def no_hp_akun(user_id):
    with _koneksi() as con:
        r = con.execute("SELECT no_hp FROM akun_terhubung WHERE user_id = ?", (user_id,)).fetchone()
    return r["no_hp"] if r else None


def semua_akun():
    with _koneksi() as con:
        return [(r["user_id"], r["no_hp"]) for r in con.execute("SELECT user_id, no_hp FROM akun_terhubung")]


# ---------- pengingat ----------

def pengingat_sudah(user_id, jenis, berakhir):
    with _koneksi() as con:
        return con.execute("SELECT 1 FROM pengingat_terkirim WHERE user_id=? AND jenis=? AND berakhir=?",
                           (user_id, jenis, berakhir)).fetchone() is not None


def catat_pengingat(user_id, jenis, berakhir):
    with _koneksi() as con:
        con.execute("INSERT OR IGNORE INTO pengingat_terkirim VALUES (?,?,?,?)",
                    (user_id, jenis, berakhir, _iso(_sekarang())))


def simpan_pesan_pengingat(user_id, message_id, jenis):
    with _koneksi() as con:
        con.execute("INSERT OR REPLACE INTO pesan_pengingat VALUES (?,?,?,?)",
                    (user_id, message_id, jenis, _iso(_sekarang())))


def adalah_pesan_pengingat(user_id, message_id) -> bool:
    with _koneksi() as con:
        return con.execute("SELECT 1 FROM pesan_pengingat WHERE user_id=? AND message_id=?",
                           (user_id, message_id)).fetchone() is not None


# ---------- tiket admin ----------

def buat_tiket(log_id, user_id):
    with _koneksi() as con:
        con.execute("INSERT OR IGNORE INTO tindak_lanjut (log_id, user_id) VALUES (?,?)", (log_id, user_id))


def simpan_pesan_admin(tiket_id, admin_msg_id) -> bool:
    """Catat id pesan bot di chat admin (K1/K2) supaya reply admin bisa dikembalikan ke member."""
    with _koneksi() as con:
        if con.execute("SELECT 1 FROM tindak_lanjut WHERE log_id=?", (tiket_id,)).fetchone() is None:
            return False
        con.execute("INSERT OR REPLACE INTO pesan_admin (admin_msg_id, tiket_id) VALUES (?,?)",
                    (admin_msg_id, tiket_id))
        con.execute("UPDATE tindak_lanjut SET admin_msg_id=COALESCE(admin_msg_id, ?) WHERE log_id=?",
                    (admin_msg_id, tiket_id))
        return True


def tiket(tiket_id):
    with _koneksi() as con:
        r = con.execute("SELECT t.*, l.pesan, l.intent FROM tindak_lanjut t JOIN log_percakapan l"
                        " ON l.id = t.log_id WHERE t.log_id=?", (tiket_id,)).fetchone()
    return dict(r) if r else None


def tiket_dari_pesan_admin(admin_msg_id):
    with _koneksi() as con:
        r = con.execute("SELECT tiket_id FROM pesan_admin WHERE admin_msg_id=?", (admin_msg_id,)).fetchone()
        if r is None:  # data lama: hanya tersimpan di tindak_lanjut.admin_msg_id
            r = con.execute("SELECT log_id AS tiket_id FROM tindak_lanjut WHERE admin_msg_id=?",
                            (admin_msg_id,)).fetchone()
    return tiket(r["tiket_id"]) if r else None


def tambah_balasan_admin(tiket_id, balasan):
    with _koneksi() as con:
        con.execute("UPDATE tindak_lanjut SET balasan_admin = CASE WHEN balasan_admin IS NULL THEN ?"
                    " ELSE balasan_admin || char(10) || ? END WHERE log_id=?", (balasan, balasan, tiket_id))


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
