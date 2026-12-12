"""Router /chat: peluang model -> rute (template, Gemini berpagar, data member, klarifikasi, admin).

Mengikuti tabel keputusan bagian 1 `Alur Chatbot Final` (dulu dirancang untuk Telegram, kini untuk web).
Router tidak menyentuh tiket atau mode admin; itu urusan handoff.py.
"""
import re
from datetime import date, datetime

from . import config, intent as model_intent, llm, members
from . import templates as T
from .preprocess import normalize_text

INTENT_BISNIS = ["informasi_gym", "informasi_kebugaran", "periksa_status_membership", "butuh_admin"]
INTENT_VALID = set(INTENT_BISNIS) | {"sapaan", "luar_konteks"}
BUKAN_KEDUANYA = "bukan_keduanya"

# Jenis sapaan, urutan prioritas: terima kasih > pamit > salam waktu > konfirmasi > umum
POLA_TERIMA_KASIH = re.compile(
    r"\b(makasi+h?|maacih|mksh|terima ?kasih|trima ?kasih|trims|thanks?|thank you|thx|tq|tengkyu|nuhun|suwun)\b")
POLA_PAMIT = re.compile(r"\b(pamit|dadah?|bye|sampai (jumpa|ketemu)|sampe (jumpa|ketemu)|duluan|see you)\b")
POLA_SALAM_WAKTU = re.compile(r"\b(pagi|siang|sore|malam|malem)\b")
POLA_KONFIRMASI = re.compile(r"\b(ok|oke+|okey|okay|oce|sip+|siap|baik|baiklah|noted|mantap|yaudah|ya udah)\b")

# Kata kunci kesehatan/cedera untuk template G2
POLA_KESEHATAN = re.compile(
    r"\b(sakit|demam|bengkak|obat|cedera|cidera|nyeri|pusing|flu|batuk|pilek|luka|terkilir|keseleo|patah|"
    r"memar|dokter|paracetamol|parasetamol|ibuprofen|antibiotik|mual|muntah|diare|maag|asma|hipertensi|"
    r"diabetes|kolesterol|asam urat|radang|infeksi|alergi|sesak|migrain|vertigo|fisioterapi)\w*")


def _hasil(reply, buttons=None, action="answered", sumber="template", rute="langsung", gemini_relevan=None):
    return {"reply": reply, "buttons": list(buttons or []), "action": action, "sumber": sumber,
            "rute": rute, "gemini_relevan": gemini_relevan}


def waktu_wib(sekarang: datetime | None = None) -> str:
    """pagi 04.00-10.59, siang 11.00-14.59, sore 15.00-17.59, malam 18.00-03.59."""
    jam = (sekarang or datetime.now(config.WIB)).hour
    if 4 <= jam < 11:
        return "pagi"
    if 11 <= jam < 15:
        return "siang"
    if 15 <= jam < 18:
        return "sore"
    return "malam"


def balasan_sapaan(teks: str, nama: str | None, sekarang: datetime | None = None) -> dict:
    t = normalize_text(teks)
    if POLA_TERIMA_KASIH.search(t):
        return _hasil(T.isi(T.pilih(T.D_TERIMA_KASIH), nama))
    if POLA_PAMIT.search(t):
        return _hasil(T.isi(T.pilih(T.D_PAMIT), nama))
    if POLA_SALAM_WAKTU.search(t):
        return _hasil(T.isi(T.D_SALAM_WAKTU, nama, waktu=waktu_wib(sekarang)), T.MENU)
    if POLA_KONFIRMASI.search(t):
        return _hasil(T.isi(T.pilih(T.D_KONFIRMASI), nama))
    return _hasil(T.isi(T.D_UMUM, nama), T.MENU)


def tolak(teks: str, rute="langsung", gemini_relevan=None) -> dict:
    """G2 bila ada kata kunci kesehatan/cedera, selain itu G1 acak + menu."""
    if POLA_KESEHATAN.search(normalize_text(teks)):
        return _hasil(T.G2_KESEHATAN, action="rejected", rute=rute, gemini_relevan=gemini_relevan)
    return _hasil(T.pilih(T.G1_LUAR_TOPIK), T.MENU, action="rejected", rute=rute, gemini_relevan=gemini_relevan)


