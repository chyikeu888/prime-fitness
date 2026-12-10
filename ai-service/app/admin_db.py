"""Query untuk halaman Chat admin (web). Tabel dibuat oleh db.siapkan()."""
from datetime import datetime, timedelta

from .db import _iso, _koneksi, _sekarang

TEMPLATE_BAWAAN = [
    ("Sedang kami cek", "Baik Kak, terima kasih infonya. Kami cek dulu ya, nanti kami kabari secepatnya."),
    ("Minta maaf", "Mohon maaf atas ketidaknyamanannya, Kak. Masukan Kakak kami terima dan segera kami tindak lanjuti."),
    ("Sudah ditangani", "Kak, masalahnya sudah kami tangani. Terima kasih sudah memberi tahu kami 🙏"),
    ("Info perpanjang", "Untuk perpanjang membership, Kakak bisa langsung ke meja admin saat datang latihan, "
                        "atau balas chat ini supaya kami bantu siapkan."),
]

# Baris log yang ditulis admin (bukan member, bukan Prima)
AKSI_ADMIN = ("admin_reply", "admin_kirim")
# Pesan sistem untuk member yang bukan jawaban atas pesan member (mis. kabar percakapan admin selesai)
AKSI_SISTEM = ("reminder", "admin_selesai")
# Yang diambil widget web member lewat /chat/pesan-baru
AKSI_KE_MEMBER = AKSI_ADMIN + ("admin_selesai",)
BUKAN_PESAN_MEMBER = AKSI_ADMIN + AKSI_SISTEM


# ---------- log & tiket ----------

def log_user(user_id, sebelum=None, limit=30):
    """Baris log user ini, terbaru dulu. sebelum = id log (untuk 'Muat chat lebih lama')."""
    q = "SELECT * FROM log_percakapan WHERE user_id=?"
    arg = [user_id]
    if sebelum:
        q += " AND id < ?"
        arg.append(sebelum)
    with _koneksi() as con:
        rows = con.execute(q + " ORDER BY id DESC LIMIT ?", (*arg, limit)).fetchall()
    return [dict(r) for r in rows]


def log_admin_setelah(user_id, setelah_id):
    with _koneksi() as con:
        rows = con.execute(
            f"SELECT * FROM log_percakapan WHERE user_id=? AND id > ? AND action IN {AKSI_KE_MEMBER} ORDER BY id",
            (user_id, setelah_id)).fetchall()
    return [dict(r) for r in rows]


def tiket_lengkap(status=None):
    q = ("SELECT t.*, l.waktu, l.pesan, l.intent FROM tindak_lanjut t JOIN log_percakapan l ON l.id = t.log_id")
    with _koneksi() as con:
        rows = con.execute(q + (" WHERE t.status=?" if status else "") + " ORDER BY l.id DESC",
                           (status,) if status else ()).fetchall()
    return [dict(r) for r in rows]


def pesan_tiket(user_id, tiket_id):
    """Baris log sejak tiket dibuka: pesan member ke admin dan balasan admin."""
    with _koneksi() as con:
        rows = con.execute(
            "SELECT * FROM log_percakapan WHERE user_id=? AND id >= ? AND"
            f" (action IN ('handoff_admin','teruskan_admin') OR action IN {AKSI_ADMIN}) ORDER BY id",
            (user_id, tiket_id)).fetchall()
    return [dict(r) for r in rows]


def log_periode(mulai: datetime):
    with _koneksi() as con:
        rows = con.execute("SELECT * FROM log_percakapan WHERE waktu >= ? ORDER BY id", (_iso(mulai),)).fetchall()
    return [dict(r) for r in rows]


def tiket_periode(mulai: datetime):
    with _koneksi() as con:
        rows = con.execute("SELECT t.*, l.waktu FROM tindak_lanjut t JOIN log_percakapan l ON l.id = t.log_id"
                           " WHERE l.waktu >= ?", (_iso(mulai),)).fetchall()
    return [dict(r) for r in rows]


def ringkas_user(user_id):
    with _koneksi() as con:
        r = con.execute("SELECT MIN(waktu) AS pertama, MAX(waktu) AS terakhir, COUNT(*) AS jumlah"
                        f" FROM log_percakapan WHERE user_id=? AND action NOT IN {BUKAN_PESAN_MEMBER}",
                        (user_id,)).fetchone()
        buka = con.execute("SELECT COUNT(*) FROM tindak_lanjut WHERE user_id=? AND status='Baru'",
                           (user_id,)).fetchone()[0]
    return {**dict(r), "tiket_terbuka": buka}


