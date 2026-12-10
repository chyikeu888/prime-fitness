"""Fixture bersama. Semua tes berjalan tanpa internet: Gemini selalu dipalsukan.

Data member dibuat sementara (nama dan nomor fiktif), bukan data member asli.
"""
from datetime import date, datetime, timedelta

import openpyxl
import pytest
from fastapi.testclient import TestClient

from app import config, handoff, intent as model_intent, llm, wa_fonnte
from app.main import app

HARI_INI = date.today()

# (nama, no member, tanggal berakhir, no telepon) - semuanya fiktif
MEMBER_FIKTIF = [
    ("PAK BUDI SANTOSO", "PF-T001", HARI_INI + timedelta(days=20), "0812-0000-0001"),
    ("Siti Aminah", "PF-T002", HARI_INI + timedelta(days=2), "+62 812 0000 0002"),
    ("Andi Pratama", "PF-T003", HARI_INI - timedelta(days=10), "6281200000003"),
    ("Dewi Lestari", "PF-T004", None, "081200000004"),  # Pending, tanpa tanggal
]


def tulis_xlsx(path, baris_member):
    """Meniru bentuk file simulasi: judul, baris kosong, header (ada spasi di ujung), kolom rumus."""
    wb = openpyxl.Workbook()
    ws = wb.active
    ws.append(["DATA MEMBER (FIKTIF)"])
    ws.append([])
    ws.append(["NAMA", "NO MEMBER", "TANGGAL AKTIF", "KETERANGAN", "MASA AKTIF", "NO TELEPHONE ", "SKENARIO"])
    for i, (nama, no, akhir, hp) in enumerate(baris_member, start=4):
        tgl = datetime.combine(akhir, datetime.min.time()) if akhir else "Pending"
        ws.append([nama, no, tgl, f'=IF(C{i}>=TODAY(),"Aktif","Expired")', f"=DAYS(C{i},TODAY())", hp, "uji"])
    wb.save(path)


@pytest.fixture()
def member_xlsx(tmp_path, monkeypatch):
    path = tmp_path / "member_uji.xlsx"
    tulis_xlsx(path, MEMBER_FIKTIF)
    monkeypatch.setattr(config, "MEMBER_PATH", path)
    return path


@pytest.fixture()
def client(tmp_path, member_xlsx, monkeypatch):
    monkeypatch.setattr(config, "DB_PATH", tmp_path / "uji.db")
    monkeypatch.setattr(handoff, "jam_layanan_admin", lambda *a, **k: True)
    monkeypatch.setattr(llm, "jawab", lambda *a, **k: pytest.fail("Gemini tidak boleh dipanggil"))
    # WA: isi .env asli tidak ikut terbaca, dan Fonnte sungguhan tidak pernah dipanggil saat tes
    monkeypatch.setattr(config, "FONNTE_TOKEN", "")
    monkeypatch.setattr(config, "WA_ADMIN", "")
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [])
    monkeypatch.setattr(wa_fonnte.httpx, "post", lambda *a, **k: pytest.fail("Fonnte tidak boleh dipanggil"))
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


def kirim(client, teks, user_id="telegram:1", **lain):
    return client.post("/chat", json={"user_id": user_id, "text": teks, **lain}).json()


def payloads(r):
    return [b["payload"] for b in r["buttons"]]
