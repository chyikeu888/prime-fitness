"""Layanan AI Prime Fitness Studio (FastAPI). Jalankan: uvicorn app.main:app --reload

Semua teks dan tombol dibuat di sini; kanal (bot Telegram) cukup menampilkan respons.
Pengingat WhatsApp (Fonnte) dikirim langsung dari layanan ini lewat POST /reminders/kirim-wa.
"""
import logging
import threading
import time
from contextlib import asynccontextmanager
from datetime import date
from typing import Literal

from fastapi import FastAPI, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field

from . import config, db, handoff, intent as model_intent, members, reminders, router, wa_fonnte
from . import templates as T

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(name)s: %(message)s")
log = logging.getLogger("ai-service")


@asynccontextmanager
async def lifespan(app):
    db.siapkan()
    if model_intent.muat_model():
        log.info("Model intent termuat (%s, ambang %.4f)", model_intent.versi(), model_intent.ambang())
    else:
        log.error("Model intent GAGAL dimuat: %s", model_intent.error_muat())
    yield


app = FastAPI(title="Prime Fitness Studio AI Service", version="0.2.0", lifespan=lifespan)


def error(status, code, message):
    return JSONResponse(status_code=status, content={"error": {"code": code, "message": message}})


@app.exception_handler(RequestValidationError)
async def _validasi(request: Request, exc: RequestValidationError):
    return error(422, "VALIDATION_ERROR", "Format request tidak sesuai.")


@app.exception_handler(Exception)
async def _lainnya(request: Request, exc: Exception):
    log.exception("Error tak terduga")
    return error(500, "INTERNAL_ERROR", "Terjadi kesalahan di server.")


# ---------- skema request ----------

class Profil(BaseModel):
    """Nama dari kanal chat. Opsional, dipakai untuk sapaan dan notifikasi admin."""
    first_name: str | None = Field(None, examples=["Rina"])
    nama_lengkap: str | None = Field(None, examples=["Rina Putri"])
    username: str | None = Field(None, examples=["rina_xxx"])


class PesanIn(BaseModel):
    text: str = Field(..., examples=["kak gym buka jam berapa ya?"])


class ChatIn(Profil):
    user_id: str = Field(..., examples=["telegram:111"])
    text: str = Field("", examples=["kak gym buka jam berapa ya?"],
                      description="Isi pesan, atau caption untuk pesan non-teks (boleh kosong)")
    jenis: Literal["teks", "foto", "file", "suara", "video", "stiker", "lainnya"] = Field(
        "teks", description="Non-teks di luar mode admin dijawab I3; di mode admin diteruskan")
    balas_pesan_id: int | None = Field(
        None, description="message_id pesan bot yang di-reply member (untuk mengenali balasan pengingat)")
    intent_paksa: str | None = Field(
        None, description="Diisi bot saat member menekan tombol klarifikasi (intent atau bukan_keduanya)")
    konteks: Literal["balas_pengingat"] | None = Field(
        None, description="balas_pengingat: member me-reply pesan pengingat, langsung diteruskan ke admin")


class MenuIn(Profil):
    user_id: str
    pilihan: Literal["start", "menu", "info_gym", "tips_kebugaran", "cek_membership", "chat_admin"]


class LinkIn(Profil):
    user_id: str = Field(..., examples=["telegram:222"])
    no_hp: str = Field(..., examples=["+6281234567802"])
    milik_sendiri: bool = Field(True, description="False bila kontak yang dibagikan milik orang lain (E9)")


class UserIn(Profil):
    user_id: str


class AkhiriIn(Profil):
    oleh: Literal["member", "admin"]
    user_id: str | None = Field(None, description="Wajib bila oleh=member")
    tiket_id: int | None = Field(None, description="oleh=admin: tiket yang ditandai selesai")
    admin_msg_id: int | None = Field(None, description="oleh=admin: alternatif tiket_id")


class NotifIn(BaseModel):
    tiket_id: int | None = None
    handoff_id: int | None = Field(None, description="Nama lama tiket_id")
    admin_msg_id: int


class BalasAdminIn(BaseModel):
    admin_msg_id: int = Field(..., description="id pesan K1/K2 di chat admin yang di-reply admin")
    text: str | None = Field(None, description="Kosong = tandai selesai")


