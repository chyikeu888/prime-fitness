"""Normalisasi teks. HARUS identik dengan fungsi normalize_text di notebook Kaggle Versi 9."""
import re

REPEATED_CHAR = re.compile(r"([^\d\s])\1{2,}")
WHITESPACE = re.compile(r"\s+")


def normalize_text(text) -> str:
    """Huruf kecil, huruf berulang tiga kali atau lebih menjadi dua, dan spasi dirapikan.

    Angka tidak ikut dipendekkan agar nominal seperti 150.000 tetap utuh.
    """
    text = str(text).lower()
    text = REPEATED_CHAR.sub(r"\1\1", text)
    return WHITESPACE.sub(" ", text).strip()
