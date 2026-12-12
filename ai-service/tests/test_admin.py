"""Uji tiket dan mode admin (F1-F7, K1-K4)."""
import sqlite3
from datetime import datetime, timedelta

import pytest
from conftest import BUDI, kirim, payloads

from app import config, handoff, intent as model_intent
from app import templates as T


@pytest.fixture()
def model_dilarang(monkeypatch):
    """Selama mode admin, model tidak boleh dipanggil."""
    def aktifkan():
        monkeypatch.setattr(model_intent, "tebak", lambda teks: pytest.fail("Model tidak boleh dipanggil"))
    return aktifkan


def test_keluhan_membuka_tiket_dan_mode_admin(client, palsu_model, model_dilarang):
    palsu_model("butuh_admin", 0.93)
    r = kirim(client, "min ac di ruang cardio mati", user_id="web:7", nama_lengkap="Rina Putri",
              username="rina_x", first_name="Rina")
    assert r["action"] == "handoff_admin" and r["mode_admin"] is True
    assert r["reply"] == T.F1_KELUHAN and payloads(r) == ["admin:kembali"]
    k1 = r["admin_notif"]
    tiket = r["handoff_id"]
    assert k1["jenis"] == "K1" and k1["tiket_id"] == tiket
    assert "Nama: Rina Putri (@rina_x)" in k1["text"] and "Membership: belum terhubung" in k1["text"]
    assert 'Pesan: "min ac di ruang cardio mati"' in k1["text"]
    assert [b["payload"] for b in k1["buttons"]] == ["url:https://t.me/rina_x", f"admin:selesai:{tiket}"]

    model_dilarang()
    r = kirim(client, "oke min makasih", user_id="web:7")
    assert r["action"] == "teruskan_admin" and r["reply"] == "" and r["mode_admin"] is True
    assert r["admin_notif"]["jenis"] == "K2" and r["admin_notif"]["text"] == '**Rina Putri:** "oke min makasih"'
    assert [b["payload"] for b in r["admin_notif"]["buttons"]] == [f"admin:selesai:{tiket}"]
    assert client.get("/handoff", params={"status": "Baru"}).json()[0]["log_id"] == tiket


def test_member_kembali_ke_asisten(client, palsu_model):
    palsu_model("butuh_admin", 0.93)
    kirim(client, "mau komplain", user_id="web:9", nama_lengkap="Budi")
    r = client.post("/handoff/end", json={"oleh": "member", "user_id": "web:9"}).json()
    assert r["reply"] == T.F4_KEMBALI and r["mode_admin"] is False
    assert r["admin_notif"]["text"] == T.K4_KEMBALI.format(nama="Budi")
    palsu_model("sapaan", 0.95)
    assert kirim(client, "makasih", user_id="web:9")["action"] == "answered"


def test_tombol_chat_admin_dan_tandai_selesai(client, model_dilarang):
    r = client.post("/handoff/start", json={"user_id": "web:10", "first_name": "Tono"}).json()
    assert r["reply"] == T.F2_MINTA_PESAN and r["mode_admin"] is True and r["buttons"] == []
    model_dilarang()
    r = kirim(client, "bisa cuti membership 2 minggu?", user_id="web:10")
    assert r["action"] == "teruskan_admin" and r["reply"] == T.F2_DITERUSKAN
    assert payloads(r) == ["admin:kembali"] and r["admin_notif"]["jenis"] == "K1"
    tiket = r["handoff_id"]

    r = client.post("/handoff/end", json={"oleh": "admin", "tiket_id": tiket}).json()
    assert r["user_id"] == "web:10" and r["reply"] == T.isi(T.F5_SELESAI, "Tono")
    assert r["status"] == "Selesai" and r["sudah_selesai"] is False
    assert client.get("/handoff/status", params={"user_id": "web:10"}).json()["mode_admin"] is False
    assert client.get("/handoff", params={"status": "Selesai"}).json()[0]["log_id"] == tiket