class PengingatTerkirimIn(BaseModel):
    user_id: str
    jenis: str
    berakhir: str
    message_id: int | None = Field(None, description="Disimpan supaya reply member atasnya diteruskan ke admin")


# ---------- bantuan ----------

def _cek_teks(text: str):
    if not text.strip():
        return error(400, "INVALID_INPUT", "Teks tidak boleh kosong.")
    if len(text) > 500:
        return error(400, "INVALID_INPUT", "Teks maksimal 500 karakter.")
    if not model_intent.siap():
        return error(503, "MODEL_NOT_READY", "Model intent belum termuat.")
    return None


def _simpan_profil(body: Profil, user_id: str) -> bool:
    return db.simpan_profil(user_id, body.first_name, body.nama_lengkap, body.username)


def _nama(user_id: str, first_name: str | None = None) -> str | None:
    return members.nama_panggilan(members.cari_member(user_id), first_name or db.profil(user_id).get("first_name"))


def _respons(h: dict, **lain) -> dict:
    """Bentuk respons yang sama untuk semua endpoint percakapan."""
    buttons = h.get("buttons") or []
    return {
        "reply": h.get("reply") or "",
        "buttons": buttons,
        "options": [b["label"] for b in buttons],  # kompatibilitas: label tombol saja
        "action": h.get("action", "answered"),
        "mode_admin": bool(h.get("mode_admin", False)),
        "intent": h.get("intent"),
        "confidence": h.get("confidence"),
        "intent_model": h.get("intent_model"),
        "top3": h.get("top3"),
        "rute": h.get("rute"),
        "sumber": h.get("sumber"),
        "gemini_relevan": h.get("gemini_relevan"),
        "pilihan_tombol": h.get("pilihan_tombol"),
        "admin_notif": h.get("admin_notif"),
        "handoff_id": h.get("tiket_id"),
        **lain,
    }


def _catat(user_id, teks, h, durasi):
    return db.catat(user_id, teks, h.get("intent"), h.get("confidence"), h.get("reply"), h.get("action"),
                    h.get("sumber"), durasi, intent_model=h.get("intent_model"), rute=h.get("rute"),
                    pilihan_tombol=h.get("pilihan_tombol"), gemini_relevan=h.get("gemini_relevan"))


def _isi_pesan(body: ChatIn) -> str:
    """Isi pesan untuk log dan notifikasi admin. Non-teks diberi penanda, misalnya '[foto] caption'."""
    teks = body.text.strip()
    if body.jenis == "teks":
        return teks
    return f"{T.LABEL_NON_TEKS[body.jenis]} {teks}".strip()


def _teruskan_ke_admin(body: ChatIn, sesi: dict | None, t0: float) -> dict:
    """Mode admin aktif (atau balasan pengingat): pesan langsung ke admin, tanpa model dan Gemini."""
    body = body.model_copy(update={"text": _isi_pesan(body)})
    profil = db.profil(body.user_id)
    tiket_id = sesi["tiket_id"] if sesi else None
    h = {"action": "teruskan_admin", "sumber": "admin", "rute": "admin", "mode_admin": True}
    if tiket_id is None:  # pesan pertama: menjadi isi tiket
        h["reply"] = handoff.balasan_tiket_baru(T.F2_DITERUSKAN)
        h["buttons"] = [T.TOMBOL_KEMBALI]
        log_id = _catat(body.user_id, body.text, h, int((time.perf_counter() - t0) * 1000))
        handoff.buka_tiket(body.user_id, log_id)
        h["tiket_id"] = log_id
        h["admin_notif"] = handoff.notif_k1(body.user_id, profil, body.text, log_id)
    else:  # pesan lanjutan: diteruskan diam-diam (K2)
        _catat(body.user_id, body.text, h, int((time.perf_counter() - t0) * 1000))
        db.segarkan_sesi(sesi["id"])
        h["tiket_id"] = tiket_id
        h["admin_notif"] = handoff.notif_k2(body.user_id, profil, body.text, tiket_id)
    return _respons(h, durasi_ms=int((time.perf_counter() - t0) * 1000))


# ---------- endpoint ----------

