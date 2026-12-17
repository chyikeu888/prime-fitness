"""Uji API halaman Chat admin (web) dan endpoint widget Prima di web member. Gemini selalu dipalsukan."""
from conftest import ANDI, BUDI, SITI, kirim

from app import config, llm
from app import templates as T


def pesan_baru(client, user_id, setelah=0):
    return client.get("/chat/pesan-baru", params={"user_id": user_id, "setelah": setelah}).json()


def buka_tiket(client, palsu_model, teks="min ac di ruang cardio mati", user_id="web:7", **profil):
    palsu_model("butuh_admin", 0.93)
    return kirim(client, teks, user_id=user_id, **profil)["handoff_id"]


def test_daftar_percakapan_bahasa_awam(client, palsu_model):
    tiket = buka_tiket(client, palsu_model, nama_lengkap="Rina Putri", first_name="Rina")
    kirim(client, "udah 2 hari begitu", user_id="web:7")  # pesan lanjutan di mode admin
    r = client.get("/admin/percakapan").json()
    assert r["jumlah"] == 1
    p = r["percakapan"][0]
    assert p["tiket_id"] == tiket and p["nama"] == "Rina Putri" and p["kanal"] == "Web"
    assert p["alasan"] == "Keluhan" and p["jenis"] == "calon member"
    assert p["status_member"]["label"] == "Belum terhubung"
    assert p["jumlah_pesan"] == 2 and p["pesan_terakhir"] == "udah 2 hari begitu"
    assert p["sudah_dibalas"] is False and p["menunggu_menit"] == 0
    teks = str(r)
    for istilah in ("intent", "confidence", "gemini", "Gemini"):
        assert istilah not in teks


def test_balas_tersimpan_untuk_widget(client, palsu_model):
    tiket = buka_tiket(client, palsu_model)
    r = client.post(f"/admin/percakapan/{tiket}/balas", json={"text": "Siap Kak, teknisi **segera** datang"})
    assert r.status_code == 200 and r.json()["kanal"] == "Web"
    assert [m["teks"] for m in pesan_baru(client, "web:7")["pesan"]] == ["Siap Kak, teknisi **segera** datang"]
    p = client.get("/admin/percakapan").json()["percakapan"][0]
    assert p["sudah_dibalas"] is True and p["menunggu_menit"] is None
    riw = client.get("/admin/percakapan/web:7/riwayat").json()
    assert [m["dari"] for m in riw["pesan"]] == ["member", "prima", "admin"]
    ring = client.get("/admin/ringkasan?periode=hari").json()
    assert ring["rata_balas_admin_menit"] == 0


def test_kanal_lain_ditolak_dan_tidak_dicatat(client, palsu_model):
    tiket = buka_tiket(client, palsu_model, user_id="wa:6281200000009")
    r = client.post(f"/admin/percakapan/{tiket}/balas", json={"text": "halo"})
    assert r.status_code == 502 and "belum didukung" in r.json()["error"]["message"]
    assert client.get("/admin/percakapan").json()["percakapan"][0]["sudah_dibalas"] is False


def test_web_member_disimpan_lalu_diambil_widget(client, palsu_model):
    tiket = buka_tiket(client, palsu_model, teks="min mau ngobrol sama admin", user_id="web:15",
                       nama_lengkap="Sinta Dewi", first_name="Sinta")
    p = client.get("/admin/percakapan").json()["percakapan"][0]
    assert p["kanal"] == "Web" and p["alasan"] == "Ingin bicara dengan admin"
    assert client.post(f"/admin/percakapan/{tiket}/balas", json={"text": "Halo Kak Sinta"}).status_code == 200
    baru = client.get("/chat/pesan-baru", params={"user_id": "web:15"}).json()
    assert [m["teks"] for m in baru["pesan"]] == ["Halo Kak Sinta"]
    lagi = client.get("/chat/pesan-baru", params={"user_id": "web:15", "setelah": baru["terakhir"]}).json()
    assert lagi["pesan"] == []
    riw = client.get("/chat/riwayat", params={"user_id": "web:15"}).json()
    assert riw["pesan"][0]["teks"] == "min mau ngobrol sama admin"


def test_guest_web_bisa_dikirim_balasan_dan_peluang(client, palsu_model):
    tiket = buka_tiket(client, palsu_model, teks="min mau tanya promo", user_id="guest:tamu1",
                       nama_lengkap="Pengunjung Web", first_name=None)
    assert client.post(f"/admin/percakapan/{tiket}/balas", json={"text": "Halo Kak, promo masih ada"}).status_code == 200
    peluang = client.post("/admin/peluang/kirim", json={
        "user_id": "guest:tamu1",
        "jenis": "calon",
        "text": "Yuk mampir ke Prime Fitness Studio!",
    })
    assert peluang.status_code == 200 and peluang.json()["ok"] is True
    baru = client.get("/chat/pesan-baru", params={"user_id": "guest:tamu1"}).json()
    assert len(baru["pesan"]) == 2


