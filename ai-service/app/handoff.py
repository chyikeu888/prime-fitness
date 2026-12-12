"""Tiket dan mode admin: pesan member diteruskan ke admin tanpa model atau Gemini.

Pintu masuk mode admin:
- model yakin butuh_admin (atau tombol klarifikasi Chat Admin): tiket dibuat dari pesan itu (F1);
- tombol Chat Admin / perintah /admin: /handoff/start, pesan berikutnya menjadi isi tiket (F2);
- member me-reply pesan pengingat: pesan itu langsung menjadi isi tiket.
Mode admin berakhir saat member menekan Kembali ke Prima, admin menekan Tandai selesai,
atau diam-diam setelah BATAS_DIAM_ADMIN_JAM tanpa pesan.
"""
from datetime import datetime

from . import config, db, members
from . import templates as T


def jam_layanan_admin(sekarang: datetime | None = None) -> bool:
    jam = (sekarang or datetime.now(config.WIB)).hour
    return config.JAM_ADMIN_BUKA <= jam < config.JAM_ADMIN_TUTUP


def _status_untuk_admin(m: dict | None) -> str:
    if not m:
        return T.K_MEMBERSHIP_BELUM
    s = members.status_member(m)
    if s["berakhir"] is None:
        return T.K_MEMBERSHIP_BELUM
    tanggal = T.format_tanggal(s["berakhir"])
    if s["sisa"] >= 0:
        return T.K_MEMBERSHIP_AKTIF.format(tanggal=tanggal)
    return T.K_MEMBERSHIP_BERAKHIR.format(tanggal=tanggal)


def nama_untuk_admin(user_id: str, profil: dict) -> str:
    """Nama lengkap akun (bila ada), kalau tidak nama di data member."""
    nama = (profil.get("nama_lengkap") or "").strip()
    if not nama:
        m = members.cari_member(user_id)
        nama = m["nama"] if m else "-"
    return nama


def _tombol_admin(tiket_id: int, username: str | None, dengan_buka_chat: bool) -> list[dict]:
    tombol = []
    if dengan_buka_chat and username:
        tombol.append(T.tombol("Buka chat", f"url:https://t.me/{username}"))
    tombol.append(T.tombol("Tandai selesai", f"admin:selesai:{tiket_id}"))
    return tombol


def notif_k1(user_id: str, profil: dict, isi: str, tiket_id: int) -> dict:
    nama = nama_untuk_admin(user_id, profil)
    if profil.get("username"):
        nama += f" (@{profil['username']})"
    teks = T.K1_NOTIFIKASI.format(nama_lengkap=nama, isi=isi,
                                  membership=_status_untuk_admin(members.cari_member(user_id)))
    return {"jenis": "K1", "tiket_id": tiket_id, "text": teks,
            "buttons": _tombol_admin(tiket_id, profil.get("username"), True)}


def notif_k2(user_id: str, profil: dict, isi: str, tiket_id: int) -> dict:
    teks = T.K2_LANJUTAN.format(nama=nama_untuk_admin(user_id, profil), isi=isi)
    return {"jenis": "K2", "tiket_id": tiket_id, "text": teks, "buttons": _tombol_admin(tiket_id, None, False)}


def balasan_tiket_baru(teks_template: str, sekarang: datetime | None = None) -> str:
    """Di luar jam layanan admin, konfirmasi diganti F7."""
    return teks_template if jam_layanan_admin(sekarang) else T.F7_DI_LUAR_JAM


def buka_tiket(user_id: str, log_id: int, asal: str | None = None) -> None:
    """Buat tiket dari baris log, lalu aktifkan (atau lengkapi) mode admin.

    asal: model (Prima menebak butuh admin), tombol (member memilih Chat Admin), pengingat (balas pengingat).
    """
    db.buat_tiket(log_id, user_id, asal)
    sesi = db.sesi_aktif(user_id)
    if sesi and sesi["tiket_id"] is None:
        db.segarkan_sesi(sesi["id"], log_id)
    else:
        db.mulai_sesi(user_id, log_id)
