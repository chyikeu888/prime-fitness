"""Layanan AI Prime Fitness Studio (FastAPI). Jalankan: uvicorn app.main:app --reload

Chatbot Prima untuk web member (widget di dashboard member) dan API halaman Chat admin (/admin/*).
Semua teks dan tombol dibuat di sini; web cukup menampilkan respons. Web memanggil layanan ini dari
server (Laravel), dengan user_id "web:<id user>" dan data member yang sedang login (field `member`).
Pengunjung yang belum login (calon member) memakai user_id "web:tamu-<acak>" dengan member null.
"""
import logging
import time
from contextlib import asynccontextmanager
from typing import Literal

from fastapi import FastAPI, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field

from . import admin_api, config, db, handoff, intent as model_intent, members, router
from . import templates as T

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(name)s: %(message)s")
log = logging.getLogger("ai-service")


@asynccontextmanager
async def lifespan(app):
    db.siapkan()
    if model_intent.muat_model():
        log.info("Model intent termuat (%s, ambang %.4f)", model_intent.versi(), model_intent.ambang())
    else:
        log.error("Model intent GAGAL dimuat: %s", model_intent.error_muat())
    yield


app = FastAPI(title="Prime Fitness Studio AI Service", version="0.4.0", lifespan=lifespan)
app.include_router(admin_api.router)
app.include_router(admin_api.router_web)


@app.middleware("http")
async def _kunci_layanan(request: Request, call_next):
    """Layanan ini hanya dipanggil server web. Bila ADMIN_API_KEY diisi, semua endpoint (kecuali /health
    dan dokumentasi) wajib membawa header X-Admin-Key, karena log berisi data member asli."""
    bebas = request.url.path in ("/health", "/docs", "/openapi.json", "/redoc")
    if config.ADMIN_API_KEY and not bebas and request.headers.get("x-admin-key") != config.ADMIN_API_KEY:
        return JSONResponse(status_code=401, content={"error": {"code": "UNAUTHORIZED",
                                                                "message": "Kunci layanan salah atau tidak ada."}})
    return await call_next(request)


def error(status, code, message):
    return JSONResponse(status_code=status, content={"error": {"code": code, "message": message}})


@app.exception_handler(RequestValidationError)
async def _validasi(request: Request, exc: RequestValidationError):
    return error(422, "VALIDATION_ERROR", "Format request tidak sesuai.")


@app.exception_handler(Exception)
async def _lainnya(request: Request, exc: Exception):
    log.exception("Error tak terduga")
    return error(500, "INTERNAL_ERROR", "Terjadi kesalahan di server.")


# ---------- skema request ----------

class MemberWeb(BaseModel):
    """Data member dari web (tabel members, disinkron dari Google Sheet gym)."""
    nama: str = Field(..., examples=["PAK BUDI SANTOSO"])
    no_member: str | None = Field(None, examples=["017"])
    no_hp: str | None = Field(None, examples=["081316891965"])
    berakhir: str | None = Field(None, examples=["2027-01-04"],
                                 description="Tanggal membership berakhir (YYYY-MM-DD). Kosong = belum aktif")
    status: str | None = Field(None, examples=["active"], description="Status akun di web, mis. pending/active")


class Profil(BaseModel):
    """Nama akun dan data member. Opsional, dipakai untuk sapaan, cek membership, dan halaman admin.

    member diisi web untuk user yang sudah tercatat sebagai member. Bila field member tidak dikirim,
    data lama tetap dipakai; bila dikirim null, user dianggap bukan member (calon member)."""
    first_name: str | None = Field(None, examples=["Rina"])
    nama_lengkap: str | None = Field(None, examples=["Rina Putri"])
    username: str | None = Field(None, description="Tidak dipakai di web; dipertahankan untuk kanal lain")
    member: MemberWeb | None = None


class PesanIn(BaseModel):
    text: str = Field(..., examples=["kak gym buka jam berapa ya?"])


