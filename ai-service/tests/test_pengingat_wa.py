"""Uji pengingat lewat WhatsApp (Fonnte). Fonnte selalu dipalsukan, tidak ada pesan sungguhan.

Hari ini (data fiktif conftest): Siti berakhir H+2 -> P1, Andi sudah expired 10 hari -> P2.
"""
import logging
from datetime import timedelta

import pytest

from app import config, main, reminders, wa_fonnte
from conftest import HARI_INI

SITI = "6281200000002"
ANDI = "6281200000003"
TOKEN = "token-rahasia-123"


@pytest.fixture()
def wa(client, monkeypatch):
    """WA aktif dengan Fonnte palsu. Mengembalikan daftar (nomor, teks) yang 'terkirim'."""
    terkirim = []
    monkeypatch.setattr(config, "FONNTE_TOKEN", TOKEN)
    monkeypatch.setattr(config, "WA_ADMIN", "0812-9999-0000")

    def palsu(nomor, teks):
        terkirim.append((nomor, teks))
        return True, ""
    monkeypatch.setattr(wa_fonnte, "kirim_wa", palsu)
    monkeypatch.setattr(main, "_jeda", lambda detik: terkirim.append(("jeda", detik)))
    return terkirim


def kirim_wa(client, **params):
    return client.post("/reminders/kirim-wa", params=params).json()


def pesan(terkirim):
    return [x for x in terkirim if x[0] != "jeda"]


# ---------- daftar jatuh tempo ----------

def test_jatuh_tempo_wa_tanpa_akun_telegram(client):
    due = reminders.jatuh_tempo_wa(HARI_INI)
    assert [(d["user_id"], d["jenis"], d["no_hp"]) for d in due] == [
        (f"wa:{SITI}", "P1", SITI), (f"wa:{ANDI}", "P2", ANDI)]
    assert all(d["channel"] == "whatsapp" and "buttons" not in d for d in due)


def test_teks_wa_sama_dengan_telegram_plus_link_admin(client, monkeypatch):
    monkeypatch.setattr(config, "WA_ADMIN", "0812-9999-0000")
    client.post("/link-account", json={"user_id": "telegram:22", "no_hp": SITI})
    tg = next(d for d in reminders.jatuh_tempo(HARI_INI) if d["jenis"] == "P1")
    wa = next(d for d in reminders.jatuh_tempo_wa(HARI_INI) if d["jenis"] == "P1")
    assert wa["text"] == tg["text"] + "\n\nChat Admin: https://wa.me/6281299990000"


def test_tanpa_wa_admin_tidak_ada_baris_link(client):
    assert all("wa.me" not in d["text"] for d in reminders.jatuh_tempo_wa(HARI_INI))


# ---------- konversi format ----------

@pytest.mark.parametrize("masuk, keluar", [
    ("Halo **Kak Siti**!", "Halo *Kak Siti*!"),
    ("<b>Penting</b> dan <strong>jelas</strong>", "*Penting* dan *jelas*"),
    ('<i>miring</i> <a href="https://x.id">tautan</a> <code>kode</code>', "miring tautan kode"),
    ("A &amp; B &lt;3", "A & B <3"),
    ("baris 1\nbaris 2", "baris 1\nbaris 2"),
])
def test_ke_format_wa(masuk, keluar):
    assert wa_fonnte.ke_format_wa(masuk) == keluar


# ---------- pengaman WA_NOMOR_UJI ----------

def test_nomor_uji_kosong_semua_dilewati(client, wa):
    r = kirim_wa(client)
    assert (r["aktif"], r["terkirim"], r["gagal"], r["dilewati"]) == (True, 0, 0, 2)
    assert {d["alasan"] for d in r["detail"]} == {wa_fonnte.BUKAN_NOMOR_UJI}
    assert pesan(wa) == []


def test_hanya_nomor_uji_yang_dikirim(client, wa, monkeypatch):
    monkeypatch.setattr(config, "WA_NOMOR_UJI", ["+62 812-0000-0002"])  # format beda, tetap cocok
    r = kirim_wa(client)
    assert (r["terkirim"], r["gagal"], r["dilewati"]) == (1, 0, 1)
    assert [n for n, _ in pesan(wa)] == [SITI]
    assert {d["no_hp"]: d["status"] for d in r["detail"]} == {SITI: "terkirim", ANDI: "dilewati"}


def test_jeda_antarpesan(client, wa, monkeypatch):
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [SITI, ANDI])
    kirim_wa(client)
    assert [x[0] for x in wa] == [SITI, "jeda", ANDI]
    assert wa[1] == ("jeda", 3)


def test_token_kosong_wa_nonaktif(client, monkeypatch):
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [SITI])
    monkeypatch.setattr(wa_fonnte, "kirim_wa", lambda *a: pytest.fail("WA nonaktif, tidak boleh mengirim"))
    r = kirim_wa(client)
    assert (r["aktif"], r["terkirim"], r["dilewati"]) == (False, 0, 2)