def test_mode_admin_berakhir_setelah_diam_2_jam(client, palsu_model):
    palsu_model("butuh_admin", 0.93)
    kirim(client, "treadmill bunyi", user_id="web:11")
    lama = (datetime.now() - timedelta(hours=config.BATAS_DIAM_ADMIN_JAM, minutes=1)).isoformat(timespec="seconds")
    with sqlite3.connect(config.DB_PATH) as con:
        con.execute("UPDATE sesi_admin SET terakhir_aktif=? WHERE user_id='web:11'", (lama,))
    palsu_model("sapaan", 0.95)
    r = kirim(client, "halo", user_id="web:11")
    assert r["action"] == "answered" and r["mode_admin"] is False  # tanpa pesan pemberitahuan (F6)


def test_di_luar_jam_layanan_admin(client, palsu_model, monkeypatch):
    monkeypatch.setattr(handoff, "jam_layanan_admin", lambda *a, **k: False)
    palsu_model("butuh_admin", 0.93)
    r = kirim(client, "ac mati", user_id="web:12")
    assert r["reply"] == T.F7_DI_LUAR_JAM and payloads(r) == ["admin:kembali"]


def test_status_membership_di_notifikasi_admin(client, palsu_model):
    palsu_model("butuh_admin", 0.93)
    k1 = kirim(client, "mau ngobrol sama admin", user_id="web:14", member=BUDI)["admin_notif"]
    assert "Nama: PAK BUDI SANTOSO" in k1["text"] and "Membership: aktif s.d. " in k1["text"]
    assert [b["label"] for b in k1["buttons"]] == ["Tandai selesai"]  # tanpa username, tanpa Buka chat


def test_non_teks_di_luar_mode_admin_dijawab_i3(client, model_dilarang):
    model_dilarang()
    r = client.post("/chat", json={"user_id": "web:15", "jenis": "stiker"}).json()
    assert r["reply"] == T.I3_NON_TEKS and payloads(r) == ["menu:chat_admin"] and r["action"] == "non_teks"


def test_non_teks_di_mode_admin_diteruskan(client, model_dilarang):
    client.post("/handoff/start", json={"user_id": "web:16", "nama_lengkap": "Tono"})
    model_dilarang()
    r = client.post("/chat", json={"user_id": "web:16", "jenis": "foto", "text": "ini lokernya"}).json()
    assert r["action"] == "teruskan_admin" and 'Pesan: "[foto] ini lokernya"' in r["admin_notif"]["text"]
    r = client.post("/chat", json={"user_id": "web:16", "jenis": "file"}).json()
    assert r["admin_notif"]["text"] == '**Tono:** "[file]"'


@pytest.mark.parametrize("pilihan, awal", [("start", "Halo lagi"), ("menu", "Halo lagi"),
                                           ("info_gym", "Ini info singkat"), ("tips_kebugaran", "Mau tanya apa")])
def test_menu_mengakhiri_mode_admin_dengan_k4(client, palsu_model, pilihan, awal):
    palsu_model("butuh_admin", 0.93)
    kirim(client, "mau komplain", user_id="web:17", nama_lengkap="Tono")
    r = client.post("/menu", json={"user_id": "web:17", "pilihan": pilihan}).json()
    assert r["reply"].startswith(awal) and r["reply"] != T.F4_KEMBALI and r["mode_admin"] is False
    assert r["admin_notif"]["jenis"] == "K4" and r["admin_notif"]["text"] == T.K4_KEMBALI.format(nama="Tono")
    assert client.get("/handoff/status", params={"user_id": "web:17"}).json()["mode_admin"] is False
    palsu_model("sapaan", 0.95)
    assert kirim(client, "makasih", user_id="web:17")["action"] == "answered"


def test_menu_tanpa_tiket_tidak_mengirim_k4(client):
    client.post("/handoff/start", json={"user_id": "web:18"})  # belum menulis pesan untuk admin
    r = client.post("/menu", json={"user_id": "web:18", "pilihan": "menu"}).json()
    assert r["admin_notif"] is None and r["mode_admin"] is False