@app.get("/health")
def health():
    return {"status": "ok", "model_loaded": model_intent.siap(), "model_version": model_intent.versi(),
            "ambang": model_intent.ambang() if model_intent.siap() else None}


@app.post("/predict-intent")
def predict_intent(body: PesanIn):
    if (e := _cek_teks(body.text)):
        return e
    t = model_intent.tebak(body.text)
    return {k: t[k] for k in ("intent", "confidence", "is_confident", "top3", "probabilities")} | {
        "model_version": model_intent.versi(), "ambang": model_intent.ambang()}


@app.post("/chat")
def chat(body: ChatIn):
    if body.jenis == "teks" and (e := _cek_teks(body.text)):
        return e
    if len(body.text) > 500:
        return error(400, "INVALID_INPUT", "Teks maksimal 500 karakter.")
    t0 = time.perf_counter()
    _simpan_profil(body, body.user_id)

    sesi = db.sesi_aktif(body.user_id)
    if sesi and not body.intent_paksa:
        return _teruskan_ke_admin(body, sesi, t0)
    balas_pengingat = body.konteks == "balas_pengingat" or (
        body.balas_pesan_id is not None and db.adalah_pesan_pengingat(body.user_id, body.balas_pesan_id))
    if balas_pengingat:  # aturan 6: reply atas pengingat langsung ke admin
        return _teruskan_ke_admin(body, None, t0)
    if body.jenis != "teks":  # I3: di luar mode admin, hanya teks yang dibaca
        h = {"reply": T.I3_NON_TEKS, "buttons": [T.TOMBOL_CHAT_ADMIN], "action": "non_teks",
             "sumber": "template", "rute": "langsung"}
        _catat(body.user_id, _isi_pesan(body), h, int((time.perf_counter() - t0) * 1000))
        return _respons(h, durasi_ms=int((time.perf_counter() - t0) * 1000))

    h = router.proses(body.user_id, body.text, body.intent_paksa, body.first_name)
    if h["action"] == "handoff_admin":
        h["reply"] = handoff.balasan_tiket_baru(T.F1_KELUHAN)
        h["buttons"] = [T.TOMBOL_KEMBALI]
        h["mode_admin"] = True
    durasi = int((time.perf_counter() - t0) * 1000)
    log_id = _catat(body.user_id, body.text, h, durasi)
    if h["action"] == "handoff_admin":
        handoff.buka_tiket(body.user_id, log_id)
        h["tiket_id"] = log_id
        h["admin_notif"] = handoff.notif_k1(body.user_id, db.profil(body.user_id), body.text, log_id)
    return _respons(h, durasi_ms=durasi)


@app.post("/menu")
def menu(body: MenuIn):
    """Tombol menu utama dan perintah /start, /menu, /admin."""
    baru = _simpan_profil(body, body.user_id)
    nama = _nama(body.user_id, body.first_name)
    if body.pilihan == "chat_admin":
        return handoff_start(UserIn(user_id=body.user_id))
    if body.pilihan == "start" and baru:
        h = {"reply": T.isi(T.C1_MEMBER_BARU, nama), "buttons": T.MENU}
    elif body.pilihan in ("start", "menu"):
        h = {"reply": T.isi(T.C2_MEMBER_LAMA, nama), "buttons": T.MENU}
    elif body.pilihan == "info_gym":
        h = {"reply": T.INFO_GYM_MENU}
    elif body.pilihan == "tips_kebugaran":
        h = {"reply": T.TIPS_KEBUGARAN_MENU}
    else:
        h = router.cek_membership(body.user_id)
    h.setdefault("sumber", "template")
    # Tombol menu, /start, dan /menu ikut mengakhiri mode admin: K4 ke admin, tanpa F4 ke member
    h["admin_notif"] = _notif_k4(body.user_id, db.akhiri_sesi(body.user_id))
    h["mode_admin"] = False
    return _respons(h)


