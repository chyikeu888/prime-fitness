"""Data member dari web Prime Fitness Studio (Laravel).

Web mengirim data member yang sedang login di setiap request chat (field `member`), dan data itu
disimpan di tabel member_web. Sumber aslinya Google Sheet gym yang disinkron oleh web, jadi layanan
ini tidak membaca file atau Google Sheets sendiri. user_id web: "web:<id user Laravel>".
"""
import re
from datetime import date, datetime

SAPAAN_DEPAN = {"pak", "bu", "ibu", "bapak", "mas", "mba", "mbak", "kak"}


def ke_tanggal(nilai) -> date | None:
    if nilai is None or nilai == "":
        return None
    if isinstance(nilai, datetime):
        return nilai.date()
    if isinstance(nilai, date):
        return nilai
    teks = str(nilai).strip()[:10]
    for fmt in ("%Y-%m-%d", "%d/%m/%Y", "%d-%m-%Y"):
        try:
            return datetime.strptime(teks, fmt).date()
        except ValueError:
            pass
    return None  # kosong atau "Pending"


def normalisasi_hp(no_hp) -> str:
    """'+62 812-3456', '0812...', '62812...' (dan '812...') menjadi 62812..."""
    angka = re.sub(r"\D", "", str(no_hp or ""))
    if angka.startswith("0"):
        angka = "62" + angka[1:]
    elif angka.startswith("8"):
        angka = "62" + angka
    return angka


AWALAN_TAMU = "web:tamu-"


def adalah_tamu(user_id: str) -> bool:
    """Pengunjung web yang belum login (landing, login, register): user_id "web:tamu-<acak>"."""
    return str(user_id or "").startswith(AWALAN_TAMU)


def _dari_baris(r: dict | None) -> dict | None:
    if not r:
        return None
    return {"nama": r["nama"], "no_member": r.get("no_member") or "", "no_hp": r.get("no_hp") or "",
            "berakhir": ke_tanggal(r.get("berakhir")), "status_web": r.get("status_web")}


def cari_member(user_id: str) -> dict | None:
    """Member terakhir yang dikirim web untuk user_id ini. None = bukan member (calon member)."""
    from . import db
    return _dari_baris(db.member_web(user_id))


def semua() -> list[dict]:
    """Semua member yang pernah chat lewat web, dengan user_id-nya."""
    from . import db
    return [{**_dari_baris(r), "user_id": r["user_id"]} for r in db.semua_member_web()]


# ---------- status dan nama ----------

def status_member(m: dict, hari_ini: date | None = None) -> dict:
    """Kode template status (bagian E dokumen Template) dan sisa hari.

    sisa > 3: E3 aktif; 1-3: E4 hampir habis; 0: E5 hari terakhir;
    -1 s.d. -30: E6 expired masih bisa perpanjang; < -30: E7 perlu daftar ulang;
    tanpa tanggal (mis. menunggu aktivasi admin): E8.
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


def nama_panggilan(member: dict | None, first_name: str | None) -> str | None:
    """Nama dari data member; bila tidak ada, first_name akun web (ada huruf, 2-20 karakter);
    bila tidak ada keduanya, None (template menjadi 'Halo, Kak!')."""
    if member and member.get("nama"):
        nama = rapikan_nama(member["nama"])
        if nama:
            return nama
    fn = str(first_name or "").strip()
    if 2 <= len(fn) <= 20 and re.search(r"[^\W\d_]", fn):
        return rapikan_nama(fn)
    return None
