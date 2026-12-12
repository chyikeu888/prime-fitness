"""API untuk halaman Chat admin di web Laravel (menu OPERASIONAL > Chat).

Semua teks untuk admin memakai bahasa awam: tidak ada intent, confidence, Gemini, atau log.
Kunci X-Admin-Key diperiksa untuk semua endpoint di main.py (middleware) dan juga di router ini.

Tab di halaman:
- Perlu dibalas : GET /admin/percakapan, riwayat, balas, selesai, saran (Saran Prima + Template)
- Peluang       : GET /admin/peluang, kirim, lewati
- Ringkasan     : GET /admin/ringkasan, GET /admin/belum-terjawab + /admin/ajari (Ajari Prima)
- Riwayat chat  : GET /admin/riwayat-chat, GET /admin/orang/{user_id}, POST /admin/kirim
"""
import re
from collections import Counter
from datetime import datetime, timedelta
from typing import Literal

from fastapi import APIRouter, Depends, Header, HTTPException
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field

from . import admin_db, config, db, handoff, kanal, llm, members
from . import templates as T
from .preprocess import normalize_text


def _cek_kunci(x_admin_key: str | None = Header(None)):
    if config.ADMIN_API_KEY and x_admin_key != config.ADMIN_API_KEY:
        raise HTTPException(status_code=401, detail="Kunci admin salah atau tidak ada.")


router = APIRouter(prefix="/admin", tags=["admin web"], dependencies=[Depends(_cek_kunci)])
# Untuk web member (dipanggil server Laravel, bukan browser)
router_web = APIRouter(prefix="/chat", tags=["web member"], dependencies=[Depends(_cek_kunci)])


def _error(status, code, message):
    return JSONResponse(status_code=status, content={"error": {"code": code, "message": message}})


# ---------- bantuan ----------

KATA_KELUHAN = {"rusak", "mati", "kotor", "bau", "kecewa", "komplain", "keluh", "keluhan", "parah", "lambat",
                "bocor", "hilang", "kasar", "berisik", "penuh", "panas", "error", "eror", "gagal", "marah",
                "jelek", "telat", "salah", "kecewa", "sakit", "licin", "becek", "antre", "antri"}
KATA_PELUANG_CALON = {"harga", "biaya", "daftar", "pendaftaran", "paket", "promo", "member", "membership",
                      "join", "gabung", "trial", "coba", "bulanan", "tarif", "berapa"}
TOPIK = {  # urutan = prioritas
    "Jam buka": ["jam", "buka", "tutup", "libur", "ramadan", "puasa", "lebaran", "minggu"],
    "Harga & daftar": ["harga", "biaya", "berapa", "paket", "bayar", "promo", "diskon", "tarif", "daftar",
                       "perpanjang", "transfer", "qris"],
    "Personal trainer": ["trainer", "coach", "pelatih", "pt"],
    "Fasilitas": ["fasilitas", "alat", "treadmill", "loker", "kamar", "mandi", "parkir", "ac", "toilet"],
    "Aturan gym": ["aturan", "peraturan", "boleh", "dilarang", "sepatu", "handuk", "cuti", "absen", "absensi"],
}
NAMA_TOPIK_INTENT = {
    "informasi_kebugaran": "Tips latihan & gizi",
    "periksa_status_membership": "Cek masa aktif",
    "butuh_admin": "Minta bantuan admin",
}
KATA_PENGISI = {"kak", "ka", "min", "mimin", "admin", "bang", "bro", "gan", "sis", "ya", "yah", "dong", "sih",
                "nih", "deh", "kah", "ga", "gak", "nggak", "apa", "apakah", "mau", "tanya", "halo", "hai", "permisi",
                "di", "ke", "yang", "itu", "ini", "kalau", "kalo", "aku", "saya", "gw", "gue", "prime", "fitness",
                "studio", "gym", "ada", "gimana", "bagaimana", "nya", "tau", "info"}

