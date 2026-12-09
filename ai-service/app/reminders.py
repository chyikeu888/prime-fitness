"""Pengingat membership otomatis, sesuai `Aturan Pengingat Otomatis.md`.

Hanya untuk member yang akun chat-nya sudah terhubung (tombol bagikan nomor).
Setiap jenis dikirim sekali per tanggal berakhir (tabel pengingat_terkirim), jadi setelah member
memperpanjang, hitungan dimulai lagi dari tanggal berakhir yang baru. Balasan (reply) member atas
pesan pengingat diteruskan ke admin (aturan 6), karena itu message_id pengingat disimpan.
"""
from datetime import date, timedelta

from . import db, members
from . import templates as T

# (kode, hari minimum, hari maksimum) relatif terhadap tanggal berakhir; negatif = belum berakhir.
# Rentang dipakai (bukan tanggal tepat) supaya pengingat tetap terkirim walau bot sempat mati.
JADWAL = [
    ("P1", -3, -1),   # sisa 3 sampai 1 hari
    ("P2", 5, 19),    # expired 5-19 hari
    ("P3", 20, 29),   # expired 20-29 hari
    ("P4", 60, 60),   # tepat H+60, sekali saja (aturan 5: Long Expired hanya sekali, tanpa pesan massal)
]
BATAS_PERPANJANG_HARI = 30  # {tanggal_batas} = tanggal berakhir + 30 hari


def jatuh_tempo(hari_ini: date | None = None) -> list[dict]:
    """Daftar pengingat yang perlu dikirim hari ini (belum pernah terkirim)."""
    hari_ini = hari_ini or date.today()
    hasil = []
    for user_id, no_hp in db.semua_akun():
        m = members.cari_member_hp(no_hp)
        if not m or m.get("berakhir") is None:
            continue
        akhir = m["berakhir"]
        selisih = (hari_ini - akhir).days
        batas = akhir + timedelta(days=BATAS_PERPANJANG_HARI)
        for kode, lo, hi in JADWAL:
            if lo <= selisih <= hi and not db.pengingat_sudah(user_id, kode, akhir.isoformat()):
                teks = T.isi(T.TEKS_PENGINGAT[kode], members.nama_panggilan(m, None),
                             sisa=-selisih, tanggal_berakhir=T.format_tanggal(akhir),
                             tanggal_batas=T.format_tanggal(batas), sisa_batas=(batas - hari_ini).days)
                hasil.append({"user_id": user_id, "jenis": kode, "berakhir": akhir.isoformat(),
                              "nama": m["nama"], "text": teks, "buttons": [T.TOMBOL_CHAT_ADMIN],
                              "message_kind": "pengingat"})
    return hasil
