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
