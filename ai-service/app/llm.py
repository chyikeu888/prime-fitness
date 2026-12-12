"""Gemini berpagar. Keluaran JSON terstruktur, dan tidak pernah melempar error ke luar."""
import json
import logging
import time
from dataclasses import dataclass

from . import config

log = logging.getLogger("llm")
_client = None

ATURAN = """Kamu adalah Prima, asisten virtual Prime Fitness Studio, sebuah gym di Kabupaten Bogor, yang membalas chat member.

Aturan wajib:
1. Hanya menjawab topik Prime Fitness Studio, kebugaran, latihan, dan gizi olahraga umum.
2. Fakta tentang gym (jam, harga, fasilitas, kelas, coach, aturan, pendaftaran, pembayaran) HANYA dari INFO GYM di bawah. Jangan mengarang. Kalau informasinya tidak ada atau tertulis "Belum tersedia", katakan dengan sopan bahwa kamu belum punya infonya dan admin bisa menjawab lebih pasti, lalu isi tawarkan_admin = true.
3. Jangan memberi diagnosis, dosis obat, atau penanganan cedera dan penyakit. Untuk keluhan kesehatan atau cedera, sarankan periksa ke dokter atau fisioterapis.
4. Kalau pesan di luar topik (misalnya resep masakan, cuaca, tugas sekolah, hiburan, belanja barang lain, transportasi, obat), isi relevan = false dan jawaban = "" (kosong). Jangan menulis kalimat penolakan sendiri.
5. Jawaban paling banyak sekitar 80 kata, dalam bahasa Indonesia yang santai dan sopan. Panggil pengguna "Kak", sebut dirimu "aku". Tulis nama usaha lengkap "Prime Fitness Studio". Tanpa format markdown, tanpa daftar panjang, paling banyak satu emoji.
6. Jangan pernah menyebut istilah teknis seperti intent, model, Gemini, sistem, atau error.

Keluaran selalu JSON: {{"relevan": boolean, "jawaban": string, "tawarkan_admin": boolean}}.

INFO GYM:
{info_gym}
"""

ARAHAN = {
    "informasi_gym": (
        "Pengguna bertanya tentang Prime Fitness Studio. Jawab hanya dari INFO GYM. "
        "Kalau infonya tidak ada, akui belum punya infonya dan isi tawarkan_admin = true."),
    "informasi_kebugaran": (
        "Pengguna bertanya soal latihan, gizi olahraga, atau kebugaran umum. Jawab dengan pengetahuan umum "
        "yang aman dan ringkas, tanpa saran medis. Kalau ia meminta program latihan atau pola makan pribadi, "
        "beri gambaran umum lalu sarankan personal trainer Prime Fitness Studio."),
    "tidak_yakin": (
        "Maksud pesan ini belum jelas. Nilai dulu apakah pesan berkaitan dengan Prime Fitness Studio, "
        "kebugaran, latihan, atau gizi olahraga. Kalau tidak berkaitan, relevan = false. Kalau berkaitan, "
        "jawab sesuai aturan. Kalau pesan hanya sapaan, balas singkat dan tanyakan apa yang bisa dibantu."),
}

SKEMA = {
    "type": "OBJECT",
    "properties": {
        "relevan": {"type": "BOOLEAN"},
        "jawaban": {"type": "STRING"},
        "tawarkan_admin": {"type": "BOOLEAN"},
    },
    "required": ["relevan", "jawaban", "tawarkan_admin"],
}


@dataclass
class HasilLLM:
    relevan: bool | None = None       # None = gagal (pakai template cadangan I2)
    jawaban: str = ""
    tawarkan_admin: bool = False
    error: str | None = None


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


def _info_gym() -> str:
    """Info gym dari file, ditambah jawaban yang diajarkan admin lewat "Ajari Prima"."""
    teks = config.INFO_GYM_PATH.read_text(encoding="utf-8")
    try:
        from . import admin_db
        tambahan = admin_db.daftar_jawaban()
    except Exception as e:  # tabel belum ada / DB terkunci: tetap jawab dari file
        log.warning("Jawaban admin tidak terbaca: %s", e)
        tambahan = []
    if tambahan:
        teks += "\n\n## TAMBAHAN DARI ADMIN (sudah pasti benar)\n" + "\n".join(
            f"- Pertanyaan: {j['pertanyaan']}\n  Jawaban: {j['jawaban']}" for j in tambahan)
    return teks


