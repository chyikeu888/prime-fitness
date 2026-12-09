"""Uji router /chat, template, dan model. Jalankan: python -m pytest -q"""
import pytest
from conftest import kirim, payloads

from app import intent as model_intent
from app import templates as T
from app.preprocess import normalize_text

MENU = ["menu:info_gym", "menu:tips_kebugaran", "menu:cek_membership", "menu:chat_admin"]


def test_normalize_text_sama_dengan_notebook():
    assert normalize_text("  Haloooo   KAK!!!  ") == "haloo kak!!"
    assert normalize_text("harga Rp150000 brp") == "harga rp150000 brp"  # angka tidak dipendekkan
    assert normalize_text("makasih\nmin 🙏🙏🙏") == "makasih min 🙏🙏"


def test_health_dan_ambang_dari_meta(client):
    r = client.get("/health").json()
    assert r["status"] == "ok" and r["model_loaded"]
    assert r["ambang"] == pytest.approx(model_intent._meta["confidence_threshold"])
    assert len(model_intent._meta["labels"]) == 6


def test_model_asli_mengembalikan_3_tebakan(client):
    r = client.post("/predict-intent", json={"text": "membership aku masih aktif ga ya"}).json()
    assert r["intent"] == "periksa_status_membership" and r["is_confident"]
    assert len(r["top3"]) == 3 and r["top3"][0]["intent"] == r["intent"]


def test_input_tidak_valid(client):
    assert kirim(client, "   ")["error"]["code"] == "INVALID_INPUT"
    assert client.post("/chat", json={"user_id": "t:1", "text": "a" * 501}).status_code == 400
    assert client.post("/chat", json={"text": "halo"}).json()["error"]["code"] == "VALIDATION_ERROR"


# ---------- rute yakin ----------

def test_informasi_gym_ke_gemini(client, palsu_model, palsu_gemini):
    palsu_model("informasi_gym", 0.9)
    arahan = palsu_gemini(jawaban="Buka setiap hari 08.00-22.00 WIB, Kak.")
    r = kirim(client, "gym buka jam berapa")
    assert arahan == ["informasi_gym"]
    assert r["sumber"] == "gemini" and r["rute"] == "langsung" and r["gemini_relevan"] is True
    assert r["reply"].startswith("Buka") and r["buttons"] == [] and r["mode_admin"] is False


def test_informasi_kebugaran_ke_gemini(client, palsu_model, palsu_gemini):
    palsu_model("informasi_kebugaran", 0.8)
    arahan = palsu_gemini()
    kirim(client, "pemula mending full body apa split")
    assert arahan == ["informasi_kebugaran"]


def test_info_tidak_tersedia_menawarkan_admin(client, palsu_model, palsu_gemini):
    palsu_model("informasi_gym", 0.9)
    palsu_gemini(jawaban="Untuk itu aku belum punya infonya, Kak.", tawarkan_admin=True)
    assert payloads(kirim(client, "jam buka pas ramadan?")) == ["menu:chat_admin"]


def test_pagar_gemini_menolak(client, palsu_model, palsu_gemini):
    palsu_model("informasi_gym", 0.74)  # model salah rute yakin
    palsu_gemini(relevan=False)
    r = kirim(client, "min jual pulsa juga ga?")
    assert r["action"] == "rejected" and r["gemini_relevan"] is False
    assert r["reply"] in T.G1_LUAR_TOPIK and payloads(r) == MENU
    log = client.get("/logs", params={"n": 1}).json()[0]
    assert log["intent_model"] == "informasi_gym" and log["gemini_relevan"] == 0


def test_gemini_gagal_pakai_cadangan(client, palsu_model, palsu_gemini):
    palsu_model("informasi_gym", 0.9)
    palsu_gemini(gagal=True)
    r = kirim(client, "kelas yoga ada hari apa")
    assert r["reply"] == T.I2_GAGAL and payloads(r) == ["menu:chat_admin"]
    assert r["rute"] == "cadangan" and r["sumber"] == "cadangan"


def test_luar_konteks_yakin_tanpa_gemini(client, palsu_model):
    palsu_model("luar_konteks", 0.8)
    r = kirim(client, "rekomendasi film horor dong")
    assert r["action"] == "rejected" and r["reply"] in T.G1_LUAR_TOPIK and payloads(r) == MENU
    r = kirim(client, "lutut aku bengkak abis jatuh dari motor")
    assert r["reply"] == T.G2_KESEHATAN and r["buttons"] == []


