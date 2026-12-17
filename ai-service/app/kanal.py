"""Mengantar pesan admin ke member.

Chatbot hanya ada di web, jadi pesan admin tidak dikirim ke mana-mana: pesan tersimpan di log dan
diambil widget Prima di web member lewat GET /chat/pesan-baru (polling). Modul ini tetap dipisah
supaya kanal lain (misalnya WhatsApp resmi gym) bisa ditambahkan di satu tempat.
"""
NAMA_KANAL = {"web": "Web", "guest": "Web"}


def jenis(user_id: str) -> str:
    return user_id.split(":", 1)[0] if ":" in user_id else "lainnya"


def nama_kanal(user_id: str) -> str:
    return NAMA_KANAL.get(jenis(user_id), "Lainnya")


def kirim(user_id: str, teks: str) -> tuple[bool, str]:
    """(berhasil, keterangan)."""
    if jenis(user_id) in ("web", "guest"):
        return True, "disimpan untuk web"
    return False, "kanal ini belum didukung"