DRAF_CALON = ("Halo Kak{nama}! Terima kasih sudah tanya soal Prime Fitness Studio. Kalau mau, Kakak bisa "
              "mampir langsung untuk lihat tempatnya dulu. Ada yang bisa kami bantu siapkan?")
DRAF_PERPANJANG = ("Halo Kak{nama}, membership Kakak berakhir {tanggal}. Mau kami bantu perpanjang sekarang "
                   "supaya latihannya tidak terputus?")
DRAF_KEMBALI = ("Halo Kak{nama}, membership Kakak sudah berakhir sejak {tanggal}. Kami tunggu Kakak latihan "
                "lagi! Mau kami bantu aktifkan kembali?")


def _kata(teks: str) -> list[str]:
    return re.findall(r"[a-z0-9]+", normalize_text(teks or ""))


def _waktu(iso: str | None) -> datetime | None:
    return datetime.fromisoformat(iso) if iso else None


def _menit_sejak(iso: str | None) -> int | None:
    t = _waktu(iso)
    return max(0, int((admin_db.sekarang() - t).total_seconds() // 60)) if t else None


def _status_member(m: dict | None) -> dict:
    """Status membership dalam kalimat awam (untuk badge dan panel data member)."""
    if not m:
        return {"terhubung": False, "label": "Belum terhubung", "warna": "abu", "sisa_hari": None, "berakhir": None}
    s = members.status_member(m)
    if s["berakhir"] is None:
        return {"terhubung": True, "label": "Belum aktif", "warna": "abu", "sisa_hari": None, "berakhir": None}
    tanggal, sisa = T.format_tanggal(s["berakhir"]), s["sisa"]
    if sisa > 7:
        label, warna = f"Aktif s.d. {tanggal}", "hijau"
    elif sisa >= 1:
        label, warna = f"Habis {sisa} hari lagi", "kuning"
    elif sisa == 0:
        label, warna = "Habis hari ini", "kuning"
    else:
        label, warna = f"Berakhir sejak {tanggal}", "merah"
    return {"terhubung": True, "label": label, "warna": warna, "sisa_hari": sisa,
            "berakhir": s["berakhir"].isoformat()}


def _orang(user_id: str) -> dict:
    profil = db.profil(user_id)
    m = members.cari_member(user_id)
    if members.adalah_tamu(user_id):  # pengunjung web tanpa akun: tidak ada nama, tampil seragam untuk admin
        nama = "Pengunjung web"
    else:
        nama = handoff.nama_untuk_admin(user_id, profil)
        if nama == "-":
            nama = profil.get("first_name") or f"Pengguna {kanal.nama_kanal(user_id)}"
    return {"user_id": user_id, "nama": nama, "kanal": kanal.nama_kanal(user_id),
            "username": profil.get("username"), "jenis": "member" if m else "calon member",
            "status_member": _status_member(m), "_m": m}


def _alasan(tiket: dict) -> str:
    if tiket.get("asal") == "pengingat":
        return "Membalas pengingat"
    teks = normalize_text(tiket.get("pesan") or "")
    if set(_kata(teks)) & KATA_KELUHAN or "belum aktif" in teks or "tidak bisa" in teks or "gak bisa" in teks:
        return "Keluhan"
    return "Ingin bicara dengan admin"


def _pesan_dari_log(r: dict) -> list[dict]:
    """Satu baris log menjadi 0-2 gelembung chat: member lalu Prima, atau admin, atau pengingat."""
    dasar = {"log_id": r["id"], "waktu": r["waktu"]}
    if r["action"] in admin_db.AKSI_ADMIN:
        return [{**dasar, "dari": "admin", "teks": r["balasan"] or ""}]
    if r["action"] == "admin_selesai":
        return [{**dasar, "dari": "prima", "teks": r["balasan"] or ""}]
    if r["action"] == "reminder":
        return [{**dasar, "dari": "pengingat", "teks": r["balasan"] or "Pengingat membership terkirim."}]
    out = [{**dasar, "dari": "member", "teks": r["pesan"]}]
    if r["balasan"]:
        out.append({**dasar, "dari": "prima", "teks": r["balasan"]})
    return out


def _topik(r: dict) -> str | None:
    if r["intent"] in NAMA_TOPIK_INTENT:
        return NAMA_TOPIK_INTENT[r["intent"]]
    if r["intent"] != "informasi_gym":
        return None
    kata = set(_kata(r["pesan"]))
    return next((nama for nama, kunci in TOPIK.items() if kata & set(kunci)), "Info gym lainnya")


def _kunci_pertanyaan(teks: str) -> str:
    kata = [k for k in _kata(teks) if k not in KATA_PENGISI]
    return " ".join(sorted(set(kata))) or normalize_text(teks)


def _kirim_ke_member(user_id: str, teks: str):
    ok, ket = kanal.kirim(user_id, teks)
    return None if ok else _error(502, "GAGAL_KIRIM", f"Pesan belum terkirim: {ket}")


# ---------- skema ----------

class TeksIn(BaseModel):
    text: str = Field(..., min_length=1, max_length=2000)


class KirimIn(TeksIn):
    user_id: str


class TemplateIn(BaseModel):
    judul: str = Field(..., min_length=1, max_length=60)
    isi: str = Field(..., min_length=1, max_length=1000)


class AjariIn(BaseModel):
    pertanyaan: str = Field(..., min_length=1, max_length=500)
    jawaban: str = Field(..., min_length=1, max_length=1500)
    kunci: str | None = Field(None, description="Dari GET /admin/belum-terjawab, supaya pertanyaan itu hilang dari daftar")


class KunciIn(BaseModel):
    kunci: str


class PeluangIn(BaseModel):
    user_id: str
    jenis: Literal["calon", "perpanjang"]
    text: str | None = Field(None, max_length=2000, description="Wajib untuk /kirim")


# ---------- Perlu dibalas ----------

@router.get("/percakapan")
def daftar_percakapan(status: Literal["Baru", "Selesai"] = "Baru"):
    """Tiket admin. Baru = Perlu dibalas, diurutkan dari yang paling lama menunggu."""
    hasil = []
    for t in admin_db.tiket_lengkap(status):
        o = _orang(t["user_id"])
        baris = admin_db.pesan_tiket(t["user_id"], t["log_id"])
        dari_member = [b for b in baris if b["action"] not in admin_db.AKSI_ADMIN]
        terakhir_member = dari_member[-1] if dari_member else None
        terakhir_admin = next((b for b in reversed(baris) if b["action"] in admin_db.AKSI_ADMIN), None)
        sudah_dibalas = bool(terakhir_admin and terakhir_member and terakhir_admin["id"] > terakhir_member["id"])
        hasil.append({
            "tiket_id": t["log_id"], "user_id": t["user_id"], "nama": o["nama"], "kanal": o["kanal"],
            "jenis": o["jenis"], "status_member": o["status_member"], "alasan": _alasan(t),
            "pesan_pertama": t["pesan"], "pesan_terakhir": terakhir_member["pesan"] if terakhir_member else t["pesan"],
            "jumlah_pesan": len(dari_member), "mulai": t["waktu"], "status": t["status"],
            "sudah_dibalas": sudah_dibalas,
            "menunggu_menit": None if sudah_dibalas or status == "Selesai" else _menit_sejak(
                terakhir_member["waktu"] if terakhir_member else t["waktu"]),
            "selesai_pada": t.get("waktu_selesai"),
        })
    if status == "Baru":  # belum dibalas di atas, lalu yang paling lama menunggu
        hasil.sort(key=lambda x: (x["sudah_dibalas"], -(x["menunggu_menit"] or 0)))
    return {"jumlah": len(hasil), "percakapan": hasil}


@router.get("/percakapan/{user_id}/riwayat")
def riwayat(user_id: str, sebelum: int | None = None, limit: int = 30):
    """Gelembung chat lama ke baru. sebelum = log_id gelembung teratas (tombol Muat chat lebih lama)."""
    limit = max(1, min(limit, 100))
    rows = admin_db.log_user(user_id, sebelum, limit + 1)
    ada_lebih = len(rows) > limit
    rows = list(reversed(rows[:limit]))
    pesan = [p for r in rows for p in _pesan_dari_log(r)]
    return {"user_id": user_id, "pesan": pesan, "ada_lebih_lama": ada_lebih,
            "sebelum_berikutnya": rows[0]["id"] if rows and ada_lebih else None}


@router.post("/percakapan/{tiket_id}/balas")
def balas(tiket_id: int, body: TeksIn):
    """Simpan balasan admin; widget Prima di web member mengambilnya lewat /chat/pesan-baru. Tiket tetap terbuka."""
    t = db.tiket(tiket_id)
    if t is None:
        return _error(404, "NOT_FOUND", "Percakapan tidak ditemukan.")
    teks = body.text.strip()
    if (e := _kirim_ke_member(t["user_id"], T.F3_BALASAN_ADMIN.format(isi=teks))):
        return e
    db.tambah_balasan_admin(tiket_id, teks)
    db.segarkan_sesi_tiket(tiket_id)
    log_id = db.catat(t["user_id"], f"[balasan admin untuk #{tiket_id}]", t["intent"], None, teks,
                      "admin_reply", "admin", 0, rute="admin")
    return {"ok": True, "tiket_id": tiket_id, "log_id": log_id, "kanal": kanal.nama_kanal(t["user_id"])}


@router.post("/percakapan/{tiket_id}/selesai")
def selesai(tiket_id: int, kabari_member: bool = True):
    """Tandai selesai (tombol berisiko, dikonfirmasi di web). Member menerima F5 bila kabari_member."""
    t = db.tiket(tiket_id)
    if t is None:
        return _error(404, "NOT_FOUND", "Percakapan tidak ditemukan.")
    sudah = t["status"] == "Selesai"
    db.selesaikan_tiket(tiket_id)
    sesi = db.sesi_aktif(t["user_id"])
    if sesi and sesi["tiket_id"] == tiket_id:
        db.akhiri_sesi(t["user_id"])
    terkirim = None
    if kabari_member and not sudah:
        nama = members.nama_panggilan(members.cari_member(t["user_id"]), db.profil(t["user_id"]).get("first_name"))
        teks = T.isi(T.F5_SELESAI, nama)
        terkirim = kanal.kirim(t["user_id"], teks)[0]
        if terkirim:
            db.catat(t["user_id"], f"[percakapan admin #{tiket_id} selesai]", None, None, teks, "admin_selesai",
                     "admin", 0, rute="admin")
    return {"ok": True, "tiket_id": tiket_id, "status": "Selesai", "sudah_selesai": sudah,
            "member_dikabari": terkirim}


@router.get("/saran/{tiket_id}")
def saran(tiket_id: int):
    """Balasan cepat: Saran Prima (dibuat dari chat member, bisa kosong bila sedang gagal) + Template admin."""
    t = db.tiket(tiket_id)
    if t is None:
        return _error(404, "NOT_FOUND", "Percakapan tidak ditemukan.")
    pesan = [b["pesan"] for b in admin_db.pesan_tiket(t["user_id"], tiket_id)
             if b["action"] not in admin_db.AKSI_ADMIN]
    nama = members.nama_panggilan(members.cari_member(t["user_id"]), db.profil(t["user_id"]).get("first_name"))
    teks = llm.saran_balasan(pesan, nama)
    return {"saran_prima": teks, "template": admin_db.daftar_template()}


@router.get("/template")
def template_list():
    return admin_db.daftar_template()


@router.post("/template")
def template_baru(body: TemplateIn):
    return {"id": admin_db.simpan_template(body.judul.strip(), body.isi.strip())}


@router.put("/template/{template_id}")
def template_ubah(template_id: int, body: TemplateIn):
    if admin_db.simpan_template(body.judul.strip(), body.isi.strip(), template_id) is None:
        return _error(404, "NOT_FOUND", "Template tidak ditemukan.")
    return {"id": template_id}


@router.delete("/template/{template_id}")
def template_hapus(template_id: int):
    if not admin_db.hapus_template(template_id):
        return _error(404, "NOT_FOUND", "Template tidak ditemukan.")
    return {"ok": True}


# ---------- Riwayat chat & data orang ----------

@router.get("/riwayat-chat")
def riwayat_chat(hari: int = 7, cari: str | None = None, limit: int = 200):
    """Pesan member terbaru (untuk tab Riwayat chat), dengan cara Prima menanganinya dalam bahasa awam."""
    rows = [r for r in admin_db.log_sejak(admin_db.hari_lalu(max(1, min(hari, 90))))
            if r["action"] not in admin_db.BUKAN_PESAN_MEMBER]
    if cari:
        c = cari.lower()
        rows = [r for r in rows if c in (r["pesan"] or "").lower() or c in _orang(r["user_id"])["nama"].lower()]
    cache = {}
    hasil = []
    for r in rows[:max(1, min(limit, 500))]:
        o = cache.setdefault(r["user_id"], _orang(r["user_id"]))
        if r["action"] in ("handoff_admin", "teruskan_admin"):
            oleh = "Diteruskan ke admin"
        elif r["action"] == "clarify":
            oleh = "Prima bertanya balik"
        else:
            oleh = "Dijawab Prima"
        hasil.append({"log_id": r["id"], "waktu": r["waktu"], "user_id": r["user_id"], "nama": o["nama"],
                      "kanal": o["kanal"], "pesan": r["pesan"], "ditangani": oleh, "topik": _topik(r)})
    return {"jumlah": len(hasil), "pesan": hasil}


@router.get("/orang/{user_id}")
def orang(user_id: str):
    """Panel data member (klik nama)."""
    o = _orang(user_id)
    m = o.pop("_m")
    r = admin_db.ringkas_user(user_id)
    return {**o, "no_member": m.get("no_member") if m else None,
            "no_hp": m.get("no_hp") if m else None,
            "pertama_chat": r["pertama"], "terakhir_chat": r["terakhir"], "jumlah_chat": r["jumlah"],
            "percakapan_terbuka": r["tiket_terbuka"]}


@router.post("/kirim")
def kirim_bebas(body: KirimIn):
    """Admin mengirim pesan dari laci chat (Riwayat chat), tanpa tiket."""
    teks = body.text.strip()
    if (e := _kirim_ke_member(body.user_id, T.F3_BALASAN_ADMIN.format(isi=teks))):
        return e
    log_id = db.catat(body.user_id, "[pesan admin]", None, None, teks, "admin_kirim", "admin", 0, rute="admin")
    return {"ok": True, "log_id": log_id, "kanal": kanal.nama_kanal(body.user_id)}


# ---------- Ajari Prima ----------

@router.get("/belum-terjawab")
def belum_terjawab(hari: int = 30):
    """Pertanyaan yang Prima belum punya jawabannya, dikelompokkan (yang paling sering di atas)."""
    selesai_ = admin_db.kunci_selesai()
    grup: dict[str, dict] = {}
    for r in admin_db.log_belum_terjawab(admin_db.hari_lalu(hari)):
        k = _kunci_pertanyaan(r["pesan"])
        if k in selesai_:
            continue
        g = grup.setdefault(k, {"kunci": k, "contoh": r["pesan"], "terakhir": r["waktu"], "orang": set(),
                                "jumlah": 0})
        g["jumlah"] += 1
        g["orang"].add(r["user_id"])
    hasil = sorted(grup.values(), key=lambda g: (g["jumlah"], g["terakhir"]), reverse=True)
    return {"jumlah": len(hasil), "pertanyaan": [{**g, "orang": len(g["orang"])} for g in hasil]}


@router.post("/ajari")
def ajari(body: AjariIn):
    """Jawaban admin langsung dipakai Prima untuk pertanyaan berikutnya."""
    return {"id": admin_db.simpan_jawaban(body.pertanyaan.strip(), body.jawaban.strip(), body.kunci)}


@router.get("/ajari")
def ajari_list():
    return admin_db.daftar_jawaban()


@router.delete("/ajari/{jawaban_id}")
def ajari_hapus(jawaban_id: int):
    if not admin_db.hapus_jawaban(jawaban_id):
        return _error(404, "NOT_FOUND", "Jawaban tidak ditemukan.")
    return {"ok": True}


@router.post("/belum-terjawab/abaikan")
def abaikan(body: KunciIn):
    admin_db.abaikan_pertanyaan(body.kunci)
    return {"ok": True}


# ---------- Peluang ----------

def _sudah_ditindak(user_id, jenis, sejak_iso) -> bool:
    w = admin_db.tindakan_peluang_terakhir(user_id, jenis)
    return bool(w and (sejak_iso is None or w >= sejak_iso))


@router.get("/peluang")
def peluang(hari: int = 14):
    """Calon member yang menanyakan harga/daftar, dan member yang masa aktifnya hampir/baru habis."""
    rows = admin_db.log_sejak(admin_db.hari_lalu(hari))
    terakhir_chat = {}
    for r in rows:  # terbaru dulu
        if r["action"] not in admin_db.BUKAN_PESAN_MEMBER:
            terakhir_chat.setdefault(r["user_id"], r)

    calon, dilihat = [], set()
    for r in rows:
        u = r["user_id"]
        if u in dilihat or r["action"] in admin_db.BUKAN_PESAN_MEMBER:
            continue
        if not set(_kata(r["pesan"])) & KATA_PELUANG_CALON or members.cari_member(u):
            continue
        dilihat.add(u)
        if _sudah_ditindak(u, "calon", r["waktu"]):
            continue
        o = _orang(u)
        nama = db.profil(u).get("first_name")
        calon.append({"user_id": u, "nama": o["nama"], "kanal": o["kanal"], "pesan_asli": r["pesan"],
                      "waktu": r["waktu"], "draf": DRAF_CALON.format(nama=f" {nama}" if nama else "")})

    perpanjang = []
    for m in members.semua():
        u = m["user_id"]
        s = _status_member(m)
        if not m or s["sisa_hari"] is None or not (-30 <= s["sisa_hari"] <= 7):
            continue
        if _sudah_ditindak(u, "perpanjang", (admin_db.sekarang() - timedelta(days=14)).isoformat(timespec="seconds")):
            continue
        o = _orang(u)
        panggil = members.nama_panggilan(m, db.profil(u).get("first_name"))
        tgl = T.format_tanggal(m["berakhir"])
        draf = (DRAF_PERPANJANG if s["sisa_hari"] >= 0 else DRAF_KEMBALI).format(
            nama=f" {panggil}" if panggil else "", tanggal=tgl)
        chat = terakhir_chat.get(u)
        perpanjang.append({"user_id": u, "nama": o["nama"], "kanal": o["kanal"], "status_member": s,
                           "pesan_asli": chat["pesan"] if chat else None, "waktu": chat["waktu"] if chat else None,
                           "draf": draf})
    perpanjang.sort(key=lambda p: abs(p["status_member"]["sisa_hari"]))
    return {"calon": calon, "perpanjang": perpanjang, "jumlah": len(calon) + len(perpanjang)}


@router.post("/peluang/kirim")
def peluang_kirim(body: PeluangIn):
    teks = (body.text or "").strip()
    if not teks:
        return _error(400, "INVALID_INPUT", "Pesan tidak boleh kosong.")
    if (e := _kirim_ke_member(body.user_id, T.F3_BALASAN_ADMIN.format(isi=teks))):
        return e
    admin_db.catat_peluang(body.user_id, body.jenis, "kirim")
    log_id = db.catat(body.user_id, f"[pesan peluang {body.jenis}]", None, None, teks, "admin_kirim", "admin", 0,
                      rute="admin")
    return {"ok": True, "log_id": log_id}


@router.post("/peluang/lewati")
def peluang_lewati(body: PeluangIn):
    admin_db.catat_peluang(body.user_id, body.jenis, "lewati")
    return {"ok": True}


# ---------- Ringkasan ----------

PERIODE = {"hari": 1, "minggu": 7, "bulan": 30}


@router.get("/ringkasan")
def ringkasan(periode: Literal["hari", "minggu", "bulan"] = "minggu"):
    sekarang = admin_db.sekarang()
    mulai = (sekarang.replace(hour=0, minute=0, second=0, microsecond=0) if periode == "hari"
             else sekarang - timedelta(days=PERIODE[periode]))
    rows = [r for r in admin_db.log_periode(mulai) if r["action"] not in admin_db.BUKAN_PESAN_MEMBER]
    ke_admin = {"handoff_admin", "teruskan_admin"}
    dijawab = [r for r in rows if r["action"] not in ke_admin]
    tiket = admin_db.tiket_periode(mulai)
    lama_balas = [(_waktu(t["waktu_balas"]) - _waktu(t["waktu"])).total_seconds() / 60
                  for t in tiket if t.get("waktu_balas")]

    per_jam = Counter(_waktu(r["waktu"]).hour for r in rows)
    topik = Counter(t for t in (_topik(r) for r in rows) if t)
    member_chat = members.semua()
    return {
        "periode": periode, "mulai": mulai.isoformat(timespec="seconds"),
        "total_pesan": len(rows),
        "orang": len({r["user_id"] for r in rows}),
        "dijawab_prima": len(dijawab),
        "persen_dijawab_prima": round(100 * len(dijawab) / len(rows)) if rows else None,
        "perlu_admin": len(tiket),
        "perlu_admin_belum_selesai": sum(t["status"] == "Baru" for t in tiket),
        "menit_dihemat": len(dijawab) * config.MENIT_PER_CHAT,
        "rata_balas_admin_menit": round(sum(lama_balas) / len(lama_balas)) if lama_balas else None,
        "member_pernah_chat": len(member_chat),
        "per_jam": [{"jam": j, "jumlah": per_jam.get(j, 0)} for j in range(6, 22)],
        "topik": [{"nama": n, "jumlah": j} for n, j in topik.most_common(6)],
        "belum_terjawab": belum_terjawab(PERIODE[periode])["jumlah"],
    }


# ---------- web member ----------

@router_web.get("/pesan-baru")
def pesan_baru(user_id: str, setelah: int = 0):
    """Untuk widget Prima di web member: pesan admin yang belum ditampilkan (polling)."""
    rows = admin_db.log_admin_setelah(user_id, setelah)
    return {"pesan": [{"log_id": r["id"], "waktu": r["waktu"], "teks": r["balasan"],
                       "dari": "prima" if r["action"] == "admin_selesai" else "admin"} for r in rows],
            "terakhir": rows[-1]["id"] if rows else setelah}


@router_web.get("/riwayat")
def riwayat_member(user_id: str, sebelum: int | None = None, limit: int = 30):
    """Riwayat chat untuk widget Prima di web member (tanpa gelembung pengingat)."""
    r = riwayat(user_id, sebelum, limit)
    r["pesan"] = [p for p in r["pesan"] if p["dari"] != "pengingat"]
    return r
