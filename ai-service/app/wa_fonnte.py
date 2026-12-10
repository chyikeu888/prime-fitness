"""Kirim WhatsApp lewat Fonnte (gateway tidak resmi, https://docs.fonnte.com), untuk pengingat membership.

Pengaman demo: pesan HANYA dikirim ke nomor di WA_NOMOR_UJI (.env). Daftar kosong = tidak dikirim ke siapa
pun. Pengaman ini diperiksa lagi di kirim_wa, jadi tidak bisa terlewat walau pemanggil lupa menyaring.
Token Fonnte tidak pernah ditulis ke log.
"""
import html
import logging
import re

import httpx

from . import config
from .members import normalisasi_hp

log = logging.getLogger("ai-service.wa")

TIDAK_AKTIF = "FONNTE_TOKEN kosong (WA nonaktif)"
BUKAN_NOMOR_UJI = "nomor tidak ada di WA_NOMOR_UJI"


def aktif() -> bool:
    return bool(config.FONNTE_TOKEN)


def nomor_uji() -> set[str]:
    return {hp for hp in (normalisasi_hp(n) for n in config.WA_NOMOR_UJI) if hp}


def boleh_dikirim(nomor) -> bool:
    hp = normalisasi_hp(nomor)
    return bool(hp) and hp in nomor_uji()


def link_admin() -> str | None:
    hp = normalisasi_hp(config.WA_ADMIN)
    return f"https://wa.me/{hp}" if hp else None


def ke_format_wa(teks: str) -> str:
    """Format teks Telegram ke WA: **tebal** dan <b>tebal</b> menjadi *tebal*, tag HTML lain dibuang."""
    t = re.sub(r"\*\*(.+?)\*\*", r"*\1*", teks or "", flags=re.S)
    t = re.sub(r"<\s*(b|strong)\s*>(.+?)<\s*/\s*\1\s*>", r"*\2*", t, flags=re.S | re.I)
    t = re.sub(r"<[^>]*>", "", t)
    return html.unescape(t)


def samarkan(hp: str) -> str:
    """Untuk log: 6281200000002 -> 62812****002."""
    return f"{hp[:5]}****{hp[-3:]}" if len(hp) > 8 else "****"


def kirim_wa(nomor, teks: str) -> tuple[bool, str]:
    """Kirim satu pesan WA. Mengembalikan (berhasil, alasan); alasan kosong bila berhasil."""
    token = config.FONNTE_TOKEN
    hp = normalisasi_hp(nomor)
    if not token:
        return False, TIDAK_AKTIF
    if not boleh_dikirim(hp):
        return False, BUKAN_NOMOR_UJI
    try:
        r = httpx.post(config.FONNTE_URL, headers={"Authorization": token},
                       data={"target": hp, "message": teks}, timeout=config.WA_TIMEOUT_DETIK)
    except Exception as e:  # hanya nama error yang dicatat, supaya isi request (token) tidak ikut
        alasan = f"Fonnte tidak bisa dihubungi ({type(e).__name__})"
        log.warning("WA ke %s gagal: %s", samarkan(hp), alasan)
        return False, alasan
    try:
        isi = r.json()
    except ValueError:
        isi = None
    if not isinstance(isi, dict):
        isi = {}
    if r.status_code == 200 and isi.get("status") in (True, "true"):
        log.info("WA terkirim ke %s", samarkan(hp))
        return True, ""
    alasan = str(isi.get("reason") or f"HTTP {r.status_code}").replace(token, "***")
    log.warning("WA ke %s gagal: %s", samarkan(hp), alasan)
    return False, alasan
