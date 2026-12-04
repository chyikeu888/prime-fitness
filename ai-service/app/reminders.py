"""Pengingat membership otomatis: H-3 sebelum berakhir, +5 dan +20 hari setelah berakhir.

Hanya untuk member yang akun chat-nya sudah terhubung (tombol bagikan nomor).
Setiap jenis pengingat dikirim sekali per masa aktif (dicatat di tabel pengingat_terkirim).
"""
from datetime import date

from . import db, members

# (jenis, hari minimum, hari maksimum) relatif terhadap tanggal berakhir.
# Rentang dipakai (bukan tanggal tepat) supaya pengingat tetap terkirim walau bot sempat mati sehari.
JADWAL = [
    ("H-3", -3, -1),   # 3 sampai 1 hari sebelum berakhir
    ("+5", 5, 19),     # 5 sampai 19 hari setelah berakhir
    ("+20", 20, 30),   # 20 sampai 30 hari setelah berakhir
]

PESAN = {
    "H-3": ("Halo kak {nama} 👋 Membership {paket} kakak akan berakhir pada {akhir} "
            "({sisa} hari lagi). Yuk perpanjang supaya latihannya tidak terputus! "
            "Tekan \"🔄 Perpanjang membership\" untuk info harga."),
    "+5": ("Halo kak {nama}, membership {paket} kakak sudah berakhir sejak {akhir}. "
           "Kami tunggu kembali di Prime Fitness Studio 💪 Tekan \"🔄 Perpanjang membership\" untuk info harga."),
    "+20": ("Halo kak {nama}, sudah {lewat} hari sejak membership kakak berakhir ({akhir}). "
            "Kalau ingin mulai latihan lagi, kami siap membantu 😊 Ini pengingat terakhir dari kami."),
}


def jatuh_tempo(hari_ini: date | None = None) -> list[dict]:
    """Daftar pengingat yang perlu dikirim hari ini (belum pernah terkirim)."""
    hari_ini = hari_ini or date.today()
    hasil = []
    for user_id, no_hp in db.semua_akun():
        m = members.cari_member_hp(no_hp)
        if not m:
            continue
        akhir = date.fromisoformat(m["berakhir"])
        selisih = (hari_ini - akhir).days          # negatif = belum berakhir
        for jenis, lo, hi in JADWAL:
            if lo <= selisih <= hi and not db.pengingat_sudah(user_id, jenis, m["berakhir"]):
                teks = PESAN[jenis].format(nama=m["nama"].split()[0], paket=m["paket"],
                                           akhir=f"{akhir:%d-%m-%Y}", sisa=-selisih, lewat=selisih)
                hasil.append({"user_id": user_id, "jenis": jenis, "berakhir": m["berakhir"],
                              "nama": m["nama"], "text": teks})
    return hasil
