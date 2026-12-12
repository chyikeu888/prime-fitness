"""Uji Prima untuk pengunjung web yang belum login (calon member, user_id "web:tamu-<acak>")."""
import sqlite3

from conftest import kirim, payloads

from app import config, db
from app import templates as T

TAMU = "web:tamu-01jfkx3v8q9z2m4n6p7r8s9t0a"
MENU = ["menu:info_gym", "menu:tips_kebugaran", "menu:cek_membership", "menu:chat_admin"]


def menu(client, pilihan, user_id=TAMU, **lain):
    return client.post("/menu", json={"user_id": user_id, "pilihan": pilihan, "member": None, **lain})


def test_sapaan_tamu_tanpa_nama(client):
    r = menu(client, "start").json()
    assert r["reply"].startswith("Halo, Kak! 👋 Aku Prima, asisten virtual Prime Fitness Studio.")
    assert payloads(r) == MENU
    assert menu(client, "start").json()["reply"] == "Halo lagi, Kak! Ada yang bisa aku bantu?"


def test_cek_membership_tamu_diminta_masuk(client, palsu_model):
    r = menu(client, "cek_membership").json()
    assert r["reply"] == T.E0_TAMU and r["action"] == "perlu_masuk"
    assert r["buttons"] == [{"label": "Masuk", "payload": "url:/login"}, {"label": "Daftar", "payload": "url:/register"}]
    assert "belum tercatat" not in r["reply"]

    palsu_model("periksa_status_membership", 0.95)
    r = kirim(client, "membership aku sampai kapan?", user_id=TAMU, member=None)
    assert r["reply"] == T.E0_TAMU and payloads(r) == ["url:/login", "url:/register"]


def test_akun_login_bukan_member_tetap_e1(client):
    r = menu(client, "cek_membership", user_id="web:30").json()
    assert r["reply"] == T.E1_BELUM_TERHUBUNG and payloads(r) == ["menu:chat_admin"]


def test_chat_admin_tamu_langsung_tanpa_data_kontak(client):
    r = menu(client, "chat_admin").json()
    assert r["mode_admin"] is True and r["reply"] == T.F2_MINTA_PESAN
    assert client.get("/handoff/status", params={"user_id": TAMU}).json()["mode_admin"] is True

    # pesan pertama menjadi tiket, seperti member
    r = kirim(client, "kak mau tanya promo", user_id=TAMU, member=None)
    assert r["action"] == "teruskan_admin" and r["handoff_id"]
    daftar = client.get("/admin/percakapan", params={"status": "Baru"}).json()["percakapan"]
    assert daftar[0]["user_id"] == TAMU and daftar[0]["nama"] == "Pengunjung web" and daftar[0]["jenis"] == "calon member"

    # balasan admin sampai ke widget tamu lewat polling
    client.post(f"/admin/percakapan/{r['handoff_id']}/balas", json={"text": "Halo Kak, promonya masih ada."})
    baru = client.get("/chat/pesan-baru", params={"user_id": TAMU, "setelah": 0}).json()["pesan"]
    assert any(p["dari"] == "admin" and "promonya masih ada" in p["teks"] for p in baru)


def test_tamu_minta_admin_lewat_pesan_langsung_membuka_chat_admin(client, palsu_model):
    palsu_model("butuh_admin", 0.93)
    r = kirim(client, "mau ngobrol sama admin", user_id=TAMU, member=None)
    assert r["action"] == "handoff_admin" and r["mode_admin"] is True and r["handoff_id"]
    assert r["reply"] == T.F1_KELUHAN and payloads(r) == ["admin:kembali"]


def test_tamu_tetap_disapa_kak_tanpa_nama(client, palsu_model):
    menu(client, "chat_admin")
    client.post("/handoff/end", json={"oleh": "member", "user_id": TAMU})
    assert menu(client, "start").json()["reply"] == "Halo lagi, Kak! Ada yang bisa aku bantu?"
    palsu_model("sapaan", 0.95)
    assert kirim(client, "halo", user_id=TAMU, member=None)["reply"] == "Halo, Kak! Ada yang bisa aku bantu?"


def test_panel_admin_pengunjung_web_calon_member(client):
    menu(client, "start", nama_lengkap="Nama Apa Saja")  # nama dari luar tidak dipakai untuk tamu
    o = client.get(f"/admin/orang/{TAMU}").json()
    assert o["nama"] == "Pengunjung web" and o["jenis"] == "calon member"
    assert o["no_hp"] is None and o["no_member"] is None and o["status_member"]["terhubung"] is False


def test_kolom_no_hp_ditambahkan_ke_db_lama(tmp_path, monkeypatch):
    path = tmp_path / "lama.db"
    monkeypatch.setattr(config, "DB_PATH", path)
    with sqlite3.connect(path) as con:
        con.execute("CREATE TABLE profil_pengguna (user_id TEXT PRIMARY KEY, first_name TEXT, nama_lengkap TEXT,"
                    " username TEXT, diperbarui TEXT NOT NULL)")
        con.execute("INSERT INTO profil_pengguna VALUES ('web:1', 'Budi', 'Budi S', NULL, '2026-12-01T10:00:00')")
    db.siapkan()
    db.siapkan()  # aman dijalankan berulang
    assert db.profil("web:1")["first_name"] == "Budi" and db.profil("web:1")["no_hp"] is None
    db.simpan_profil("web:1", no_hp="081200000001")
    assert db.profil("web:1")["no_hp"] == "081200000001" and db.profil("web:1")["nama_lengkap"] == "Budi S"
