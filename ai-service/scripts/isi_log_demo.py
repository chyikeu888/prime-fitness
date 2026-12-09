"""Mengisi log dengan percakapan SIMULASI supaya dashboard bisa didemokan.

Baris demo ditandai user_id 'demo:...' dan bisa disembunyikan di dashboard.
Intent ditebak model asli; Gemini TIDAK dipanggil (hemat kuota), jadi kolom balasan berisi penanda.
Jalankan dari folder ai-service:   python scripts/isi_log_demo.py
Hapus data demo:                   python scripts/isi_log_demo.py --hapus
"""
import random
import sqlite3
import sys
from datetime import datetime, timedelta
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))
from app import config, db, intent  # noqa: E402

PESAN = [
    "gym buka jam berapa kak?", "hari minggu buka ga?", "pas lebaran tutup ya min?", "jam tutupnya jam berapa",
    "harga member sebulan berapa?", "ada paket 3 bulan?", "harga pelajar berapa kak", "bayarnya bisa transfer?",
    "ada personal trainer ga?", "coach donni bisa program fat loss?", "harga pt 12 sesi berapa",
    "ada loker ga kak", "parkir motor ada?", "ada area boxing?", "boleh pakai sandal ga di dalam",
    "mau daftar member dong", "cara daftar gimana kak", "aku mau perpanjang", "perpanjang 3 bulan bisa?",
    "member aku sampai kapan?", "masa aktif member saya cek dong",
    "treadmill nya rusak kak", "ac panas banget", "udah transfer tapi belum aktif", "lokernya ga bisa dikunci",
    "mau ngobrol sama admin", "bisa minta nomor admin?",
    "makanan buat bulking apa aja", "berapa kali latihan seminggu", "cara turunin berat badan",
    "halo kak", "makasih ya min", "oke siap", "siapa presiden indonesia", "obat sakit kepala apa ya",
    "membership", "info dong",
]
SUMBER = {"informasi_gym": "gemini", "informasi_kebugaran": "gemini", "periksa_status_membership": "sistem",
          "butuh_admin": "template", "sapaan": "template", "luar_konteks": "template"}
ACTION = {"butuh_admin": "handoff_admin", "luar_konteks": "rejected"}

db.siapkan()
if "--hapus" in sys.argv:
    with sqlite3.connect(config.DB_PATH) as con:
        n = con.execute("DELETE FROM log_percakapan WHERE user_id LIKE 'demo:%'").rowcount
    print(f"{n} baris demo dihapus.")
    sys.exit()

if not intent.muat_model():
    sys.exit(f"Model gagal dimuat: {intent.error_muat()}")
random.seed(7)
sekarang = datetime.now()
n = 0
for hari in range(14, -1, -1):
    for _ in range(random.randint(4, 12)):
        teks = random.choice(PESAN)
        t = intent.tebak(teks)
        it = t["intent"]
        sumber = SUMBER.get(it, "template")
        if sumber == "gemini" and random.random() < 0.08:
            sumber = "cadangan"
        action = "clarify" if not t["is_confident"] else ACTION.get(it, "answered")
        rute = "langsung" if t["is_confident"] else "klarifikasi"
        durasi = random.randint(2200, 6500) if sumber == "gemini" else random.randint(1, 40)
        waktu = sekarang - timedelta(days=hari, hours=random.randint(0, 12), minutes=random.randint(0, 59))
        with sqlite3.connect(config.DB_PATH) as con:
            cur = con.execute(
                "INSERT INTO log_percakapan (waktu,user_id,pesan,intent,confidence,balasan,action,sumber,durasi_ms,"
                "intent_model,rute) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                (waktu.isoformat(timespec="seconds"), f"demo:{random.randint(1, 25)}", teks, it,
                 t["confidence"], "[simulasi]", action, sumber, durasi, it, rute))
            if action == "handoff_admin":
                con.execute("INSERT INTO tindak_lanjut (log_id, user_id) VALUES (?,?)", (cur.lastrowid, "demo"))
        n += 1
print(f"{n} baris demo ditambahkan ke {config.DB_PATH}. Hapus dengan --hapus.")