class ChatIn(Profil):
    user_id: str = Field(..., examples=["web:15"])
    text: str = Field("", examples=["kak gym buka jam berapa ya?"],
                      description="Isi pesan, atau caption untuk pesan non-teks (boleh kosong)")
    jenis: Literal["teks", "foto", "file", "suara", "video", "stiker", "lainnya"] = Field(
        "teks", description="Non-teks di luar mode admin dijawab I3; di mode admin diteruskan")
    intent_paksa: str | None = Field(
        None, description="Diisi web saat member menekan tombol klarifikasi (intent atau bukan_keduanya)")


class MenuIn(Profil):
    user_id: str
    pilihan: Literal["start", "menu", "info_gym", "tips_kebugaran", "cek_membership", "chat_admin"]


class UserIn(Profil):
    user_id: str


class AkhiriIn(Profil):
    oleh: Literal["member", "admin"]
    user_id: str | None = Field(None, description="Wajib bila oleh=member")
    tiket_id: int | None = Field(None, description="oleh=admin: tiket yang ditandai selesai")
    admin_msg_id: int | None = Field(None, description="oleh=admin: alternatif tiket_id")


# ---------- bantuan ----------

def _cek_teks(text: str):
    if not text.strip():
        return error(400, "INVALID_INPUT", "Teks tidak boleh kosong.")
    if len(text) > 500:
        return error(400, "INVALID_INPUT", "Teks maksimal 500 karakter.")
    if not model_intent.siap():
        return error(503, "MODEL_NOT_READY", "Model intent belum termuat.")
    return None


def _simpan_profil(body: Profil, user_id: str) -> bool:
    """Simpan nama akun dan data member dari web. True bila user ini baru pertama kali."""
    if "member" in body.model_fields_set:
        if body.member is None:
            db.hapus_member_web(user_id)
        else:
            m = body.member
            db.simpan_member_web(user_id, m.nama.strip(), m.no_member, m.no_hp,
                                 members.ke_tanggal(m.berakhir).isoformat() if members.ke_tanggal(m.berakhir) else None,
                                 m.status)
    return db.simpan_profil(user_id, body.first_name, body.nama_lengkap, body.username)


def _nama(user_id: str, first_name: str | None = None) -> str | None:
    return members.nama_panggilan(members.cari_member(user_id), first_name or db.profil(user_id).get("first_name"))


def _respons(h: dict, **lain) -> dict:
    """Bentuk respons yang sama untuk semua endpoint percakapan."""
    buttons = h.get("buttons") or []
    return {
        "reply": h.get("reply") or "",
        "buttons": buttons,
        "options": [b["label"] for b in buttons],  # kompatibilitas: label tombol saja
        "action": h.get("action", "answered"),
        "mode_admin": bool(h.get("mode_admin", False)),
        "intent": h.get("intent"),
        "confidence": h.get("confidence"),
        "intent_model": h.get("intent_model"),
        "top3": h.get("top3"),
        "rute": h.get("rute"),
        "sumber": h.get("sumber"),
        "gemini_relevan": h.get("gemini_relevan"),
        "pilihan_tombol": h.get("pilihan_tombol"),
        "admin_notif": h.get("admin_notif"),
        "handoff_id": h.get("tiket_id"),
        **lain,
    }


def _catat(user_id, teks, h, durasi):
    return db.catat(user_id, teks, h.get("intent"), h.get("confidence"), h.get("reply"), h.get("action"),
                    h.get("sumber"), durasi, intent_model=h.get("intent_model"), rute=h.get("rute"),
                    pilihan_tombol=h.get("pilihan_tombol"), gemini_relevan=h.get("gemini_relevan"),
                    tawarkan_admin=h.get("tawarkan_admin"))


def _isi_pesan(body: ChatIn) -> str:
    """Isi pesan untuk log dan notifikasi admin. Non-teks diberi penanda, misalnya '[foto] caption'."""
    teks = body.text.strip()
    if body.jenis == "teks":
        return teks
    return f"{T.LABEL_NON_TEKS[body.jenis]} {teks}".strip()


