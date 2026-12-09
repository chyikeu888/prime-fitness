"""Data member dari file MEMBER_PATH (.xlsx simulasi atau .json format lama).

File dibaca ulang otomatis bila berubah (mtime), jadi tanggal di Excel bisa diubah saat simulasi
tanpa me-restart layanan. Sementara, sampai endpoint status member dari tim Full-Stack siap.
"""
import json
import re
import threading
from datetime import date, datetime
from pathlib import Path

from . import config

_kunci = threading.Lock()
_cache = {"path": None, "mtime": None, "data": []}

SAPAAN_DEPAN = {"pak", "bu", "ibu", "bapak", "mas", "mba", "mbak", "kak"}


# ---------- membaca file ----------

def _ke_tanggal(nilai) -> date | None:
    if isinstance(nilai, datetime):
        return nilai.date()
    if isinstance(nilai, date):
        return nilai
    teks = str(nilai or "").strip()
    for fmt in ("%Y-%m-%d", "%d/%m/%Y", "%d-%m-%Y"):
        try:
            return datetime.strptime(teks, fmt).date()
        except ValueError:
            pass
    return None  # kosong atau "Pending"


def _ke_teks_hp(nilai) -> str:
    if isinstance(nilai, float) and nilai.is_integer():
        nilai = int(nilai)
    return str(nilai or "").strip()


def _baca_xlsx(path: Path) -> list[dict]:
    """Cari baris header berisi NAMA, lalu pakai kolom NAMA, NO MEMBER, TANGGAL AKTIF, NO TELEPHONE.

    Kolom rumus (KETERANGAN, MASA AKTIF) diabaikan karena openpyxl tidak menghitung rumus;
    status dihitung sendiri dari TANGGAL AKTIF (= tanggal membership berakhir).
    """
    import openpyxl
    wb = openpyxl.load_workbook(path, read_only=True)
    try:
        baris = list(wb.worksheets[0].iter_rows(values_only=True))
    finally:
        wb.close()

    kolom, mulai = None, None
    for i, r in enumerate(baris):
        nama_kolom = [str(v).strip().upper() if v is not None else "" for v in r]
        if "NAMA" in nama_kolom:
            kolom, mulai = {n: j for j, n in enumerate(nama_kolom) if n}, i + 1
            break
    if kolom is None:
        raise ValueError(f"Baris header berisi NAMA tidak ditemukan di {path.name}")

    def ambil(r, nama):
        j = kolom.get(nama)
        return r[j] if j is not None and j < len(r) else None

    data = []
    for r in baris[mulai:]:
        nama = str(ambil(r, "NAMA") or "").strip()
        if not nama:
            continue
        data.append({
            "nama": nama,
            "no_member": str(ambil(r, "NO MEMBER") or "").strip(),
            "berakhir": _ke_tanggal(ambil(r, "TANGGAL AKTIF")),
            "no_hp": _ke_teks_hp(ambil(r, "NO TELEPHONE")),
        })
    return data


def _baca_json(path: Path) -> list[dict]:
    data = json.loads(path.read_text(encoding="utf-8"))
    for m in data:
        m["berakhir"] = _ke_tanggal(m.get("berakhir"))
    return data


def semua() -> list[dict]:
    path = config.MEMBER_PATH
    mtime = path.stat().st_mtime
    with _kunci:
        if _cache["path"] != path or _cache["mtime"] != mtime:
            baca = _baca_xlsx if path.suffix.lower() == ".xlsx" else _baca_json
            _cache.update(path=path, mtime=mtime, data=baca(path))
        return _cache["data"]


# ---------- pencarian ----------

def normalisasi_hp(no_hp) -> str:
    """'+62 812-3456', '0812...', '62812...' (dan '812...' dari sel angka Excel) menjadi 62812..."""
    angka = re.sub(r"\D", "", str(no_hp))
    if angka.startswith("0"):
        angka = "62" + angka[1:]
    elif angka.startswith("8"):
        angka = "62" + angka
    return angka


def cari_member_hp(no_hp) -> dict | None:
    hp = normalisasi_hp(no_hp)
    if not hp:
        return None
    return next((m for m in semua() if normalisasi_hp(m.get("no_hp", "")) == hp), None)


def cari_member(user_id: str) -> dict | None:
    """user_id contoh 'telegram:123456789'. Dicari lewat akun yang sudah dihubungkan (bagikan nomor),
    lalu kolom telegram_chat_id (hanya ada di format JSON lama)."""
    from . import db
    hp = db.no_hp_akun(user_id)
    if hp:
        return cari_member_hp(hp)
    chat_id = user_id.split(":", 1)[-1]
    return next((m for m in semua() if str(m.get("telegram_chat_id")) == chat_id), None)


# ---------- status dan nama ----------

def status_member(m: dict, hari_ini: date | None = None) -> dict:
    """Kode template status (bagian E dokumen Template) dan sisa hari.

    sisa > 3: E3 aktif; 1-3: E4 hampir habis; 0: E5 hari terakhir;
    -1 s.d. -30: E6 expired masih bisa perpanjang; < -30: E7 perlu daftar ulang;
    tanpa tanggal (mis. Pending): E8, minta cek ke admin.
    """
    akhir = m.get("berakhir")
    if akhir is None:
        return {"kode": "E8", "sisa": None, "berakhir": None}
    sisa = (akhir - (hari_ini or date.today())).days
    if sisa > 3:
        kode = "E3"
    elif sisa >= 1:
        kode = "E4"
    elif sisa == 0:
        kode = "E5"
    elif sisa >= -30:
        kode = "E6"
    else:
        kode = "E7"
    return {"kode": kode, "sisa": sisa, "berakhir": akhir}


def rapikan_nama(nama: str | None) -> str | None:
    """'PAK BUDI SANTOSO' -> 'Budi'. Sapaan di depan dibuang, ambil kata pertama."""
    kata = [k for k in re.split(r"\s+", str(nama or "").strip()) if k]
    while kata and kata[0].lower().rstrip(".") in SAPAAN_DEPAN:
        kata.pop(0)
    return kata[0].capitalize() if kata else None


def nama_panggilan(member: dict | None, telegram_first_name: str | None) -> str | None:
    """Nama dari data member; bila tidak ada, first_name Telegram (ada huruf, 2-20 karakter);
    bila tidak ada keduanya, None (template menjadi 'Halo, Kak!')."""
    if member and member.get("nama"):
        nama = rapikan_nama(member["nama"])
        if nama:
            return nama
    fn = str(telegram_first_name or "").strip()
    if 2 <= len(fn) <= 20 and re.search(r"[^\W\d_]", fn):
        return rapikan_nama(fn)
    return None