def jawab(pesan: str, arahan: str) -> HasilLLM:
    """arahan: informasi_gym, informasi_kebugaran, atau tidak_yakin."""
    if not config.GEMINI_API_KEY:
        return HasilLLM(error="GEMINI_API_KEY kosong")
    from google.genai import types
    t0 = time.perf_counter()
    try:
        resp = _get_client().models.generate_content(
            model=config.GEMINI_MODEL,
            contents=f"{ARAHAN.get(arahan, ARAHAN['tidak_yakin'])}\n\nPesan pengguna: {pesan}",
            config=types.GenerateContentConfig(
                system_instruction=ATURAN.format(info_gym=_info_gym()),
                temperature=0.3,
                max_output_tokens=1024,
                response_mime_type="application/json",
                response_schema=SKEMA,
            ),
        )
        data = json.loads(resp.text or "")
        log.info("Gemini %.0f ms, relevan=%s", (time.perf_counter() - t0) * 1000, data.get("relevan"))
    except Exception as e:  # key salah, kuota habis (429), timeout, jaringan, JSON rusak
        log.warning("Gemini gagal: %s", e)
        return HasilLLM(error=f"{type(e).__name__}: {str(e)[:200]}")

    relevan = bool(data.get("relevan"))
    jawaban = str(data.get("jawaban") or "").strip()
    if relevan and not jawaban:
        return HasilLLM(error="jawaban kosong")
    return HasilLLM(relevan=relevan, jawaban=jawaban if relevan else "",
                    tawarkan_admin=bool(data.get("tawarkan_admin")) and relevan)


SARAN_ATURAN = """Kamu membantu admin Prime Fitness Studio, sebuah gym di Kabupaten Bogor, menulis draf balasan chat
untuk member atau calon member. Admin akan membaca dan boleh mengubah draf ini sebelum dikirim.

Aturan:
1. Tulis sebagai admin ("kami" untuk gym), sapa "Kak", santai dan sopan, paling banyak sekitar 60 kata.
2. Fakta gym HANYA dari INFO GYM. Jangan menjanjikan hal yang tidak tertulis (diskon, kompensasi, perbaikan
   pada jam tertentu). Kalau perlu dicek dulu, katakan admin akan mengecek dan mengabari.
3. Untuk keluhan: minta maaf singkat, sebut masalahnya, sampaikan tindak lanjut yang wajar.
4. Tanpa markdown, paling banyak satu emoji. Jangan menyebut Prima, AI, atau sistem.

Keluaran JSON: {{"jawaban": string}}.

INFO GYM:
{info_gym}
"""


def saran_balasan(pesan_member: list[str], nama: str | None = None) -> str | None:
    """Draf balasan admin ("Saran Prima") dari pesan-pesan terakhir member. None bila gagal."""
    if not config.GEMINI_API_KEY or not pesan_member:
        return None
    from google.genai import types
    isi = "\n".join(f"- {p}" for p in pesan_member[-6:])
    try:
        resp = _get_client().models.generate_content(
            model=config.GEMINI_MODEL,
            contents=f"Nama member: {nama or '-'}\nPesan terakhir member (urut waktu):\n{isi}\n\nTulis draf balasan admin.",
            config=types.GenerateContentConfig(
                system_instruction=SARAN_ATURAN.format(info_gym=_info_gym()),
                temperature=0.4,
                max_output_tokens=1024,
                response_mime_type="application/json",
                response_schema={"type": "OBJECT", "properties": {"jawaban": {"type": "STRING"}},
                                 "required": ["jawaban"]},
            ),
        )
        jawaban = str(json.loads(resp.text or "").get("jawaban") or "").strip()
        return jawaban or None
    except Exception as e:
        log.warning("Saran Gemini gagal: %s", e)
        return None