# ---------- template balasan ----------

def daftar_template():
    with _koneksi() as con:
        if con.execute("SELECT COUNT(*) FROM template_balasan").fetchone()[0] == 0:
            con.executemany("INSERT INTO template_balasan (judul, isi, dibuat) VALUES (?,?,?)",
                            [(j, i, _iso(_sekarang())) for j, i in TEMPLATE_BAWAAN])
        rows = con.execute("SELECT id, judul, isi FROM template_balasan ORDER BY id").fetchall()
    return [dict(r) for r in rows]


def simpan_template(judul, isi, template_id=None):
    with _koneksi() as con:
        if template_id:
            cur = con.execute("UPDATE template_balasan SET judul=?, isi=? WHERE id=?", (judul, isi, template_id))
            return template_id if cur.rowcount else None
        return con.execute("INSERT INTO template_balasan (judul, isi, dibuat) VALUES (?,?,?)",
                           (judul, isi, _iso(_sekarang()))).lastrowid


def hapus_template(template_id) -> bool:
    with _koneksi() as con:
        return con.execute("DELETE FROM template_balasan WHERE id=?", (template_id,)).rowcount > 0


# ---------- Ajari Prima ----------

def log_belum_terjawab(mulai: datetime):
    with _koneksi() as con:
        rows = con.execute("SELECT id, waktu, user_id, pesan FROM log_percakapan"
                           " WHERE tawarkan_admin=1 AND waktu >= ? ORDER BY id DESC", (_iso(mulai),)).fetchall()
    return [dict(r) for r in rows]


def kunci_selesai() -> set[str]:
    """Kunci pertanyaan yang sudah diajarkan atau diabaikan admin."""
    with _koneksi() as con:
        a = {r[0] for r in con.execute("SELECT kunci FROM jawaban_admin WHERE kunci IS NOT NULL")}
        b = {r[0] for r in con.execute("SELECT kunci FROM pertanyaan_diabaikan")}
    return a | b


def daftar_jawaban():
    with _koneksi() as con:
        rows = con.execute("SELECT id, kunci, pertanyaan, jawaban, dibuat FROM jawaban_admin ORDER BY id").fetchall()
    return [dict(r) for r in rows]


def simpan_jawaban(pertanyaan, jawaban, kunci=None):
    with _koneksi() as con:
        return con.execute("INSERT INTO jawaban_admin (kunci, pertanyaan, jawaban, dibuat) VALUES (?,?,?,?)",
                           (kunci, pertanyaan, jawaban, _iso(_sekarang()))).lastrowid


def hapus_jawaban(jawaban_id) -> bool:
    with _koneksi() as con:
        return con.execute("DELETE FROM jawaban_admin WHERE id=?", (jawaban_id,)).rowcount > 0


def abaikan_pertanyaan(kunci):
    with _koneksi() as con:
        con.execute("INSERT OR REPLACE INTO pertanyaan_diabaikan VALUES (?,?)", (kunci, _iso(_sekarang())))


# ---------- Peluang ----------

def log_sejak(mulai: datetime):
    with _koneksi() as con:
        rows = con.execute("SELECT id, waktu, user_id, pesan, intent, action FROM log_percakapan"
                           " WHERE waktu >= ? ORDER BY id DESC", (_iso(mulai),)).fetchall()
    return [dict(r) for r in rows]


def tindakan_peluang_terakhir(user_id, jenis):
    with _koneksi() as con:
        r = con.execute("SELECT waktu FROM peluang_tindakan WHERE user_id=? AND jenis=? ORDER BY waktu DESC LIMIT 1",
                        (user_id, jenis)).fetchone()
    return r[0] if r else None


def catat_peluang(user_id, jenis, aksi):
    with _koneksi() as con:
        con.execute("INSERT INTO peluang_tindakan VALUES (?,?,?,?)", (user_id, jenis, aksi, _iso(_sekarang())))


def sekarang() -> datetime:
    return _sekarang()


def hari_lalu(n: float) -> datetime:
    return _sekarang() - timedelta(days=n)
