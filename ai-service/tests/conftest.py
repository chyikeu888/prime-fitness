"""Fixture bersama. Semua tes berjalan tanpa internet: Gemini selalu dipalsukan.

Data member dibuat sementara (nama dan nomor fiktif), bukan data member asli. Di produksi, web
mengirim data member yang sedang login di field `member`.
"""
from datetime import date, timedelta

import pytest
from fastapi.testclient import TestClient

from app import config, handoff, intent as model_intent, llm
from app.main import app

HARI_INI = date.today()


def data_member(nama, no, akhir, hp, status="active"):
    return {"nama": nama, "no_member": no, "berakhir": akhir.isoformat() if akhir else None, "no_hp": hp,
            "status": status}


# semuanya fiktif
BUDI = data_member("PAK BUDI SANTOSO", "PF-T001", HARI_INI + timedelta(days=20), "0812-0000-0001")
SITI = data_member("Siti Aminah", "PF-T002", HARI_INI + timedelta(days=2), "+62 812 0000 0002")
ANDI = data_member("Andi Pratama", "PF-T003", HARI_INI - timedelta(days=10), "6281200000003")
DEWI = data_member("Dewi Lestari", "PF-T004", None, "081200000004", "pending")  # belum aktif


@pytest.fixture()
def client(tmp_path, monkeypatch):
    monkeypatch.setattr(config, "DB_PATH", tmp_path / "uji.db")
    monkeypatch.setattr(handoff, "jam_layanan_admin", lambda *a, **k: True)
    monkeypatch.setattr(llm, "jawab", lambda *a, **k: pytest.fail("Gemini tidak boleh dipanggil"))
    monkeypatch.setattr(config, "ADMIN_API_KEY", "")  # isi .env asli tidak ikut terbaca
    with TestClient(app) as c:
        yield c


@pytest.fixture()
def palsu_model(monkeypatch):
    """Atur hasil model: palsu_model('informasi_gym', 0.9, informasi_kebugaran=0.05, ...)."""
    def atur(intent, conf, **lain):
        prob = {"informasi_gym": 0.0, "informasi_kebugaran": 0.0, "periksa_status_membership": 0.0,
                "butuh_admin": 0.0, "sapaan": 0.0, "luar_konteks": 0.0, **lain, intent: conf}
        urut = sorted(prob.items(), key=lambda kv: kv[1], reverse=True)
        hasil = {"intent": intent, "confidence": conf, "is_confident": conf >= model_intent.ambang(),
                 "top3": [{"intent": k, "peluang": v} for k, v in urut[:3]], "probabilities": prob}
        monkeypatch.setattr(model_intent, "tebak", lambda teks: hasil)
    return atur


@pytest.fixture()
def palsu_gemini(monkeypatch):
    """Atur hasil Gemini dan catat arahan yang dipakai."""
    panggilan = []

    def atur(relevan=True, jawaban="Jawaban Gemini.", tawarkan_admin=False, gagal=False):
        def jawab(pesan, arahan):
            panggilan.append(arahan)
            if gagal:
                return llm.HasilLLM(error="429 kuota habis")
            return llm.HasilLLM(relevan=relevan, jawaban=jawaban if relevan else "",
                                tawarkan_admin=tawarkan_admin)
        monkeypatch.setattr(llm, "jawab", jawab)
        return panggilan
    return atur


def kirim(client, teks, user_id="web:1", **lain):
    return client.post("/chat", json={"user_id": user_id, "text": teks, **lain}).json()


def payloads(r):
    return [b["payload"] for b in r["buttons"]]
