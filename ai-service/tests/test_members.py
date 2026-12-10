"""Uji data member dari web, status E1-E8, nama panggilan, dan log lama."""
import sqlite3
from datetime import date, timedelta

import pytest
from conftest import ANDI, BUDI, DEWI, HARI_INI, SITI, kirim, payloads

from app import config, db, members
from app import templates as T


def test_ke_tanggal():
    assert members.ke_tanggal("2027-01-04") == date(2027, 1, 4)
    assert members.ke_tanggal("2027-01-04 00:00:00") == date(2027, 1, 4)
    assert members.ke_tanggal("4/1/2027") == date(2027, 1, 4)
    assert members.ke_tanggal("Pending") is None and members.ke_tanggal(None) is None


@pytest.mark.parametrize("no_hp", ["081234567890", "+62 812-3456-7890", "6281234567890", "81234567890"])
def test_normalisasi_hp(no_hp):
    assert members.normalisasi_hp(no_hp) == "6281234567890"


@pytest.mark.parametrize("sisa, kode", [
    (30, "E3"), (4, "E3"), (3, "E4"), (1, "E4"), (0, "E5"),
    (-1, "E6"), (-30, "E6"), (-31, "E7"), (-90, "E7"),
])
def test_batas_status(sisa, kode):
    m = {"berakhir": HARI_INI + timedelta(days=sisa)}
    assert members.status_member(m, HARI_INI)["kode"] == kode


def test_status_tanpa_tanggal_seperti_tidak_ditemukan():
    assert members.status_member({"berakhir": None})["kode"] == "E8"


@pytest.mark.parametrize("nama, fn, hasil", [
    ("PAK BUDI SANTOSO", "Rei", "Budi"),
    ("mbak siti aminah", None, "Siti"),
    ("Bu. Dewi", None, "Dewi"),
    (None, "rina", "Rina"),
    (None, "Kak Joko", "Joko"),
    (None, "123", None),
    (None, "A", None),
    (None, "x" * 21, None),
    (None, None, None),
])
def test_nama_panggilan(nama, fn, hasil):
    assert members.nama_panggilan({"nama": nama} if nama else None, fn) == hasil


def test_tanpa_nama_menjadi_halo_kak():
    assert T.isi(T.D_UMUM, None) == "Halo, Kak! Ada yang bisa aku bantu?"
    assert T.format_tanggal(date(2026, 12, 20)) == "20 Desember 2026"


def test_bukan_member_diarahkan_ke_admin(client, palsu_model):
    palsu_model("periksa_status_membership", 0.99)
    r = kirim(client, "membership aku masih aktif ga", user_id="web:22")
    assert r["action"] == "bukan_member" and r["reply"] == T.E1_BELUM_TERHUBUNG
    assert payloads(r) == ["menu:chat_admin"]


def test_data_member_dari_web_dan_cek_status(client, palsu_model):
    palsu_model("periksa_status_membership", 0.99)
    r = kirim(client, "sisa brp hari lg", user_id="web:22", member=SITI, first_name="Sitii")
    tanggal = T.format_tanggal(HARI_INI + timedelta(days=2))
    assert r["sumber"] == "sistem" and f"tinggal **2 hari lagi** (sampai {tanggal})" in r["reply"]
    assert payloads(r) == ["menu:chat_admin"]
    # tanpa field member: data terakhir tetap dipakai
    assert kirim(client, "cek member", user_id="web:22")["reply"].startswith("Membership Kakak tinggal")
    # member=null eksplisit: dianggap bukan member lagi
    assert kirim(client, "cek member", user_id="web:22", member=None)["action"] == "bukan_member"


def test_status_aktif_expired_dan_pending(client, palsu_model):
    palsu_model("periksa_status_membership", 0.99)
    r = kirim(client, "cek member", user_id="web:31", member=BUDI)
    assert r["reply"].startswith("Membership Kakak aktif sampai **") and r["buttons"] == []
    r = kirim(client, "cek member", user_id="web:33", member=ANDI)
    assert "sudah berakhir sejak" in r["reply"] and "tanpa daftar ulang" in r["reply"]
    assert kirim(client, "cek member", user_id="web:34", member=DEWI)["reply"] == T.E8_TIDAK_DITEMUKAN


def test_nama_dari_data_member(client):
    r = client.post("/menu", json={"user_id": "web:31", "pilihan": "start", "member": BUDI}).json()
    assert r["reply"].startswith("Halo, Kak Budi!")


def test_kolom_log_ditambah_tanpa_menghapus_data(tmp_path, monkeypatch):
    path = tmp_path / "lama.db"
    with sqlite3.connect(path) as con:
        con.execute("CREATE TABLE log_percakapan (id INTEGER PRIMARY KEY AUTOINCREMENT, waktu TEXT NOT NULL,"
                    " user_id TEXT NOT NULL, pesan TEXT NOT NULL, intent TEXT, confidence REAL, balasan TEXT,"
                    " action TEXT, sumber TEXT, durasi_ms INTEGER)")
        con.execute("INSERT INTO log_percakapan (waktu, user_id, pesan) VALUES ('2026-12-01', 'a', 'lama')")
    monkeypatch.setattr(config, "DB_PATH", path)
    db.siapkan()
    db.siapkan()  # aman dijalankan berulang
    with sqlite3.connect(path) as con:
        kolom = {r[1] for r in con.execute("PRAGMA table_info(log_percakapan)")}
        assert con.execute("SELECT pesan FROM log_percakapan").fetchone()[0] == "lama"
    assert {"intent_model", "rute", "pilihan_tombol", "gemini_relevan"} <= kolom