def test_kirim_wa_menolak_nomor_di_luar_daftar(monkeypatch):
    """Lapisan kedua: kirim_wa sendiri menolak walau dipanggil tanpa penyaringan."""
    monkeypatch.setattr(config, "FONNTE_TOKEN", TOKEN)
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [SITI])
    monkeypatch.setattr(wa_fonnte.httpx, "post", lambda *a, **k: pytest.fail("Fonnte tidak boleh dipanggil"))
    assert wa_fonnte.kirim_wa(ANDI, "halo") == (False, wa_fonnte.BUKAN_NOMOR_UJI)
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [])
    assert wa_fonnte.kirim_wa(SITI, "halo") == (False, wa_fonnte.BUKAN_NOMOR_UJI)


# ---------- tidak dobel kirim ----------

def test_tidak_dobel_kirim(client, wa, monkeypatch):
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [SITI])
    assert kirim_wa(client)["terkirim"] == 1
    besok = HARI_INI + timedelta(days=1)
    r = kirim_wa(client, tanggal=besok.isoformat())  # P1 Siti masih dalam rentang
    assert (r["terkirim"], r["dilewati"]) == (0, 1)  # hanya Andi (bukan nomor uji)
    assert len(pesan(wa)) == 1


def test_yang_gagal_dicoba_lagi(client, monkeypatch):
    monkeypatch.setattr(config, "FONNTE_TOKEN", TOKEN)
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [SITI])
    monkeypatch.setattr(wa_fonnte, "kirim_wa", lambda n, t: (False, "device disconnected"))
    r = kirim_wa(client)
    assert (r["terkirim"], r["gagal"]) == (0, 1) and r["detail"][0]["alasan"] == "device disconnected"
    monkeypatch.setattr(wa_fonnte, "kirim_wa", lambda n, t: (True, ""))
    assert kirim_wa(client)["terkirim"] == 1


def test_wa_dan_telegram_dicatat_terpisah(client, wa, monkeypatch):
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [SITI])
    client.post("/link-account", json={"user_id": "telegram:22", "no_hp": SITI})
    d = client.get("/reminders/due").json()[0]
    client.post("/reminders/sent", json={k: d[k] for k in ("user_id", "jenis", "berakhir")})
    assert kirim_wa(client)["terkirim"] == 1  # Telegram sudah, WA tetap dikirim sekali
    assert client.get("/reminders/due").json() == []
    log = client.get("/logs").json()
    assert log[0]["user_id"] == f"wa:{SITI}" and log[0]["pesan"] == "[pengingat P1 via WhatsApp]"
    assert log[0]["action"] == "reminder"


# ---------- kirim_wa dengan respons Fonnte palsu ----------

class Respons:
    def __init__(self, status_code, isi):
        self.status_code, self._isi = status_code, isi

    def json(self):
        if isinstance(self._isi, Exception):
            raise self._isi
        return self._isi


@pytest.fixture()
def fonnte(monkeypatch):
    monkeypatch.setattr(config, "FONNTE_TOKEN", TOKEN)
    monkeypatch.setattr(config, "WA_NOMOR_UJI", [SITI])
    panggilan = []

    def atur(hasil):
        def post(url, headers, data, timeout):
            panggilan.append({"url": url, "headers": headers, "data": data, "timeout": timeout})
            if isinstance(hasil, Exception):
                raise hasil
            return hasil
        monkeypatch.setattr(wa_fonnte.httpx, "post", post)
        return panggilan
    return atur


def test_kirim_wa_berhasil(fonnte):
    panggilan = fonnte(Respons(200, {"status": True, "id": ["1"], "process": "pending"}))
    assert wa_fonnte.kirim_wa("0812-0000-0002", "Halo") == (True, "")
    assert panggilan == [{"url": "https://api.fonnte.com/send", "headers": {"Authorization": TOKEN},
                          "data": {"target": SITI, "message": "Halo"}, "timeout": 15}]


def test_kirim_wa_gagal_membawa_reason(fonnte):
    fonnte(Respons(200, {"status": False, "reason": "invalid token"}))
    assert wa_fonnte.kirim_wa(SITI, "Halo") == (False, "invalid token")


def test_kirim_wa_bukan_json(fonnte):
    fonnte(Respons(502, ValueError("bukan json")))
    assert wa_fonnte.kirim_wa(SITI, "Halo") == (False, "HTTP 502")


def test_token_tidak_pernah_masuk_log(fonnte, caplog):
    caplog.set_level(logging.DEBUG)
    fonnte(Respons(200, {"status": False, "reason": f"token {TOKEN} tidak valid"}))
    ok, alasan = wa_fonnte.kirim_wa(SITI, "Halo")
    assert not ok and TOKEN not in alasan
    fonnte(RuntimeError(f"gagal dengan header Authorization: {TOKEN}"))
    ok, alasan = wa_fonnte.kirim_wa(SITI, "Halo")
    assert not ok and alasan == "Fonnte tidak bisa dihubungi (RuntimeError)"
    fonnte(Respons(200, {"status": True}))
    wa_fonnte.kirim_wa(SITI, "Halo")
    assert caplog.records and TOKEN not in caplog.text
    assert SITI not in caplog.text  # nomor disamarkan di log
