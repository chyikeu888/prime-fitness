"""Log percakapan ke SQLite (bahan dashboard & evaluasi)."""
import sqlite3
from datetime import datetime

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
-- Status tindak lanjut pesan handoff_admin (keluhan / minta admin). Tanpa baris = status Baru.
CREATE TABLE IF NOT EXISTS tindak_lanjut (
    log_id INTEGER PRIMARY KEY,          -- id baris log_percakapan yang di-handoff
    user_id TEXT NOT NULL,
    admin_msg_id INTEGER,                -- id pesan notifikasi 🔔 di chat admin Telegram
    status TEXT NOT NULL DEFAULT 'Baru', -- Baru / Selesai
    balasan_admin TEXT,
    waktu_selesai TEXT
)
"""


def _koneksi():
    con = sqlite3.connect(config.DB_PATH)
    con.row_factory = sqlite3.Row
    return con


def siapkan():
    with _koneksi() as con:
        con.executescript(SKEMA)


def catat(user_id, pesan, intent, confidence, balasan, action, sumber, durasi_ms):
    """Simpan satu baris log, kembalikan id-nya."""
    with _koneksi() as con:
        cur = con.execute(
            "INSERT INTO log_percakapan (waktu, user_id, pesan, intent, confidence, balasan, action, sumber, durasi_ms)"
            " VALUES (?,?,?,?,?,?,?,?,?)",
            (datetime.now().isoformat(timespec="seconds"), user_id, pesan, intent,
             confidence, balasan, action, sumber, durasi_ms),
        )
        if action == "handoff_admin":
            con.execute("INSERT INTO tindak_lanjut (log_id, user_id) VALUES (?,?)", (cur.lastrowid, user_id))
        return cur.lastrowid


def terbaru(n=20):
    with _koneksi() as con:
        rows = con.execute("SELECT * FROM log_percakapan ORDER BY id DESC LIMIT ?", (n,)).fetchall()
    return [dict(r) for r in rows]


def simpan_akun(user_id, no_hp):
    with _koneksi() as con:
        con.execute("INSERT OR REPLACE INTO akun_terhubung (user_id, no_hp, waktu) VALUES (?,?,?)",
                    (user_id, no_hp, datetime.now().isoformat(timespec="seconds")))


def no_hp_akun(user_id):
    with _koneksi() as con:
        r = con.execute("SELECT no_hp FROM akun_terhubung WHERE user_id = ?", (user_id,)).fetchone()
    return r["no_hp"] if r else None


def semua_akun():
    with _koneksi() as con:
        return [(r["user_id"], r["no_hp"]) for r in con.execute("SELECT user_id, no_hp FROM akun_terhubung")]


def pengingat_sudah(user_id, jenis, berakhir):
    with _koneksi() as con:
        return con.execute("SELECT 1 FROM pengingat_terkirim WHERE user_id=? AND jenis=? AND berakhir=?",
                           (user_id, jenis, berakhir)).fetchone() is not None


def catat_pengingat(user_id, jenis, berakhir):
    with _koneksi() as con:
        con.execute("INSERT OR IGNORE INTO pengingat_terkirim VALUES (?,?,?,?)",
                    (user_id, jenis, berakhir, datetime.now().isoformat(timespec="seconds")))


def _sekarang():
    return datetime.now().isoformat(timespec="seconds")


def simpan_notif_admin(log_id, admin_msg_id):
    with _koneksi() as con:
        return con.execute("UPDATE tindak_lanjut SET admin_msg_id=? WHERE log_id=?",
                           (admin_msg_id, log_id)).rowcount > 0


def tiket_dari_notif(admin_msg_id):
    with _koneksi() as con:
        r = con.execute("SELECT t.*, l.pesan, l.intent FROM tindak_lanjut t JOIN log_percakapan l"
                        " ON l.id = t.log_id WHERE t.admin_msg_id=?", (admin_msg_id,)).fetchone()
    return dict(r) if r else None


def selesaikan(log_id, balasan=None):
    """Tandai Selesai. Balasan admin (kalau ada) disimpan; balasan berikutnya ditambahkan."""
    with _koneksi() as con:
        con.execute("UPDATE tindak_lanjut SET status='Selesai', waktu_selesai=COALESCE(waktu_selesai, ?),"
                    " balasan_admin = CASE WHEN ? IS NULL THEN balasan_admin"
                    " WHEN balasan_admin IS NULL THEN ? ELSE balasan_admin || char(10) || ? END"
                    " WHERE log_id=?", (_sekarang(), balasan, balasan, balasan, log_id))


def daftar_tindak_lanjut(status=None):
    q = ("SELECT t.log_id, l.waktu, t.user_id, l.intent, l.pesan, t.status, t.balasan_admin, t.waktu_selesai"
         " FROM tindak_lanjut t JOIN log_percakapan l ON l.id = t.log_id")
    with _koneksi() as con:
        rows = con.execute(q + (" WHERE t.status=?" if status else "") + " ORDER BY l.id DESC",
                           (status,) if status else ()).fetchall()
    return [dict(r) for r in rows]
