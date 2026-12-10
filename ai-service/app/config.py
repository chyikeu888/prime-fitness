"""Membaca pengaturan dari file .env (API key, nama model, ambang, lokasi file)."""
import os
from pathlib import Path
from zoneinfo import ZoneInfo

from dotenv import load_dotenv

BASE_DIR = Path(__file__).resolve().parent.parent
load_dotenv(BASE_DIR / ".env")


def _path(nama_env: str, bawaan: str) -> Path:
    p = Path(os.getenv(nama_env, bawaan).strip())
    return p if p.is_absolute() else BASE_DIR / p


def _float_opsional(nama_env: str):
    nilai = os.getenv(nama_env, "").strip()
    return float(nilai) if nilai else None


GEMINI_API_KEY = os.getenv("GEMINI_API_KEY", "").strip()
GEMINI_MODEL = os.getenv("GEMINI_MODEL", "gemini-3.5-flash-lite").strip()
GEMINI_TIMEOUT_DETIK = float(os.getenv("GEMINI_TIMEOUT_DETIK", "10"))

# Kosong = pakai confidence_threshold dari intent_meta.json
AMBANG_INTENT = _float_opsional("AMBANG_INTENT")

MODEL_PATH = _path("MODEL_PATH", "models/intent_tfidf_lr.joblib")
META_PATH = _path("META_PATH", "models/intent_meta.json")
DB_PATH = _path("DB_PATH", "log_percakapan.db")
INFO_GYM_PATH = BASE_DIR / "data" / "info_gym.md"
WIB = ZoneInfo("Asia/Jakarta")
# Mode admin berakhir diam-diam bila tidak ada pesan selama ini
BATAS_DIAM_ADMIN_JAM = float(os.getenv("BATAS_DIAM_ADMIN_JAM", "2"))
# Jam layanan admin (asumsi simulasi, dokumen Template bagian L)
JAM_ADMIN_BUKA = 8
JAM_ADMIN_TUTUP = 21

# Halaman Chat admin di web (Laravel) memanggil /admin/* dan /chat/riwayat, /chat/pesan-baru.
# Kunci untuk header X-Admin-Key. Kosong = tanpa kunci (hanya untuk lokal/demo).
ADMIN_API_KEY = os.getenv("ADMIN_API_KEY", "").strip()
# Perkiraan menit kerja admin yang dihemat untuk setiap chat yang dijawab Prima (angka Ringkasan)
MENIT_PER_CHAT = 2