def _teruskan_ke_admin(body: ChatIn, sesi: dict | None, t0: float, asal: str = "tombol") -> dict:
    """Mode admin aktif: pesan langsung ke admin (menu Chat), tanpa model dan Gemini."""
    body = body.model_copy(update={"text": _isi_pesan(body)})
    profil = db.profil(body.user_id)
    tiket_id = sesi["tiket_id"] if sesi else None
    h = {"action": "teruskan_admin", "sumber": "admin", "rute": "admin", "mode_admin": True}
    if tiket_id is None:  # pesan pertama: menjadi isi tiket
        h["reply"] = handoff.balasan_tiket_baru(T.F2_DITERUSKAN)
        h["buttons"] = [T.TOMBOL_KEMBALI]
        log_id = _catat(body.user_id, body.text, h, int((time.perf_counter() - t0) * 1000))
        handoff.buka_tiket(body.user_id, log_id, asal)
        h["tiket_id"] = log_id
        h["admin_notif"] = handoff.notif_k1(body.user_id, profil, body.text, log_id)
    else:  # pesan lanjutan: diteruskan diam-diam (K2)
        _catat(body.user_id, body.text, h, int((time.perf_counter() - t0) * 1000))
        db.segarkan_sesi(sesi["id"])
        h["tiket_id"] = tiket_id
        h["admin_notif"] = handoff.notif_k2(body.user_id, profil, body.text, tiket_id)
    return _respons(h, durasi_ms=int((time.perf_counter() - t0) * 1000))


# ---------- endpoint ----------

@app.get("/health")
def health():
    return {"status": "ok", "model_loaded": model_intent.siap(), "model_version": model_intent.versi(),
            "ambang": model_intent.ambang() if model_intent.siap() else None}


@app.post("/predict-intent")
def predict_intent(body: PesanIn):
    if (e := _cek_teks(body.text)):
        return e
    t = model_intent.tebak(body.text)
    return {k: t[k] for k in ("intent", "confidence", "is_confident", "top3", "probabilities")} | {
        "model_version": model_intent.versi(), "ambang": model_intent.ambang()}


@app.post("/chat")
def chat(body: ChatIn):
    if body.jenis == "teks" and (e := _cek_teks(body.text)):
        return e
    if len(body.text) > 500:
        return error(400, "INVALID_INPUT", "Teks maksimal 500 karakter.")
    t0 = time.perf_counter()
    _simpan_profil(body, body.user_id)

    sesi = db.sesi_aktif(body.user_id)
    if sesi and not body.intent_paksa:
        return _teruskan_ke_admin(body, sesi, t0)
    if body.jenis != "teks":  # I3: di luar mode admin, hanya teks yang dibaca
        h = {"reply": T.I3_NON_TEKS, "buttons": [T.TOMBOL_CHAT_ADMIN], "action": "non_teks",
             "sumber": "template", "rute": "langsung"}
        _catat(body.user_id, _isi_pesan(body), h, int((time.perf_counter() - t0) * 1000))
        return _respons(h, durasi_ms=int((time.perf_counter() - t0) * 1000))

    h = router.proses(body.user_id, body.text, body.intent_paksa, body.first_name)
    if h["action"] == "handoff_admin":
        h["reply"] = handoff.balasan_tiket_baru(T.F1_KELUHAN)
        h["buttons"] = [T.TOMBOL_KEMBALI]
        h["mode_admin"] = True
    durasi = int((time.perf_counter() - t0) * 1000)
    log_id = _catat(body.user_id, body.text, h, durasi)
    if h["action"] == "handoff_admin":
        handoff.buka_tiket(body.user_id, log_id, "tombol" if h.get("rute") == "klarifikasi" else "model")
        h["tiket_id"] = log_id
        h["admin_notif"] = handoff.notif_k1(body.user_id, db.profil(body.user_id), body.text, log_id)
    return _respons(h, durasi_ms=durasi)