@pytest.mark.parametrize("teks, versi, ada_menu", [
    ("makasih ya min", T.D_TERIMA_KASIH, False),
    ("oke makasih, pamit dulu", T.D_TERIMA_KASIH, False),   # terima kasih menang atas pamit
    ("pamit dulu ya min", T.D_PAMIT, False),
    ("oke", T.D_KONFIRMASI, False),
    ("sip", T.D_KONFIRMASI, False),
])
def test_sapaan_berjenis(client, palsu_model, teks, versi, ada_menu):
    palsu_model("sapaan", 0.95)
    r = kirim(client, teks, first_name="Rei")
    assert r["reply"] in [T.isi(v, "Rei") for v in versi]
    assert (payloads(r) == MENU) is ada_menu


def test_sapaan_salam_waktu_dan_umum(client, palsu_model):
    palsu_model("sapaan", 0.95)
    r = kirim(client, "selamat pagi min", first_name="Rei")
    assert r["reply"].startswith("Selamat ") and r["reply"].endswith("Kak Rei! Ada yang bisa aku bantu?")
    assert payloads(r) == MENU
    r = kirim(client, "halo", user_id="telegram:99")  # tanpa nama
    assert r["reply"] == "Halo, Kak! Ada yang bisa aku bantu?" and payloads(r) == MENU


# ---------- rute ragu ----------

def test_ragu_bisnis_tombol_klarifikasi(client, palsu_model):
    palsu_model("informasi_gym", 0.40, luar_konteks=0.30, informasi_kebugaran=0.20, butuh_admin=0.10)
    r = kirim(client, "coach donni bisa bikinin program fat loss?")
    assert r["action"] == "clarify" and r["rute"] == "klarifikasi" and r["reply"] in T.H_PERTANYAAN
    # luar_konteks dilewati: tombol hanya intent bisnis, berurutan peluangnya
    assert payloads(r) == ["intent:informasi_gym", "intent:informasi_kebugaran", "intent:bukan_keduanya"]
    assert [b["label"] for b in r["buttons"]] == ["Info Gym", "Tips Kebugaran", "Bukan keduanya"]


def test_ragu_non_bisnis_ke_gemini_tidak_yakin(client, palsu_model, palsu_gemini):
    palsu_model("luar_konteks", 0.49, informasi_gym=0.3)
    arahan = palsu_gemini(relevan=False)
    r = kirim(client, "kereta bogor jakarta paling pagi jam berapa")
    assert arahan == ["tidak_yakin"] and r["rute"] == "gemini_ragu" and r["action"] == "rejected"


def test_tombol_klarifikasi_intent_paksa(client, palsu_model, palsu_gemini):
    palsu_model("informasi_gym", 0.40, informasi_kebugaran=0.38)
    arahan = palsu_gemini()
    r = kirim(client, "coach donni bisa bikinin program fat loss?", intent_paksa="informasi_kebugaran")
    assert arahan == ["informasi_kebugaran"] and r["intent"] == "informasi_kebugaran"
    assert r["pilihan_tombol"] == "informasi_kebugaran" and r["intent_model"] == "informasi_gym"
    log = client.get("/logs", params={"n": 1}).json()[0]
    assert log["pilihan_tombol"] == "informasi_kebugaran" and log["rute"] == "klarifikasi"


def test_tombol_bukan_keduanya(client, palsu_model):
    palsu_model("informasi_gym", 0.40, informasi_kebugaran=0.38)
    r = kirim(client, "coach donni bisa bikinin program fat loss?", intent_paksa="bukan_keduanya")
    assert r["reply"] == T.H_BUKAN_KEDUANYA and payloads(r) == MENU
    assert r["pilihan_tombol"] == "bukan_keduanya"


# ---------- menu ----------

def test_menu_start_member_baru_lalu_lama(client):
    r = client.post("/menu", json={"user_id": "telegram:5", "pilihan": "start", "first_name": "Rina"}).json()
    assert r["reply"].startswith("Halo, Kak Rina! 👋 Aku Prima, asisten virtual Prime Fitness Studio.") and payloads(r) == MENU
    r = client.post("/menu", json={"user_id": "telegram:5", "pilihan": "start"}).json()
    assert r["reply"] == "Halo lagi, Kak Rina! Ada yang bisa aku bantu?" and payloads(r) == MENU


def test_menu_info_tips_dan_cek(client):
    def menu(p):
        return client.post("/menu", json={"user_id": "telegram:6", "pilihan": p}).json()
    assert menu("info_gym")["reply"] == T.INFO_GYM_MENU
    assert menu("tips_kebugaran")["reply"] == T.TIPS_KEBUGARAN_MENU
    r = menu("cek_membership")
    assert r["reply"] == T.E1_BELUM_TERHUBUNG and payloads(r) == ["kontak:bagikan"] and r["action"] == "need_phone"
