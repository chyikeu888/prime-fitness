"""Preprocessing teks. HARUS identik dengan notebook (sel SLANG & bersihkan).

Kalau notebook mengubah SLANG atau bersihkan, salin ulang ke sini, lalu
jalankan tests/test_preprocess.py.
"""
import re

SLANG = {
    "brp": "berapa", "berapaan": "berapa", "gk": "tidak", "ga": "tidak", "gak": "tidak",
    "nggak": "tidak", "ngga": "tidak", "enggak": "tidak", "tdk": "tidak", "blm": "belum", "tp": "tapi", "tpi": "tapi", "bb": "berat badan", "gmn": "bagaimana", "jd": "jadi", "dmn": "dimana", "makasi": "terima kasih",
    "udh": "sudah", "udah": "sudah", "sdh": "sudah", "dah": "sudah", "yg": "yang",
    "gimana": "bagaimana", "bgt": "banget", "sy": "saya", "aku": "saya",
    "ak": "saya", "min": "admin", "kak": "kakak", "tgl": "tanggal", "lg": "lagi",
    "dgn": "dengan", "utk": "untuk", "jg": "juga", "sampe": "sampai", "abis": "habis",
    "bukak": "buka", "pake": "pakai", "bikin": "buat", "thx": "terima kasih",
    "makasih": "terima kasih", "trims": "terima kasih", "member": "member", "pt": "personal trainer",
}


def bersihkan(teks: str) -> str:
    teks = str(teks).lower()
    teks = re.sub(r"[^a-z0-9\s]", " ", teks)          # hapus tanda baca & emoji
    kata = [SLANG.get(k, k) for k in teks.split()]     # normalisasi singkatan
    return " ".join(kata)


def bersihkan_batch(daftar):
    return [bersihkan(t) for t in daftar]
