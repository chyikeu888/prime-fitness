"""Uji tanpa internet: Gemini dipalsukan. Jalankan: python -m pytest -q"""
import pytest
from fastapi.testclient import TestClient

from app import llm
from app.main import app
from app.preprocess import bersihkan


@pytest.fixture(scope="module")
def client(tmp_path_factory):
    from app import config
    config.DB_PATH = tmp_path_factory.mktemp("db") / "uji.db"
    with TestClient(app) as c:
        yield c


def test_preprocess_sama_dengan_notebook():
    # contoh keluaran yang tercetak di notebook
    assert bersihkan("Kak, gym buka jam brp??") == "kakak gym buka jam berapa"
    assert bersihkan("udh bayar tp member blm aktif 😡") == "sudah bayar tapi member belum aktif"
    assert bersihkan("makasih min 🙏") == "terima kasih admin"


def test_health(client):
    r = client.get("/health").json()
    assert r["status"] == "ok" and r["model_loaded"]


def test_input_kosong_dan_kepanjangan(client):
    assert client.post("/chat", json={"user_id": "t:1", "text": "   "}).json()["error"]["code"] == "INVALID_INPUT"
    assert client.post("/chat", json={"user_id": "t:1", "text": "a" * 501}).status_code == 400
    assert client.post("/chat", json={"text": "halo"}).json()["error"]["code"] == "VALIDATION_ERROR"


def test_template_tanpa_gemini(client, monkeypatch):
    monkeypatch.setattr(llm, "jawab", lambda *a, **k: pytest.fail("Gemini tidak boleh dipanggil"))
    r = client.post("/chat", json={"user_id": "t:1", "text": "AC di ruang gym rusak, panas banget"}).json()
    assert r["intent"] == "keluhan" and r["action"] == "handoff_admin"
    r = client.post("/chat", json={"user_id": "t:1", "text": "siapa presiden indonesia"}).json()
    assert r["action"] == "rejected"


def test_gemini_dipakai_dan_cadangan(client, monkeypatch):
    monkeypatch.setattr(llm, "jawab", lambda *a, **k: ("Buka 08.00-22.00 kak", None))
    r = client.post("/chat", json={"user_id": "t:1", "text": "gym buka jam berapa ya kak?"}).json()
    assert r["intent"] == "info_gym" and r["sumber"] == "gemini"
    monkeypatch.setattr(llm, "jawab", lambda *a, **k: (None, "429 kuota habis"))
    r = client.post("/chat", json={"user_id": "t:1", "text": "gym buka jam berapa ya kak?"}).json()
    assert r["sumber"] == "cadangan" and "08.00" in r["reply"]


def test_log_tercatat(client):
    assert len(client.get("/logs").json()) >= 1


@pytest.mark.parametrize("teks, awal", [
    ("halo kak", "Halo kak"),
    ("makasih min", "Sama-sama"),
    ("oke", "Siap kak"),
    ("selesai", "Siap kak"),
    ("assalamualaikum min", "Waalaikumsalam"),
])
def test_basa_basi_sesuai_konteks(client, monkeypatch, teks, awal):
    monkeypatch.setattr(llm, "jawab", lambda *a, **k: pytest.fail("Gemini tidak boleh dipanggil"))
    r = client.post("/chat", json={"user_id": "t:1", "text": teks}).json()
    assert r["intent"] == "basa_basi" and r["reply"].startswith(awal)


def test_tombol_intent_paksa(client, monkeypatch):
    monkeypatch.setattr(llm, "jawab", lambda *a, **k: ("harga paket ...", None))
    r = client.post("/chat", json={"user_id": "t:9", "text": "Daftar member", "intent_paksa": "pendaftaran"}).json()
    assert r["intent"] == "pendaftaran" and r["confidence"] == 1.0


def test_hubungkan_akun_lewat_nomor(client):
    r = client.post("/chat", json={"user_id": "telegram:222", "text": "member aku sampai kapan ya?"}).json()
    assert r["action"] == "need_phone"
    r = client.post("/link-account", json={"user_id": "telegram:222", "no_hp": "+62 812-3456-7802"}).json()
    assert r["linked"] and r["nama"] == "Siti Aminah"
    r = client.post("/chat", json={"user_id": "telegram:222", "text": "member aku sampai kapan ya?"}).json()
    assert r["sumber"] == "sistem" and "Siti" in r["reply"]
    assert client.post("/link-account", json={"user_id": "telegram:333", "no_hp": "08999"}).json()["linked"] is False


def test_tindak_lanjut_balasan_admin(client, monkeypatch):
    monkeypatch.setattr(llm, "jawab", lambda *a, **k: None)
    r = client.post("/chat", json={"user_id": "telegram:333", "text": "AC di ruang latihan mati",
                                   "intent_paksa": "keluhan"}).json()
    assert r["action"] == "handoff_admin" and r["handoff_id"]
    assert client.post("/handoff/notif", json={"handoff_id": r["handoff_id"], "admin_msg_id": 9001}).json()["ok"]
    assert client.get("/handoff", params={"status": "Baru"}).json()[0]["log_id"] == r["handoff_id"]

    b = client.post("/handoff/reply", json={"admin_msg_id": 9001, "text": "Siap kak, teknisi datang sore ini"})
    assert b.json() == {"user_id": "telegram:333", "handoff_id": r["handoff_id"], "status": "Selesai"}
    t = [x for x in client.get("/handoff").json() if x["log_id"] == r["handoff_id"]][0]
    assert t["status"] == "Selesai" and "teknisi" in t["balasan_admin"]
    assert client.get("/logs", params={"n": 1}).json()[0]["action"] == "admin_reply"
    # reply ke pesan yang bukan notifikasi
    assert client.post("/handoff/reply", json={"admin_msg_id": 1, "text": "halo"}).status_code == 404
