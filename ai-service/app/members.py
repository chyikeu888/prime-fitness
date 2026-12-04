"""Data member TIRUAN (sementara, sampai endpoint status member dari tim Full-Stack siap)."""
import json
from datetime import date

from . import config


def _semua():
    return json.loads(config.MEMBER_PATH.read_text(encoding="utf-8"))


def cari_member(user_id: str):
    """user_id contoh: 'telegram:123456789'. Dicocokkan dengan telegram_chat_id."""
    chat_id = user_id.split(":", 1)[-1]
    for m in _semua():
        if str(m.get("telegram_chat_id")) == chat_id:
            return m
    return None


def ringkas_status(m: dict, hari_ini: date | None = None) -> str:
    hari_ini = hari_ini or date.today()
    akhir = date.fromisoformat(m["berakhir"])
    sisa = (akhir - hari_ini).days
    if sisa >= 0:
        return (f"Membership {m['nama']} ({m['paket']}) AKTIF sampai {akhir:%d-%m-%Y}, "
                f"sisa {sisa} hari.")
    return (f"Membership {m['nama']} ({m['paket']}) sudah BERAKHIR pada {akhir:%d-%m-%Y} "
            f"({-sisa} hari lalu).")
