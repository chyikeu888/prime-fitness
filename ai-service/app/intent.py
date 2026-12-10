"""Memuat model intent (hasil notebook Kaggle Versi 9) dan menebak intent satu pesan."""
import json

from . import config
from .preprocess import normalize_text

_model = None
_meta: dict = {}
_labels: list[str] = []
_error_muat = None


def muat_model() -> bool:
    global _model, _meta, _labels, _error_muat
    import joblib
    try:
        _meta = json.loads(config.META_PATH.read_text(encoding="utf-8"))
        _model = joblib.load(config.MODEL_PATH)
        _labels = list(_meta["labels"])
        _error_muat = None
    except Exception as e:  # file hilang, meta rusak, atau versi scikit-learn beda
        _model = None
        _error_muat = f"{type(e).__name__}: {e}"
    return _model is not None


def siap() -> bool:
    return _model is not None


def error_muat():
    return _error_muat


def versi() -> str:
    return _meta.get("model_version", "tidak-diketahui")


def ambang() -> float:
    """Ambang dari meta, kecuali ditimpa AMBANG_INTENT di .env."""
    if config.AMBANG_INTENT is not None:
        return config.AMBANG_INTENT
    return float(_meta.get("confidence_threshold", 0.5))


def _nama_kelas(k) -> str:
    # Model dilatih dengan label angka (indeks ke daftar labels di meta)
    try:
        return _labels[int(k)]
    except (ValueError, IndexError):
        return str(k)


def peluang(teks: str) -> dict[str, float]:
    proba = _model.predict_proba([normalize_text(teks)])[0]
    return {_nama_kelas(k): float(p) for k, p in zip(_model.classes_, proba)}


def tebak(teks: str) -> dict:
    """Intent teratas, apakah yakin, 3 tebakan teratas, dan peluang semua intent."""
    p = peluang(teks)
    urut = sorted(p.items(), key=lambda kv: kv[1], reverse=True)
    intent, conf = urut[0]
    return {
        "intent": intent,
        "confidence": round(conf, 4),
        "is_confident": conf >= ambang(),
        "top3": [{"intent": k, "peluang": round(v, 4)} for k, v in urut[:3]],
        "probabilities": {k: round(v, 4) for k, v in p.items()},
    }
