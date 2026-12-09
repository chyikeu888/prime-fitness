"""Uji data member (Excel/JSON), status E3-E9, nama panggilan, dan log lama."""
import os
import sqlite3
from datetime import date, timedelta

import pytest
from conftest import HARI_INI, MEMBER_FIKTIF, kirim, payloads, tulis_xlsx

from app import config, db, members
from app import templates as T


def test_baca_xlsx_header_dan_kolom(member_xlsx):
    data = members.semua()
    assert [m["nama"] for m in data] == [b[0] for b in MEMBER_FIKTIF]
    assert data[0]["no_member"] == "PF-T001" and data[0]["berakhir"] == MEMBER_FIKTIF[0][2]
    assert data[3]["berakhir"] is None  # Pending
    assert members.cari_member_hp("+62 812-0000-0002")["nama"] == "Siti Aminah"
    assert members.cari_member_hp("081200000003")["nama"] == "Andi Pratama"


def test_xlsx_dimuat_ulang_bila_berubah(member_xlsx):
    assert members.cari_member_hp("081200000002")["berakhir"] == MEMBER_FIKTIF[1][2]
    baru = [list(b) for b in MEMBER_FIKTIF]
    baru[1][2] = date(2027, 3, 1)
    tulis_xlsx(member_xlsx, baru)
    st = os.stat(member_xlsx)
    os.utime(member_xlsx, (st.st_atime, st.st_mtime + 5))
    assert members.cari_member_hp("081200000002")["berakhir"] == date(2027, 3, 1)


def test_format_json_lama_tetap_didukung(monkeypatch):
    monkeypatch.setattr(config, "MEMBER_PATH", config.BASE_DIR / "data" / "member_tiruan.json")
    m = members.cari_member_hp("081234567801")
    assert m["nama"] == "Budi Santoso" and isinstance(m["berakhir"], date)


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


def test_hubungkan_akun_dan_cek_status(client, palsu_model):
    palsu_model("periksa_status_membership", 0.99)
    r = kirim(client, "membership aku masih aktif ga", user_id="telegram:22")
    assert r["action"] == "need_phone" and payloads(r) == ["kontak:bagikan"]

    r = client.post("/link-account", json={"user_id": "telegram:22", "no_hp": "6281200000002",
                                           "milik_sendiri": False}).json()
    assert r["linked"] is False and r["reply"] == T.E9_KONTAK_ORANG_LAIN

    r = client.post("/link-account", json={"user_id": "telegram:22", "no_hp": "0899999"}).json()
    assert r["linked"] is False and r["reply"] == T.E8_TIDAK_DITEMUKAN and payloads(r) == ["menu:chat_admin"]

    r = client.post("/link-account", json={"user_id": "telegram:22", "no_hp": "+6281200000002",
                                           "first_name": "Sitii"}).json()
    tanggal = T.format_tanggal(MEMBER_FIKTIF[1][2])
    assert r["linked"] and r["reply"].startswith("Makasih, Kak Siti, nomornya sudah tersambung.")
    assert f"tinggal **2 hari lagi** (sampai {tanggal})" in r["reply"] and payloads(r) == ["menu:chat_admin"]

    r = kirim(client, "sisa brp hari lg", user_id="telegram:22")
    assert r["sumber"] == "sistem" and r["reply"].startswith("Membership Kakak tinggal")


def test_status_aktif_expired_dan_pending(client, palsu_model):
    palsu_model("periksa_status_membership", 0.99)
    for uid, hp in [("telegram:31", "081200000001"), ("telegram:33", "081200000003"),
                    ("telegram:34", "081200000004")]:
        client.post("/link-account", json={"user_id": uid, "no_hp": hp})
    r = kirim(client, "cek member", user_id="telegram:31")
    assert r["reply"].startswith("Membership Kakak aktif sampai **") and r["buttons"] == []
    r = kirim(client, "cek member", user_id="telegram:33")
    assert "sudah berakhir sejak" in r["reply"] and "tanpa daftar ulang" in r["reply"]
    assert kirim(client, "cek member", user_id="telegram:34")["reply"] == T.E8_TIDAK_DITEMUKAN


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