def test_tandai_selesai_menutup_mode_admin_dan_mengabari(client, palsu_model):
    tiket = buka_tiket(client, palsu_model, first_name="Rina")
    r = client.post(f"/admin/percakapan/{tiket}/selesai").json()
    assert r["status"] == "Selesai" and r["member_dikabari"] is True and r["sudah_selesai"] is False
    baru = pesan_baru(client, "web:7")["pesan"]
    assert baru[-1]["dari"] == "prima" and baru[-1]["teks"] == T.isi(T.F5_SELESAI, "Rina")
    assert client.get("/handoff/status", params={"user_id": "web:7"}).json()["mode_admin"] is False
    assert client.get("/admin/percakapan").json()["jumlah"] == 0
    assert client.get("/admin/percakapan?status=Selesai").json()["jumlah"] == 1
    r2 = client.post(f"/admin/percakapan/{tiket}/selesai").json()  # klik dua kali: tidak mengabari lagi
    assert r2["sudah_selesai"] is True and r2["member_dikabari"] is None
    assert len(pesan_baru(client, "web:7")["pesan"]) == 1
    assert client.get("/admin/ringkasan?periode=hari").json()["total_pesan"] == 1  # kabar selesai tidak dihitung


def test_riwayat_muat_lebih_lama(client, palsu_model):
    palsu_model("sapaan", 0.95)
    for i in range(5):
        kirim(client, f"halo {i}", user_id="web:3")
    r = client.get("/admin/percakapan/web:3/riwayat?limit=2").json()
    assert r["ada_lebih_lama"] is True and [m["teks"] for m in r["pesan"] if m["dari"] == "member"] == ["halo 3", "halo 4"]
    r2 = client.get(f"/admin/percakapan/web:3/riwayat?limit=2&sebelum={r['sebelum_berikutnya']}").json()
    assert [m["teks"] for m in r2["pesan"] if m["dari"] == "member"] == ["halo 1", "halo 2"]


def test_saran_prima_dan_template(client, palsu_model, monkeypatch):
    tiket = buka_tiket(client, palsu_model)
    dipanggil = []
    monkeypatch.setattr(llm, "saran_balasan", lambda pesan, nama=None: dipanggil.append(pesan) or "Maaf Kak, kami cek.")
    r = client.get(f"/admin/saran/{tiket}").json()
    assert r["saran_prima"] == "Maaf Kak, kami cek." and dipanggil == [["min ac di ruang cardio mati"]]
    assert [t["judul"] for t in r["template"]][:2] == ["Sedang kami cek", "Minta maaf"]
    monkeypatch.setattr(llm, "saran_balasan", lambda *a, **k: None)  # Gemini gagal: template tetap ada
    assert client.get(f"/admin/saran/{tiket}").json()["saran_prima"] is None


def test_saran_tanpa_key_tidak_memanggil_gemini(monkeypatch):
    monkeypatch.setattr(config, "GEMINI_API_KEY", "")
    assert llm.saran_balasan(["halo"]) is None


def test_template_crud(client):
    n = len(client.get("/admin/template").json())
    tid = client.post("/admin/template", json={"judul": "Libur", "isi": "Besok libur ya Kak"}).json()["id"]
    assert len(client.get("/admin/template").json()) == n + 1
    assert client.put(f"/admin/template/{tid}", json={"judul": "Libur", "isi": "Lusa libur"}).status_code == 200
    assert client.delete(f"/admin/template/{tid}").status_code == 200
    assert client.delete(f"/admin/template/{tid}").status_code == 404


def test_ajari_prima(client, palsu_model, palsu_gemini, monkeypatch):
    palsu_gemini(jawaban="Aku belum punya infonya, Kak.", tawarkan_admin=True)
    palsu_model("informasi_gym", 0.9)
    kirim(client, "kak ada kolam renang?", user_id="web:1")
    kirim(client, "min, ada kolam renang ga", user_id="web:2")
    palsu_gemini(jawaban="Buka jam 06.00.")
    kirim(client, "buka jam berapa", user_id="web:3")
    r = client.get("/admin/belum-terjawab").json()
    assert r["jumlah"] == 1
    q = r["pertanyaan"][0]
    assert q["jumlah"] == 2 and q["orang"] == 2 and q["kunci"] == "kolam renang"

    client.post("/admin/ajari", json={"pertanyaan": "Ada kolam renang?", "jawaban": "Belum ada kolam renang.",
                                      "kunci": q["kunci"]})
    assert client.get("/admin/belum-terjawab").json()["jumlah"] == 0
    monkeypatch.setattr(config, "INFO_GYM_PATH", config.INFO_GYM_PATH)
    assert "Belum ada kolam renang." in llm._info_gym()
    jid = client.get("/admin/ajari").json()[0]["id"]
    assert client.delete(f"/admin/ajari/{jid}").status_code == 200
    assert "Belum ada kolam renang." not in llm._info_gym()