@app.post("/link-account")
def link_account(body: LinkIn):
    """Menghubungkan akun chat dengan member lewat nomor HP (tombol Bagikan nomor HP)."""
    _simpan_profil(body, body.user_id)
    if not body.milik_sendiri:
        return _respons({"reply": T.E9_KONTAK_ORANG_LAIN, "buttons": [T.TOMBOL_BAGIKAN_HP],
                         "action": "need_phone"}, linked=False)
    m = members.cari_member_hp(body.no_hp)
    if m is None:
        return _respons({"reply": T.E8_TIDAK_DITEMUKAN, "buttons": [T.TOMBOL_CHAT_ADMIN]}, linked=False)
    db.simpan_akun(body.user_id, members.normalisasi_hp(body.no_hp))
    status = router.balasan_status(m)
    nama = members.nama_panggilan(m, body.first_name)
    reply = T.isi(T.E2_TERHUBUNG, nama) + "\n\n" + status["reply"]
    return _respons({**status, "reply": reply}, linked=True, nama=m["nama"])


def _notif_k4(user_id: str, sesi: dict | None) -> dict | None:
    """K4 untuk admin bila sesi yang berakhir sudah punya tiket (admin sudah menerima K1)."""
    if not sesi or not sesi["tiket_id"]:
        return None
    nama = handoff.nama_untuk_admin(user_id, db.profil(user_id))
    return {"jenis": "K4", "tiket_id": sesi["tiket_id"], "text": T.K4_KEMBALI.format(nama=nama), "buttons": []}


@app.post("/handoff/start")
def handoff_start(body: UserIn):
    """Tombol Chat Admin: aktifkan mode admin; pesan berikutnya menjadi isi tiket."""
    _simpan_profil(body, body.user_id)
    db.mulai_sesi(body.user_id)
    return _respons({"reply": T.F2_MINTA_PESAN, "action": "minta_pesan_admin", "mode_admin": True,
                     "sumber": "template", "rute": "admin"})


@app.post("/handoff/end")
def handoff_end(body: AkhiriIn):
    """Member menekan Kembali ke Prima (F4 ke member, K4 ke admin), atau admin menekan Tandai selesai (F5)."""
    if body.oleh == "member":
        if not body.user_id:
            return error(400, "INVALID_INPUT", "user_id wajib diisi.")
        sesi = db.akhiri_sesi(body.user_id)
        notif = _notif_k4(body.user_id, sesi)
        return _respons({"reply": T.F4_KEMBALI, "action": "kembali_asisten", "admin_notif": notif,
                         "tiket_id": sesi["tiket_id"] if sesi else None}, user_id=body.user_id)

    t = db.tiket(body.tiket_id) if body.tiket_id else (
        db.tiket_dari_pesan_admin(body.admin_msg_id) if body.admin_msg_id else None)
    if t is None:
        return error(404, "NOT_FOUND", "Tiket tidak ditemukan.")
    sudah = t["status"] == "Selesai"
    db.selesaikan_tiket(t["log_id"])
    sesi = db.sesi_aktif(t["user_id"])
    if sesi and sesi["tiket_id"] == t["log_id"]:
        db.akhiri_sesi(t["user_id"])
    return _respons({"reply": T.isi(T.F5_SELESAI, _nama(t["user_id"])), "action": "tiket_selesai",
                     "tiket_id": t["log_id"]}, user_id=t["user_id"], status="Selesai", sudah_selesai=sudah)


@app.post("/handoff/notif")
def handoff_notif(body: NotifIn):
    """Bot mencatat id pesan K1/K2 di chat admin, supaya reply admin bisa dikembalikan ke member."""
    tiket_id = body.tiket_id or body.handoff_id
    if not tiket_id or not db.simpan_pesan_admin(tiket_id, body.admin_msg_id):
        return error(404, "NOT_FOUND", "Tiket tidak ditemukan.")
    return {"ok": True}


@app.post("/handoff/reply")
def handoff_reply(body: BalasAdminIn):
    """Admin me-reply K1/K2: balasan dikirim ke member sebagai F3. Tiket tetap terbuka."""
    t = db.tiket_dari_pesan_admin(body.admin_msg_id)
    if t is None:
        return error(404, "NOT_FOUND", "Pesan itu bukan notifikasi tiket.")
    teks = (body.text or "").strip()
    if not teks:
        return handoff_end(AkhiriIn(oleh="admin", tiket_id=t["log_id"]))
    db.tambah_balasan_admin(t["log_id"], teks)
    db.segarkan_sesi_tiket(t["log_id"])
    db.catat(t["user_id"], f"[balasan admin untuk #{t['log_id']}]", t["intent"], None, teks,
             "admin_reply", "admin", 0, rute="admin")
    return {"user_id": t["user_id"], "handoff_id": t["log_id"], "tiket_id": t["log_id"], "status": t["status"],
            "reply": T.F3_BALASAN_ADMIN.format(isi=teks), "buttons": []}