def balasan_status(m: dict, hari_ini: date | None = None) -> dict:
    """Template E3-E8 dari data member."""
    s = members.status_member(m, hari_ini)
    tanggal = T.format_tanggal(s["berakhir"]) if s["berakhir"] else ""
    sisa = s["sisa"]
    reply = T.isi(T.TEKS_STATUS[s["kode"]], tanggal=tanggal, sisa=sisa)
    tombol = [] if s["kode"] == "E3" else [T.TOMBOL_CHAT_ADMIN]
    return {**_hasil(reply, tombol, sumber="sistem"), "status": s["kode"]}


def cek_membership(user_id: str) -> dict:
    if members.adalah_tamu(user_id):  # pengunjung yang belum login: minta masuk dulu
        return _hasil(T.E0_TAMU, [T.TOMBOL_MASUK, T.TOMBOL_DAFTAR], action="perlu_masuk")
    m = members.cari_member(user_id)
    if m is None:
        return _hasil(T.E1_BELUM_TERHUBUNG, [T.TOMBOL_CHAT_ADMIN], action="bukan_member")
    return balasan_status(m)


def _gemini(teks: str, arahan: str, rute: str) -> dict:
    h = llm.jawab(teks, arahan)
    if h.relevan is None:  # gagal, kuota habis, atau timeout
        return _hasil(T.I2_GAGAL, [T.TOMBOL_CHAT_ADMIN], sumber="cadangan", rute="cadangan")
    if not h.relevan:
        return tolak(teks, rute=rute, gemini_relevan=False)
    tombol = [T.TOMBOL_CHAT_ADMIN] if h.tawarkan_admin else []
    return {**_hasil(h.jawaban, tombol, sumber="gemini", rute=rute, gemini_relevan=True),
            "tawarkan_admin": h.tawarkan_admin}


def klarifikasi(probabilities: dict) -> dict:
    """Dua intent bisnis berperingkat tertinggi + 'Bukan keduanya'."""
    dua = sorted(INTENT_BISNIS, key=lambda i: probabilities.get(i, 0.0), reverse=True)[:2]
    tombol = [T.tombol(T.LABEL_INTENT[i], f"intent:{i}") for i in dua] + [T.TOMBOL_BUKAN_KEDUANYA]
    return _hasil(T.pilih(T.H_PERTANYAAN), tombol, action="clarify", rute="klarifikasi")


def _jalankan_intent(intent: str, teks: str, user_id: str, nama: str | None, rute: str) -> dict:
    if intent in ("informasi_gym", "informasi_kebugaran"):
        return _gemini(teks, intent, rute)
    if intent == "periksa_status_membership":
        return {**cek_membership(user_id), "rute": rute}
    if intent == "butuh_admin":
        # Teks F1 dan tiket disiapkan handoff.py
        return _hasil(None, action="handoff_admin", rute=rute)
    if intent == "sapaan":
        return {**balasan_sapaan(teks, nama), "rute": rute}
    return tolak(teks, rute=rute)


def proses(user_id: str, teks: str, intent_paksa: str | None = None,
           first_name: str | None = None) -> dict:
    t = model_intent.tebak(teks)
    nama = members.nama_panggilan(members.cari_member(user_id), first_name)
    info = {"intent_model": t["intent"], "confidence": t["confidence"], "top3": t["top3"],
            "pilihan_tombol": None}

    # Tombol klarifikasi: pesan asli diproses sebagai intent pilihan member
    if intent_paksa == BUKAN_KEDUANYA:
        h = _hasil(T.H_BUKAN_KEDUANYA, T.MENU, rute="klarifikasi")
        return {**info, **h, "intent": t["intent"], "pilihan_tombol": BUKAN_KEDUANYA}
    if intent_paksa in INTENT_VALID:
        h = _jalankan_intent(intent_paksa, teks, user_id, nama, "klarifikasi")
        return {**info, **h, "intent": intent_paksa, "pilihan_tombol": intent_paksa}

    intent = t["intent"]
    if t["is_confident"]:
        h = _jalankan_intent(intent, teks, user_id, nama, "langsung")
    elif intent in INTENT_BISNIS:
        h = klarifikasi(t["probabilities"])
    else:  # ragu, tebakan teratas sapaan / luar_konteks
        h = _gemini(teks, "tidak_yakin", "gemini_ragu")
    return {**info, **h, "intent": intent}
