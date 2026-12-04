"""Memuat model intent (hasil notebook Kaggle) dan menebak intent satu pesan."""
import json
import __main__

from . import config
from .preprocess import SLANG, bersihkan, bersihkan_batch

# Model disimpan dari notebook, tempat bersihkan_batch hidup di modul __main__.
# Supaya joblib bisa membukanya di FastAPI, fungsi itu kita "titipkan" ke __main__.
__main__.SLANG = SLANG
__main__.bersihkan = bersihkan
__main__.bersihkan_batch = bersihkan_batch

_model = None
_meta = {"model_version": "tidak-diketahui"}
_error_muat = None


def muat_model():
    global _model, _meta, _error_muat
    import joblib
    try:
        _model = joblib.load(config.MODEL_PATH)
        if config.META_PATH.exists():
            _meta = json.loads(config.META_PATH.read_text(encoding="utf-8"))
        _error_muat = None
    except Exception as e:  # file hilang / versi scikit-learn beda
        _model = None
        _error_muat = f"{type(e).__name__}: {e}"
    return _model is not None


def siap() -> bool:
    return _model is not None


def error_muat():
    return _error_muat


def versi() -> str:
    return _meta.get("model_version", "tidak-diketahui")


def tebak(teks: str) -> dict:
    proba = _model.predict_proba([teks])[0]
    kelas = [str(k) for k in _model.classes_]
    urut = proba.argsort()[::-1]
    return {
        "intent": kelas[urut[0]],
        "confidence": round(float(proba[urut[0]]), 3),
        "is_confident": bool(proba[urut[0]] >= config.AMBANG_INTENT),
        "kedua": kelas[urut[1]],
        "confidence_kedua": round(float(proba[urut[1]]), 3),
        "probabilities": {k: round(float(p), 3) for k, p in zip(kelas, proba)},
    }
