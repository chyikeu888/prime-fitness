"""Panggilan ke Gemini. Tidak pernah melempar error ke luar: kalau gagal, mengembalikan None."""
import logging
import time

from . import config

log = logging.getLogger("llm")
_client = None

ATURAN_UMUM = """Kamu adalah asisten chat Prime Fitness Studio (gym di Kabupaten Bogor) di Telegram.
Gaya: bahasa Indonesia santai dan sopan, panggil pengguna "kak", maksimal 4 kalimat, tanpa format markdown berlebihan.
Aturan penting:
- Fakta tentang gym (jam, harga, fasilitas, trainer, peraturan) HANYA boleh diambil dari INFO GYM di bawah. Jangan mengarang.
- Kalau informasinya tidak ada di INFO GYM atau tertulis BELUM ADA INFORMASI, katakan belum ada info dan sarankan menghubungi admin.
- Jangan memberi saran medis, diagnosis, atau obat.

INFO GYM:
{info_gym}
"""

ARAHAN_INTENT = {
    "info_gym": "Pengguna bertanya info gym. Jawab hanya dari INFO GYM.",
    "info_kebugaran": "Pengguna bertanya soal latihan/nutrisi/kebugaran umum. Jawab dengan pengetahuan umum yang aman, singkat, lalu sarankan konsultasi dengan coach Prime Fitness (Rinny atau Donni) untuk program pribadi.",
    "pendaftaran": "Pengguna ingin mendaftar member. Sebutkan harga paket yang relevan dari INFO GYM, bahwa ada biaya kartu member, dan arahkan datang ke resepsionis atau hubungi admin.",
    "perpanjangan": "Pengguna ingin memperpanjang membership. Sebutkan harga paket dari INFO GYM dan arahkan ke resepsionis atau admin.{status}",
    "tidak_yakin": "Maksud pengguna kurang jelas. Kalau berkaitan dengan gym atau kebugaran, jawab sesuai aturan. Kalau tidak berkaitan, tolak dengan sopan dan tawarkan menu (info gym, daftar, perpanjang, cek status, hubungi admin).",
}


def _get_client():
    global _client
    if _client is None:
        from google import genai
        from google.genai import types
        _client = genai.Client(
            api_key=config.GEMINI_API_KEY,
            http_options=types.HttpOptions(timeout=int(config.GEMINI_TIMEOUT_DETIK * 1000)),
        )
    return _client


def _info_gym():
    return config.INFO_GYM_PATH.read_text(encoding="utf-8")


def jawab(pesan: str, intent: str, status_member: str | None = None):
    """Mengembalikan (teks_jawaban | None, keterangan_error | None)."""
    if not config.GEMINI_API_KEY:
        return None, "GEMINI_API_KEY kosong"
    from google.genai import types
    arahan = ARAHAN_INTENT.get(intent, ARAHAN_INTENT["tidak_yakin"])
    arahan = arahan.replace("{status}", f" Data sistem: {status_member}" if status_member else "")
    t0 = time.perf_counter()
    try:
        resp = _get_client().models.generate_content(
            model=config.GEMINI_MODEL,
            contents=f"{arahan}\n\nPesan pengguna: {pesan}",
            config=types.GenerateContentConfig(
                system_instruction=ATURAN_UMUM.format(info_gym=_info_gym()),
                temperature=0.3,
                max_output_tokens=800,
            ),
        )
        teks = (resp.text or "").strip()
        log.info("Gemini %.0f ms", (time.perf_counter() - t0) * 1000)
        return (teks or None), (None if teks else "jawaban kosong")
    except Exception as e:  # key salah, kuota habis (429), timeout, jaringan
        log.warning("Gemini gagal: %s", e)
        return None, f"{type(e).__name__}: {str(e)[:200]}"
