"""Langkah 0: cek API key, daftar model, waktu respons, dan perilaku saat gagal.

Jalankan dari folder ai-service:   python scripts/cek_gemini.py
"""
import sys
import time
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))
from app import config, llm  # noqa: E402

print("== 1. API key ==")
if not config.GEMINI_API_KEY or config.GEMINI_API_KEY.startswith("isi_"):
    print("GEMINI_API_KEY belum diisi di file .env. Berhenti.")
    sys.exit(1)
print(f"Key terbaca (panjang {len(config.GEMINI_API_KEY)} karakter, isinya tidak ditampilkan).")

print("\n== 2. Model Gemini yang tersedia di akunmu ==")
try:
    nama = [m.name for m in llm._get_client().models.list() if "gemini" in m.name]
    for n in nama:
        print(" -", n.replace("models/", ""))
except Exception as e:
    print("Gagal mengambil daftar model:", e)
print(f"Model yang dipakai (GEMINI_MODEL di .env): {config.GEMINI_MODEL}")

print("\n== 3. Uji 3 pertanyaan ==")
for intent, teks in [("info_gym", "gym buka jam berapa kak?"),
                     ("info_gym", "jam buka pas ramadan gimana?"),
                     ("info_kebugaran", "makanan apa yang bagus buat nambah otot?")]:
    t0 = time.perf_counter()
    jawaban, err = llm.jawab(teks, intent)
    ms = (time.perf_counter() - t0) * 1000
    print(f"\n[{intent}] {teks}\n  waktu: {ms:.0f} ms")
    print("  jawaban:", jawaban if jawaban else f"GAGAL -> {err}")

print("\nSelesai. Laporkan ke utas: waktu respons, apakah ada GAGAL, dan batas kuota di AI Studio.")