@app.post("/menu")
def menu(body: MenuIn):
    """Tombol menu utama (start = widget dibuka pertama kali, menu = tampilkan menu)."""
    baru = _simpan_profil(body, body.user_id)
    nama = _nama(body.user_id, body.first_name)
    if body.pilihan == "chat_admin":
        return handoff_start(UserIn(user_id=body.user_id))
    if body.pilihan == "start" and baru:
        h = {"reply": T.isi(T.C1_MEMBER_BARU, nama), "buttons": T.MENU}
    elif body.pilihan in ("start", "menu"):
        h = {"reply": T.isi(T.C2_MEMBER_LAMA, nama), "buttons": T.MENU}
    elif body.pilihan == "info_gym":
        h = {"reply": T.INFO_GYM_MENU}
    elif body.pilihan == "tips_kebugaran":
        h = {"reply": T.TIPS_KEBUGARAN_MENU}
    else:
        h = router.cek_membership(body.user_id)
    h.setdefault("sumber", "template")
    # Tombol menu, /start, dan /menu ikut mengakhiri mode admin: K4 ke admin, tanpa F4 ke member
    h["admin_notif"] = _notif_k4(body.user_id, db.akhiri_sesi(body.user_id))
    h["mode_admin"] = False
    return _respons(h)


def _notif_k4(user_id: str, sesi: dict | None) -> dict | None:
    """K4 untuk admin bila sesi yang berakhir sudah punya tiket (admin sudah menerima K1)."""
    if not sesi or not sesi["tiket_id"]:
        return None
    nama = handoff.nama_untuk_admin(user_id, db.profil(user_id))
    return {"jenis": "K4", "tiket_id": sesi["tiket_id"], "text": T.K4_KEMBALI.format(nama=nama), "buttons": []}


@app.post("/handoff/start")
def handoff_start(body: UserIn):
    """Tombol Chat Admin: aktifkan mode admin; pesan berikutnya menjadi isi tiket."""
    _simpan_profil(body, body.user_id)
    db.mulai_sesi(body.user_id)
    return _respons({"reply": T.F2_MINTA_PESAN, "action": "minta_pesan_admin", "mode_admin": True,
                     "sumber": "template", "rute": "admin"})


@app.post("/handoff/end")
def handoff_end(body: AkhiriIn):
    """Member menekan Kembali ke Prima (F4 ke member, K4 ke admin), atau admin menekan Tandai selesai (F5)."""
    if body.oleh == "member":
        if not body.user_id:
            return error(400, "INVALID_INPUT", "user_id wajib diisi.")
        sesi = db.akhiri_sesi(body.user_id)
        notif = _notif_k4(body.user_id, sesi)
        return _respons({"reply": T.F4_KEMBALI, "action": "kembali_asisten", "admin_notif": notif,
                         "tiket_id": sesi["tiket_id"] if sesi else None}, user_id=body.user_id)

    t = db.tiket(body.tiket_id) if body.tiket_id else (
        db.tiket_dari_pesan_admin(body.admin_msg_id) if body.admin_msg_id else None)
    if t is None:
        return error(404, "NOT_FOUND", "Tiket tidak ditemukan.")
    sudah = t["status"] == "Selesai"
    db.selesaikan_tiket(t["log_id"])
    sesi = db.sesi_aktif(t["user_id"])
    if sesi and sesi["tiket_id"] == t["log_id"]:
        db.akhiri_sesi(t["user_id"])
    return _respons({"reply": T.isi(T.F5_SELESAI, _nama(t["user_id"])), "action": "tiket_selesai",
                     "tiket_id": t["log_id"]}, user_id=t["user_id"], status="Selesai", sudah_selesai=sudah)


@app.get("/handoff")
def handoff_list(status: str | None = None):
    """Daftar tiket (status Baru/Selesai)."""
    return db.daftar_tindak_lanjut(status)


@app.get("/handoff/status")
def handoff_status(user_id: str):
    sesi = db.sesi_aktif(user_id)
    return {"user_id": user_id, "mode_admin": sesi is not None, "tiket_id": sesi["tiket_id"] if sesi else None}


@app.get("/logs")
def logs(n: int = 20):
    """Untuk demo/debug: log terakhir."""
    return db.terbaru(n)
