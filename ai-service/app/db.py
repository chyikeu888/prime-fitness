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
)
"""


def _koneksi():
    con = sqlite3.connect(config.DB_PATH)
    con.row_factory = sqlite3.Row
    return con


def siapkan():
    with _koneksi() as con:
        con.execute(SKEMA)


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
