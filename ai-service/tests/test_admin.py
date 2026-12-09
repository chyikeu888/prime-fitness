"""Uji tiket dan mode admin (F1-F7, K1-K4)."""
import sqlite3
from datetime import datetime, timedelta

import pytest
from conftest import kirim, payloads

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
    r = kirim(client, "min ac di ruang cardio mati", user_id="telegram:7", nama_lengkap="Rina Putri",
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
    r = kirim(client, "oke min makasih", user_id="telegram:7")
    assert r["action"] == "teruskan_admin" and r["reply"] == "" and r["mode_admin"] is True
    assert r["admin_notif"]["jenis"] == "K2" and r["admin_notif"]["text"] == '**Rina Putri:** "oke min makasih"'
    assert [b["payload"] for b in r["admin_notif"]["buttons"]] == [f"admin:selesai:{tiket}"]
    assert client.get("/handoff", params={"status": "Baru"}).json()[0]["log_id"] == tiket


def test_balasan_admin_lewat_reply(client, palsu_model):
    palsu_model("butuh_admin", 0.93)
    tiket = kirim(client, "lokernya rusak", user_id="telegram:8")["handoff_id"]
    assert client.post("/handoff/notif", json={"tiket_id": tiket, "admin_msg_id": 501}).json()["ok"]
    k2 = kirim(client, "nomor 12", user_id="telegram:8")["admin_notif"]
    assert client.post("/handoff/notif", json={"tiket_id": k2["tiket_id"], "admin_msg_id": 502}).json()["ok"]

    for msg_id in (501, 502):  # reply ke K1 maupun K2
        r = client.post("/handoff/reply", json={"admin_msg_id": msg_id, "text": "Siap, dicek sore ini"}).json()
        assert r["user_id"] == "telegram:8" and r["reply"] == "**Admin Prime Fitness Studio:**\nSiap, dicek sore ini"
        assert r["status"] == "Baru"  # balasan tidak menutup tiket
    assert client.post("/handoff/reply", json={"admin_msg_id": 1, "text": "halo"}).status_code == 404
    assert client.get("/logs", params={"n": 1}).json()[0]["action"] == "admin_reply"


def test_member_kembali_ke_asisten(client, palsu_model):
    palsu_model("butuh_admin", 0.93)
    kirim(client, "mau komplain", user_id="telegram:9", nama_lengkap="Budi")
    r = client.post("/handoff/end", json={"oleh": "member", "user_id": "telegram:9"}).json()
    assert r["reply"] == T.F4_KEMBALI and r["mode_admin"] is False
    assert r["admin_notif"]["text"] == T.K4_KEMBALI.format(nama="Budi")
    palsu_model("sapaan", 0.95)
    assert kirim(client, "makasih", user_id="telegram:9")["action"] == "answered"


def test_tombol_chat_admin_dan_tandai_selesai(client, model_dilarang):
    r = client.post("/handoff/start", json={"user_id": "telegram:10", "first_name": "Tono"}).json()
    assert r["reply"] == T.F2_MINTA_PESAN and r["mode_admin"] is True and r["buttons"] == []
    model_dilarang()
    r = kirim(client, "bisa cuti membership 2 minggu?", user_id="telegram:10")
    assert r["action"] == "teruskan_admin" and r["reply"] == T.F2_DITERUSKAN
    assert payloads(r) == ["admin:kembali"] and r["admin_notif"]["jenis"] == "K1"
    tiket = r["handoff_id"]
    client.post("/handoff/notif", json={"tiket_id": tiket, "admin_msg_id": 777})

    r = client.post("/handoff/end", json={"oleh": "admin", "admin_msg_id": 777}).json()
    assert r["user_id"] == "telegram:10" and r["reply"] == T.isi(T.F5_SELESAI, "Tono")
    assert r["status"] == "Selesai" and r["sudah_selesai"] is False
    assert client.get("/handoff/status", params={"user_id": "telegram:10"}).json()["mode_admin"] is False
    assert client.get("/handoff", params={"status": "Selesai"}).json()[0]["log_id"] == tiket


def test_mode_admin_berakhir_setelah_diam_2_jam(client, palsu_model):
    palsu_model("butuh_admin", 0.93)
    kirim(client, "treadmill bunyi", user_id="telegram:11")
    lama = (datetime.now() - timedelta(hours=config.BATAS_DIAM_ADMIN_JAM, minutes=1)).isoformat(timespec="seconds")
    with sqlite3.connect(config.DB_PATH) as con:
        con.execute("UPDATE sesi_admin SET terakhir_aktif=? WHERE user_id='telegram:11'", (lama,))
    palsu_model("sapaan", 0.95)
    r = kirim(client, "halo", user_id="telegram:11")
    assert r["action"] == "answered" and r["mode_admin"] is False  # tanpa pesan pemberitahuan (F6)


def test_di_luar_jam_layanan_admin(client, palsu_model, monkeypatch):
    monkeypatch.setattr(handoff, "jam_layanan_admin", lambda *a, **k: False)
    palsu_model("butuh_admin", 0.93)
    r = kirim(client, "ac mati", user_id="telegram:12")
    assert r["reply"] == T.F7_DI_LUAR_JAM and payloads(r) == ["admin:kembali"]


def test_balasan_atas_pengingat_langsung_ke_admin(client, model_dilarang):
    model_dilarang()
    r = kirim(client, "min aku mau perpanjang 3 bulan", user_id="telegram:13", konteks="balas_pengingat")
    assert r["action"] == "teruskan_admin" and r["mode_admin"] and r["admin_notif"]["jenis"] == "K1"


def test_status_membership_di_notifikasi_admin(client, palsu_model):
    client.post("/link-account", json={"user_id": "telegram:14", "no_hp": "081200000001"})
    palsu_model("butuh_admin", 0.93)
    k1 = kirim(client, "mau ngobrol sama admin", user_id="telegram:14")["admin_notif"]
    assert "Nama: PAK BUDI SANTOSO" in k1["text"] and "Membership: aktif s.d. " in k1["text"]
    assert [b["label"] for b in k1["buttons"]] == ["Tandai selesai"]  # tanpa username, tanpa Buka chat


def test_non_teks_di_luar_mode_admin_dijawab_i3(client, model_dilarang):
    model_dilarang()
    r = client.post("/chat", json={"user_id": "telegram:15", "jenis": "stiker"}).json()
    assert r["reply"] == T.I3_NON_TEKS and payloads(r) == ["menu:chat_admin"] and r["action"] == "non_teks"


def test_non_teks_di_mode_admin_diteruskan(client, model_dilarang):
    client.post("/handoff/start", json={"user_id": "telegram:16", "nama_lengkap": "Tono"})
    model_dilarang()
    r = client.post("/chat", json={"user_id": "telegram:16", "jenis": "foto", "text": "ini lokernya"}).json()
    assert r["action"] == "teruskan_admin" and 'Pesan: "[foto] ini lokernya"' in r["admin_notif"]["text"]
    r = client.post("/chat", json={"user_id": "telegram:16", "jenis": "file"}).json()
    assert r["admin_notif"]["text"] == '**Tono:** "[file]"'


def test_profil_bot(client):
    r = client.get("/profil-bot").json()
    assert r["short_description"] == T.BIO_SINGKAT and r["description"] == T.DESKRIPSI_BOT
    assert [c["command"] for c in r["commands"]] == ["start", "menu", "admin"]


@pytest.mark.parametrize("pilihan, awal", [("start", "Halo lagi"), ("menu", "Halo lagi"),
                                           ("info_gym", "Ini info singkat"), ("tips_kebugaran", "Mau tanya apa")])
def test_menu_mengakhiri_mode_admin_dengan_k4(client, palsu_model, pilihan, awal):
    palsu_model("butuh_admin", 0.93)
    kirim(client, "mau komplain", user_id="telegram:17", nama_lengkap="Tono")
    r = client.post("/menu", json={"user_id": "telegram:17", "pilihan": pilihan}).json()
    assert r["reply"].startswith(awal) and r["reply"] != T.F4_KEMBALI and r["mode_admin"] is False
    assert r["admin_notif"]["jenis"] == "K4" and r["admin_notif"]["text"] == T.K4_KEMBALI.format(nama="Tono")
    assert client.get("/handoff/status", params={"user_id": "telegram:17"}).json()["mode_admin"] is False
    palsu_model("sapaan", 0.95)
    assert kirim(client, "makasih", user_id="telegram:17")["action"] == "answered"


def test_menu_tanpa_tiket_tidak_mengirim_k4(client):
    client.post("/handoff/start", json={"user_id": "telegram:18"})  # belum menulis pesan untuk admin
    r = client.post("/menu", json={"user_id": "telegram:18", "pilihan": "menu"}).json()
    assert r["admin_notif"] is None and r["mode_admin"] is False
