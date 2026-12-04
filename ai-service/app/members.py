"""Data member TIRUAN (sementara, sampai endpoint status member dari tim Full-Stack siap)."""
import json
import re
from datetime import date

from . import config


def _semua():
    return json.loads(config.MEMBER_PATH.read_text(encoding="utf-8"))


def normalisasi_hp(no_hp: str) -> str:
    """'+62 812-3456', '0812...' dan '62812...' dijadikan satu bentuk: 62812..."""
    angka = re.sub(r"\D", "", str(no_hp))
    if angka.startswith("0"):
        angka = "62" + angka[1:]
    return angka


def cari_member_hp(no_hp: str):
    hp = normalisasi_hp(no_hp)
    return next((m for m in _semua() if normalisasi_hp(m["no_hp"]) == hp), None)


def cari_member(user_id: str):
    """user_id contoh: 'telegram:123456789'.
    Dicari lewat akun yang sudah dihubungkan (tombol bagikan nomor), lalu telegram_chat_id di data."""
    from . import db
    hp = db.no_hp_akun(user_id)
    if hp:
        return cari_member_hp(hp)
    chat_id = user_id.split(":", 1)[-1]
    return next((m for m in _semua() if str(m.get("telegram_chat_id")) == chat_id), None)


def ringkas_status(m: dict, hari_ini: date | None = None) -> str:
    hari_ini = hari_ini or date.today()
    akhir = date.fromisoformat(m["berakhir"])
    sisa = (akhir - hari_ini).days
    if sisa >= 0:
        return (f"Membership {m['nama']} ({m['paket']}) AKTIF sampai {akhir:%d-%m-%Y}, "
                f"sisa {sisa} hari.")
    return (f"Membership {m['nama']} ({m['paket']}) sudah BERAKHIR pada {akhir:%d-%m-%Y} "
            f"({-sisa} hari lalu).")
