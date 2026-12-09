"""Layanan AI Prime Fitness (FastAPI). Jalankan: uvicorn app.main:app --reload"""
import logging
import time
from contextlib import asynccontextmanager

from fastapi import FastAPI, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field

from datetime import date

from . import db, intent as model_intent, members, reminders, router
from .templates import TEMPLATE

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(name)s: %(message)s")
log = logging.getLogger("ai-service")


@asynccontextmanager
async def lifespan(app):
    db.siapkan()
    if model_intent.muat_model():
        log.info("Model intent termuat (%s)", model_intent.versi())
    else:
        log.error("Model intent GAGAL dimuat: %s", model_intent.error_muat())
    yield


app = FastAPI(title="Prime Fitness AI Service", version="0.1.0", lifespan=lifespan)


def error(status, code, message):
    return JSONResponse(status_code=status, content={"error": {"code": code, "message": message}})


@app.exception_handler(RequestValidationError)
async def _validasi(request: Request, exc: RequestValidationError):
    return error(422, "VALIDATION_ERROR", "Format request tidak sesuai.")


@app.exception_handler(Exception)
async def _lainnya(request: Request, exc: Exception):
    log.exception("Error tak terduga")
    return error(500, "INTERNAL_ERROR", "Terjadi kesalahan di server.")


class PesanIn(BaseModel):
    text: str = Field(..., examples=["kak gym buka jam berapa ya?"])


class ChatIn(BaseModel):
    user_id: str = Field(..., examples=["telegram:111"])
    text: str = Field(..., examples=["kak gym buka jam berapa ya?"])
    intent_paksa: str | None = Field(None, description="Diisi bot saat pengguna menekan tombol menu/klarifikasi")


class LinkIn(BaseModel):
    user_id: str = Field(..., examples=["telegram:222"])
    no_hp: str = Field(..., examples=["+6281234567802"])


def _cek_teks(text: str):
    if not text.strip():
        return error(400, "INVALID_INPUT", "Teks tidak boleh kosong.")
    if len(text) > 500:
        return error(400, "INVALID_INPUT", "Teks maksimal 500 karakter.")
    if not model_intent.siap():
        return error(503, "MODEL_NOT_READY", "Model intent belum termuat.")
    return None


@app.get("/health")
def health():
    return {"status": "ok", "model_loaded": model_intent.siap(), "model_version": model_intent.versi()}


@app.post("/predict-intent")
def predict_intent(body: PesanIn):
    if (e := _cek_teks(body.text)):
        return e
    t = model_intent.tebak(body.text)
    return {k: t[k] for k in ("intent", "confidence", "is_confident", "probabilities")} | {
        "model_version": model_intent.versi()}


@app.post("/chat")
def chat(body: ChatIn):
    if (e := _cek_teks(body.text)):
        return e
    t0 = time.perf_counter()
    h = router.proses(body.user_id, body.text, body.intent_paksa)
    durasi = int((time.perf_counter() - t0) * 1000)
    sumber_log = h["sumber"] + ("+tombol" if body.intent_paksa else "")
    log_id = db.catat(body.user_id, body.text, h["intent"], h["confidence"], h["reply"],
                      h["action"], sumber_log, durasi)
    return {"reply": h["reply"], "intent": h["intent"], "confidence": h["confidence"],
            "action": h["action"], "options": h["options"], "sumber": h["sumber"],
            "durasi_ms": durasi,
            "handoff_id": log_id if h["action"] == "handoff_admin" else None}


@app.post("/link-account")
def link_account(body: LinkIn):
    """Menghubungkan akun chat (mis. Telegram) dengan member lewat nomor HP."""
    m = members.cari_member_hp(body.no_hp)
    if m is None:
        return {"linked": False, "reply": TEMPLATE["member_tidak_ditemukan"]}
    db.simpan_akun(body.user_id, members.normalisasi_hp(body.no_hp))
    return {"linked": True, "nama": m["nama"],
            "reply": f"Terima kasih, akun kak {m['nama']} sudah terhubung ✅\n{members.ringkas_status(m)}"}


class PengingatTerkirimIn(BaseModel):
    user_id: str
    jenis: str
    berakhir: str


@app.get("/reminders/due")
def reminders_due(tanggal: date | None = None):
    """Pengingat yang perlu dikirim. `tanggal` opsional untuk demo (pura-pura hari ini tanggal itu)."""
    return reminders.jatuh_tempo(tanggal)


@app.post("/reminders/sent")
def reminders_sent(body: PengingatTerkirimIn):
    db.catat_pengingat(body.user_id, body.jenis, body.berakhir)
    db.catat(body.user_id, f"[pengingat {body.jenis}]", "pengingat", None, None, "reminder", "sistem", 0)
    return {"ok": True}


class NotifIn(BaseModel):
    handoff_id: int
    admin_msg_id: int


class BalasAdminIn(BaseModel):
    admin_msg_id: int = Field(..., description="id pesan notifikasi 🔔 yang di-reply admin")
    text: str | None = Field(None, description="Kosong = hanya tandai selesai")


@app.post("/handoff/notif")
def handoff_notif(body: NotifIn):
    """Bot mencatat id pesan notifikasi admin, supaya reply admin bisa dikembalikan ke member."""
    if not db.simpan_notif_admin(body.handoff_id, body.admin_msg_id):
        return error(404, "NOT_FOUND", "Tiket tindak lanjut tidak ditemukan.")
    return {"ok": True}


@app.post("/handoff/reply")
def handoff_reply(body: BalasAdminIn):
    """Admin membalas (atau menandai selesai) notifikasi. Balasan dicatat di log, status jadi Selesai."""
    t = db.tiket_dari_notif(body.admin_msg_id)
    if t is None:
        return error(404, "NOT_FOUND", "Pesan itu bukan notifikasi tindak lanjut.")
    teks = (body.text or "").strip() or None
    db.selesaikan(t["log_id"], teks)
    if teks:
        db.catat(t["user_id"], f"[balasan admin untuk #{t['log_id']}]", t["intent"], None, teks,
                 "admin_reply", "admin", 0)
    return {"user_id": t["user_id"], "handoff_id": t["log_id"], "status": "Selesai"}


@app.get("/handoff")
def handoff_list(status: str | None = None):
    """Daftar tindak lanjut (status Baru/Selesai)."""
    return db.daftar_tindak_lanjut(status)


@app.get("/logs")
def logs(n: int = 20):
    """Untuk demo/debug: 20 log terakhir."""
    return db.terbaru(n)