def test_abaikan_pertanyaan(client, palsu_model, palsu_gemini):
    palsu_gemini(jawaban="Belum ada infonya.", tawarkan_admin=True)
    palsu_model("informasi_gym", 0.9)
    kirim(client, "ada sauna?")
    k = client.get("/admin/belum-terjawab").json()["pertanyaan"][0]["kunci"]
    client.post("/admin/belum-terjawab/abaikan", json={"kunci": k})
    assert client.get("/admin/belum-terjawab").json()["jumlah"] == 0


def test_peluang_calon_dan_perpanjang(client, palsu_model, palsu_gemini):
    palsu_gemini(jawaban="Harga bulanan ...")
    palsu_model("informasi_gym", 0.9)
    kirim(client, "kak harga member bulanan berapa?", user_id="web:50", first_name="Laras")
    # Siti (sisa 2 hari) dan Andi (lewat 10 hari) masuk; Budi (sisa 20) tidak
    for uid, m in [("web:60", SITI), ("web:61", BUDI), ("web:62", ANDI)]:
        client.post("/menu", json={"user_id": uid, "pilihan": "start", "member": m})
    r = client.get("/admin/peluang").json()
    assert [c["user_id"] for c in r["calon"]] == ["web:50"]
    assert r["calon"][0]["pesan_asli"] == "kak harga member bulanan berapa?" and "Kak Laras" in r["calon"][0]["draf"]
    assert [p["user_id"] for p in r["perpanjang"]] == ["web:60", "web:62"]
    assert "berakhir" in r["perpanjang"][0]["draf"] and "sejak" in r["perpanjang"][1]["draf"]

    assert client.post("/admin/peluang/kirim", json={"user_id": "web:50", "jenis": "calon",
                                                     "text": "Halo Kak Laras, diedit admin"}).status_code == 200
    assert pesan_baru(client, "web:50")["pesan"][-1]["teks"] == "Halo Kak Laras, diedit admin"
    client.post("/admin/peluang/lewati", json={"user_id": "web:60", "jenis": "perpanjang"})
    r = client.get("/admin/peluang").json()
    assert r["calon"] == [] and [p["user_id"] for p in r["perpanjang"]] == ["web:62"]


def test_ringkasan_dan_orang(client, palsu_model, palsu_gemini):
    palsu_gemini(jawaban="Buka jam 06.00.")
    palsu_model("informasi_gym", 0.9)
    kirim(client, "jam buka hari minggu?", user_id="web:1", member=BUDI)
    kirim(client, "harga paket bulanan", user_id="web:2")
    buka_tiket(client, palsu_model, user_id="web:2")
    r = client.get("/admin/ringkasan?periode=minggu").json()
    assert r["total_pesan"] == 3 and r["dijawab_prima"] == 2 and r["perlu_admin"] == 1 and r["orang"] == 2
    assert r["menit_dihemat"] == 2 * config.MENIT_PER_CHAT and r["persen_dijawab_prima"] == 67
    assert len(r["per_jam"]) == 16 and r["member_pernah_chat"] == 1
    assert {t["nama"] for t in r["topik"]} == {"Jam buka", "Harga & daftar", "Minta bantuan admin"}

    o = client.get("/admin/orang/web:1").json()
    assert o["nama"] == "PAK BUDI SANTOSO" and o["jenis"] == "member" and o["no_member"] == "PF-T001"
    assert o["status_member"]["warna"] == "hijau" and o["jumlah_chat"] == 1 and o["kanal"] == "Web"
    assert client.get("/admin/orang/web:2").json()["jenis"] == "calon member"

    riw = client.get("/admin/riwayat-chat").json()
    assert riw["jumlah"] == 3 and riw["pesan"][0]["ditangani"] == "Diteruskan ke admin"
    assert client.get("/admin/riwayat-chat?cari=minggu").json()["jumlah"] == 1


def test_kirim_bebas_dari_riwayat(client):
    r = client.post("/admin/kirim", json={"user_id": "web:5", "text": "Halo Kak"})
    assert r.status_code == 200 and pesan_baru(client, "web:5")["pesan"][0]["teks"] == "Halo Kak"


def test_kunci_admin(client, monkeypatch):
    monkeypatch.setattr(config, "ADMIN_API_KEY", "rahasia")
    assert client.get("/admin/percakapan").status_code == 401
    assert client.get("/admin/percakapan", headers={"X-Admin-Key": "rahasia"}).status_code == 200
    assert client.get("/chat/pesan-baru?user_id=web:1").status_code == 401
    assert client.post("/chat", json={"user_id": "web:1", "text": "halo"}).status_code == 401
    assert client.get("/logs").status_code == 401
    assert client.get("/health").status_code == 200  # hanya cek hidup yang bebas kunci
