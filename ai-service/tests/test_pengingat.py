"""Uji pengingat membership. Jalankan: python -m pytest -q"""
from datetime import date

import pytest
from fastapi.testclient import TestClient

from app.main import app


@pytest.fixture()
def client(tmp_path):
    from app import config
    config.DB_PATH = tmp_path / "uji_pengingat.db"
    with TestClient(app) as c:
        yield c


def test_jadwal_dan_sekali_kirim(client):
    # Siti berakhir 2026-12-10, Andi 2026-11-15
    client.post("/link-account", json={"user_id": "telegram:222", "no_hp": "6281234567802"})
    client.post("/link-account", json={"user_id": "telegram:333", "no_hp": "6281234567803"})

    assert client.get("/reminders/due", params={"tanggal": "2026-11-01"}).json() == []
    due = client.get("/reminders/due", params={"tanggal": "2026-12-07"}).json()
    jenis = {(d["user_id"], d["jenis"]) for d in due}
    assert ("telegram:222", "H-3") in jenis and ("telegram:333", "+20") in jenis
    assert "3 hari lagi" in next(d for d in due if d["jenis"] == "H-3")["text"]

    for d in due:
        client.post("/reminders/sent", json={k: d[k] for k in ("user_id", "jenis", "berakhir")})
    assert client.get("/reminders/due", params={"tanggal": "2026-12-08"}).json() == []

    due = client.get("/reminders/due", params={"tanggal": "2026-12-16"}).json()
    assert [(d["user_id"], d["jenis"]) for d in due] == [("telegram:222", "+5")]


def test_akun_belum_terhubung_tidak_diingatkan(client):
    assert client.get("/reminders/due", params={"tanggal": "2026-12-07"}).json() == []
