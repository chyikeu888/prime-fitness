"""Pengingat membership otomatis, sesuai `Aturan Pengingat Otomatis.md`.

Telegram: hanya member yang akun chat-nya sudah terhubung (tombol bagikan nomor).
WhatsApp (Fonnte): semua member yang punya nomor HP, lihat jatuh_tempo_wa.
Setiap jenis dikirim sekali per tanggal berakhir (tabel pengingat_terkirim), jadi setelah member
memperpanjang, hitungan dimulai lagi dari tanggal berakhir yang baru. Balasan (reply) member atas
pesan pengingat diteruskan ke admin (aturan 6), karena itu message_id pengingat disimpan.
"""
from datetime import date, timedelta

from . import db, members, wa_fonnte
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


def _pengingat_member(user_id: str, m: dict, hari_ini: date):
    """(kode, tanggal berakhir, teks) untuk setiap jenis yang jatuh tempo dan belum terkirim ke user_id."""
    akhir = m["berakhir"]
    selisih = (hari_ini - akhir).days
    batas = akhir + timedelta(days=BATAS_PERPANJANG_HARI)
    for kode, lo, hi in JADWAL:
        if lo <= selisih <= hi and not db.pengingat_sudah(user_id, kode, akhir.isoformat()):
            teks = T.isi(T.TEKS_PENGINGAT[kode], members.nama_panggilan(m, None),
                         sisa=-selisih, tanggal_berakhir=T.format_tanggal(akhir),
                         tanggal_batas=T.format_tanggal(batas), sisa_batas=(batas - hari_ini).days)
            yield kode, akhir, teks


def jatuh_tempo(hari_ini: date | None = None) -> list[dict]:
    """Daftar pengingat Telegram yang perlu dikirim hari ini (belum pernah terkirim)."""
    hari_ini = hari_ini or date.today()
    hasil = []
    for user_id, no_hp in db.semua_akun():
        m = members.cari_member_hp(no_hp)
        if not m or m.get("berakhir") is None:
            continue
        for kode, akhir, teks in _pengingat_member(user_id, m, hari_ini):
            hasil.append({"user_id": user_id, "jenis": kode, "berakhir": akhir.isoformat(),
                          "nama": m["nama"], "text": teks, "buttons": [T.TOMBOL_CHAT_ADMIN],
                          "message_kind": "pengingat"})
    return hasil


def jatuh_tempo_wa(hari_ini: date | None = None) -> list[dict]:
    """Daftar pengingat WhatsApp (Fonnte) yang perlu dikirim hari ini, dengan aturan JADWAL yang sama.

    Sumbernya semua member yang punya no_hp (tidak perlu akun Telegram terhubung). user_id `wa:<no_hp>`
    supaya catatan terkirim tidak bentrok dengan Telegram. Teks sama dengan Telegram dalam format WA,
    dan tombol Chat Admin diganti satu baris link https://wa.me/<WA_ADMIN>.
    Daftar ini BELUM disaring WA_NOMOR_UJI; penyaringan dilakukan saat mengirim.
    """
    hari_ini = hari_ini or date.today()
    link = wa_fonnte.link_admin()
    hasil, sudah = [], set()
    for m in members.semua():
        hp = members.normalisasi_hp(m.get("no_hp", ""))
        if not hp or m.get("berakhir") is None:
            continue
        user_id = f"wa:{hp}"
        for kode, akhir, teks in _pengingat_member(user_id, m, hari_ini):
            if (user_id, kode, akhir) in sudah:  # nomor yang sama tercatat dua kali di data member
                continue
            sudah.add((user_id, kode, akhir))
            teks = wa_fonnte.ke_format_wa(teks)
            if link:
                teks += f"\n\nChat Admin: {link}"
            hasil.append({"user_id": user_id, "no_hp": hp, "jenis": kode, "berakhir": akhir.isoformat(),
                          "nama": m["nama"], "text": teks, "channel": "whatsapp", "message_kind": "pengingat"})
    return hasil
