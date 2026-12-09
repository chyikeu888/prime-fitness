"""Uji pengingat membership P1-P4 (Aturan Pengingat Otomatis.md)."""
from datetime import timedelta

import pytest

from app import templates as T
from conftest import MEMBER_FIKTIF

# Member kedua (Siti) yang dipakai di semua uji ini
AKHIR = MEMBER_FIKTIF[1][2]


def _due(client, selisih):
    tanggal = (AKHIR + timedelta(days=selisih)).isoformat()
    return client.get("/reminders/due", params={"tanggal": tanggal}).json()


@pytest.fixture()
def siti(client):
    client.post("/link-account", json={"user_id": "telegram:22", "no_hp": "081200000002"})
    return client


@pytest.mark.parametrize("selisih, kode", [
    (-3, "P1"), (-1, "P1"), (5, "P2"), (19, "P2"), (20, "P3"), (29, "P3"), (60, "P4"), (89, "P4"),
])
def test_rentang_pengingat(siti, selisih, kode):
    due = _due(siti, selisih)
    assert [(d["user_id"], d["jenis"]) for d in due] == [("telegram:22", kode)]
    assert due[0]["message_kind"] == "pengingat"
    assert due[0]["buttons"] == [{"label": "Chat Admin", "payload": "menu:chat_admin"}]


@pytest.mark.parametrize("selisih", [-5, -4, 0, 1, 4, 30, 59, 90])
def test_di_luar_rentang_tidak_dikirim(siti, selisih):
    assert _due(siti, selisih) == []


def test_teks_sesuai_dokumen(siti):
    tgl = T.format_tanggal(AKHIR)
    batas = T.format_tanggal(AKHIR + timedelta(days=30))
    assert _due(siti, -3)[0]["text"] == (
        f"Halo, Kak Siti! 🔔 Masa aktif membership Kakak di Prime Fitness Studio berakhir 3 hari lagi, "
        f"tanggal {tgl}.\nYuk perpanjang supaya latihannya tidak terputus. Cukup datang ke bagian "
        f"administrasi dan tunjukkan ID member Kakak.")
    assert f"sudah berakhir sejak {tgl}." in _due(siti, 5)[0]["text"]
    assert f"tanpa biaya administrasi sampai {batas}." in _due(siti, 5)[0]["text"]
    assert f"tinggal 10 hari lagi, sampai {batas}." in _due(siti, 20)[0]["text"]


def test_sekali_per_tanggal_berakhir(siti):
    for d in _due(siti, -3):
        siti.post("/reminders/sent", json={k: d[k] for k in ("user_id", "jenis", "berakhir")})
    assert _due(siti, -2) == []
    assert [d["jenis"] for d in _due(siti, 6)] == ["P2"]


def test_akun_belum_terhubung_tidak_diingatkan(client):
    assert _due(client, -3) == []
