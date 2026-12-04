"""Membaca pengaturan dari file .env (API key, nama model, ambang, lokasi file)."""
import os
from pathlib import Path
from dotenv import load_dotenv

BASE_DIR = Path(__file__).resolve().parent.parent
load_dotenv(BASE_DIR / ".env")


def _path(nama_env: str, bawaan: str) -> Path:
    p = Path(os.getenv(nama_env, bawaan))
    return p if p.is_absolute() else BASE_DIR / p


GEMINI_API_KEY = os.getenv("GEMINI_API_KEY", "").strip()
GEMINI_MODEL = os.getenv("GEMINI_MODEL", "gemini-3.5-flash-lite").strip()
GEMINI_TIMEOUT_DETIK = float(os.getenv("GEMINI_TIMEOUT_DETIK", "15"))
AMBANG_INTENT = float(os.getenv("AMBANG_INTENT", "0.5"))

MODEL_PATH = _path("MODEL_PATH", "models/model_a_tfidf_lr.joblib")
META_PATH = _path("META_PATH", "models/intent_meta.json")
DB_PATH = _path("DB_PATH", "log_percakapan.db")
INFO_GYM_PATH = BASE_DIR / "data" / "info_gym.md"
MEMBER_PATH = BASE_DIR / "data" / "member_tiruan.json"
