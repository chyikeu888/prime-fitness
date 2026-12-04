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
    with _koneksi() as con:
        con.execute(
            "INSERT INTO log_percakapan (waktu, user_id, pesan, intent, confidence, balasan, action, sumber, durasi_ms)"
            " VALUES (?,?,?,?,?,?,?,?,?)",
            (datetime.now().isoformat(timespec="seconds"), user_id, pesan, intent,
             confidence, balasan, action, sumber, durasi_ms),
        )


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
