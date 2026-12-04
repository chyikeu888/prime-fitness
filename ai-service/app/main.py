"""Layanan AI Prime Fitness (FastAPI). Jalankan: uvicorn app.main:app --reload"""
import logging
import time
from contextlib import asynccontextmanager

from fastapi import FastAPI, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field

from . import db, intent as model_intent, router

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
    h = router.proses(body.user_id, body.text)
    durasi = int((time.perf_counter() - t0) * 1000)
    db.catat(body.user_id, body.text, h["intent"], h["confidence"], h["reply"],
             h["action"], h["sumber"], durasi)
    return {"reply": h["reply"], "intent": h["intent"], "confidence": h["confidence"],
            "action": h["action"], "options": h["options"], "sumber": h["sumber"],
            "durasi_ms": durasi}


@app.get("/logs")
def logs(n: int = 20):
    """Untuk demo/debug: 20 log terakhir."""
    return db.terbaru(n)