@app.get("/handoff")
def handoff_list(status: str | None = None):
    """Daftar tiket (status Baru/Selesai)."""
    return db.daftar_tindak_lanjut(status)


@app.get("/handoff/status")
def handoff_status(user_id: str):
    sesi = db.sesi_aktif(user_id)
    return {"user_id": user_id, "mode_admin": sesi is not None, "tiket_id": sesi["tiket_id"] if sesi else None}


@app.get("/reminders/due")
def reminders_due(tanggal: date | None = None):
    """Pengingat yang perlu dikirim. `tanggal` opsional untuk simulasi (pura-pura hari ini tanggal itu)."""
    return reminders.jatuh_tempo(tanggal)


@app.post("/reminders/sent")
def reminders_sent(body: PengingatTerkirimIn):
    db.catat_pengingat(body.user_id, body.jenis, body.berakhir)
    if body.message_id is not None:
        db.simpan_pesan_pengingat(body.user_id, body.message_id, body.jenis)
    db.catat(body.user_id, f"[pengingat {body.jenis}]", "pengingat", None, None, "reminder", "sistem", 0)
    return {"ok": True}


_kunci_wa = threading.Lock()


def _jeda(detik: float):
    time.sleep(detik)


@app.post("/reminders/kirim-wa")
def reminders_kirim_wa(tanggal: date | None = None):
    """Kirim pengingat P1-P4 lewat WhatsApp (Fonnte). `tanggal` opsional untuk simulasi.

    PENGAMAN DEMO: hanya nomor di WA_NOMOR_UJI yang dikirimi; sisanya dihitung "dilewati".
    Jeda WA_JEDA_DETIK antarpesan. Hanya yang berhasil yang ditandai terkirim dan dicatat di log.
    """
    if not _kunci_wa.acquire(blocking=False):  # job harian dan /cek_pengingat berjalan bersamaan
        return error(409, "SEDANG_BERJALAN", "Pengiriman WA lain masih berjalan, coba lagi sebentar.")
    try:
        hari_ini = tanggal or date.today()
        aktif = wa_fonnte.aktif()
        ringkasan = {"aktif": aktif, "tanggal": hari_ini.isoformat(),
                     "terkirim": 0, "gagal": 0, "dilewati": 0, "detail": []}
        pernah_kirim = False
        for p in reminders.jatuh_tempo_wa(hari_ini):
            if not aktif:
                status, alasan = "dilewati", wa_fonnte.TIDAK_AKTIF
            elif not wa_fonnte.boleh_dikirim(p["no_hp"]):
                status, alasan = "dilewati", wa_fonnte.BUKAN_NOMOR_UJI
            else:
                if pernah_kirim:
                    _jeda(config.WA_JEDA_DETIK)
                pernah_kirim = True
                ok, alasan = wa_fonnte.kirim_wa(p["no_hp"], p["text"])
                status = "terkirim" if ok else "gagal"
                if ok:
                    db.catat_pengingat(p["user_id"], p["jenis"], p["berakhir"])
                    db.catat(p["user_id"], f"[pengingat {p['jenis']} via WhatsApp]", "pengingat", None,
                             p["text"], "reminder", "sistem", 0)
            ringkasan[status] += 1
            ringkasan["detail"].append({"nama": p["nama"], "no_hp": p["no_hp"], "jenis": p["jenis"],
                                        "status": status, "alasan": alasan})
        log.info("Pengingat WA %s: %d terkirim, %d gagal, %d dilewati", hari_ini,
                 ringkasan["terkirim"], ringkasan["gagal"], ringkasan["dilewati"])
        return ringkasan
    finally:
        _kunci_wa.release()


@app.get("/profil-bot")
def profil_bot():
    """Deskripsi, bio singkat, dan daftar perintah bot (dipasang bot saat mulai)."""
    return T.PROFIL_BOT


@app.get("/logs")
def logs(n: int = 20):
    """Untuk demo/debug: log terakhir."""
    return db.terbaru(n)
