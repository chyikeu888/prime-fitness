"""Otak /chat: intent -> (template | Gemini | data member) -> balasan + action."""
from . import config, intent as model_intent, llm, members
from .preprocess import bersihkan
from .templates import CADANGAN, MENU, TEMPLATE

INTENT_GEMINI = {"info_gym", "info_kebugaran", "pendaftaran", "perpanjangan"}
INTENT_BISNIS = {"info_gym", "pendaftaran", "perpanjangan", "status_membership",
                 "keluhan", "hubungi_admin"}
LABEL_TOMBOL = {
    "info_gym": "Info gym & harga", "pendaftaran": "Daftar member",
    "perpanjangan": "Perpanjang membership", "status_membership": "Cek status membership",
    "keluhan": "Sampaikan keluhan", "hubungi_admin": "Hubungi admin",
    "info_kebugaran": "Tanya latihan / nutrisi",
}


def _hasil(reply, action, sumber, options=None):
    return {"reply": reply, "action": action, "sumber": sumber, "options": options}


def _pakai_gemini(teks, intent, status_member=None):
    jawaban, err = llm.jawab(teks, intent, status_member)
    if jawaban:
        return _hasil(jawaban, "answered", "gemini")
    return _hasil(CADANGAN.get(intent, CADANGAN["umum"]), "answered", "cadangan", MENU)


INTENT_VALID = INTENT_GEMINI | INTENT_BISNIS | {"basa_basi", "luar_konteks"}

# Label basa_basi mencakup sapaan, terima kasih, dan penutup. Kata kunci ini memilih balasannya.
KATA_TERIMA_KASIH = {"thanks", "thank", "tq", "tengkyu", "mksh", "nuhun"}
KATA_PENUTUP = {"oke", "ok", "okey", "okay", "oce", "sip", "siap", "selesai", "cukup",
                "bye", "dadah", "sama2"}
FRASA_PENUTUP = ("sampai jumpa", "itu aja", "itu saja", "sama sama")


def _balasan_basa_basi(teks: str):
    bersih = bersihkan(teks)
    kata = set(bersih.split())
    if "terima kasih" in bersih or kata & KATA_TERIMA_KASIH:
        return _hasil(TEMPLATE["basa_basi_terima_kasih"], "answered", "template")
    if any(k.startswith(("assalam", "asalam")) for k in kata):
        return _hasil(TEMPLATE["basa_basi_salam"], "answered", "template", MENU)
    if kata & KATA_PENUTUP or any(f in bersih for f in FRASA_PENUTUP):
        return _hasil(TEMPLATE["basa_basi_penutup"], "answered", "template")
    return _hasil(TEMPLATE["basa_basi"], "answered", "template", MENU)


def proses(user_id: str, teks: str, intent_paksa: str | None = None) -> dict:
    if intent_paksa in INTENT_VALID:
        # Pengguna menekan tombol: intent sudah pasti, model tidak perlu menebak
        t = {"intent": intent_paksa, "confidence": 1.0, "is_confident": True,
             "kedua": intent_paksa, "confidence_kedua": 0.0, "probabilities": {}}
    else:
        t = model_intent.tebak(teks)
    intent = t["intent"]

    # 1) Model ragu
    if not t["is_confident"]:
        if intent in INTENT_BISNIS and t["kedua"] in INTENT_BISNIS:
            opsi = [LABEL_TOMBOL[intent], LABEL_TOMBOL[t["kedua"]]]
            return {**t, **_hasil(TEMPLATE["klarifikasi"], "clarify", "template", opsi)}
        return {**t, **_pakai_gemini(teks, "tidak_yakin")}

    # 2) Model yakin
    if intent == "keluhan" or intent == "hubungi_admin":
        hasil = _hasil(TEMPLATE[intent], "handoff_admin", "template")
    elif intent == "luar_konteks":
        hasil = _hasil(TEMPLATE["luar_konteks"], "rejected", "template", MENU)
    elif intent == "basa_basi":
        hasil = _balasan_basa_basi(teks)
    elif intent == "status_membership":
        m = members.cari_member(user_id)
        if m is None:
            hasil = _hasil(TEMPLATE["belum_terhubung"], "need_phone", "template")
        else:
            hasil = _hasil(members.ringkas_status(m), "answered", "sistem")
    elif intent == "perpanjangan":
        m = members.cari_member(user_id)
        hasil = _pakai_gemini(teks, intent, members.ringkas_status(m) if m else None)
    elif intent in INTENT_GEMINI:
        hasil = _pakai_gemini(teks, intent)
    else:  # label baru yang belum dikenal router
        hasil = _pakai_gemini(teks, "tidak_yakin")
    return {**t, **hasil}
