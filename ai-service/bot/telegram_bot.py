"""Bot Telegram Prime Fitness Studio. Semua teks dan tombol berasal dari layanan AI (FastAPI);
bot hanya menampilkan respons dan meneruskan pesan antara member dan admin.

Jalankan (server FastAPI harus sudah jalan di terminal lain):
    python bot/telegram_bot.py
"""
import html
import logging
import os
import re
from datetime import time as jam
from pathlib import Path
from zoneinfo import ZoneInfo

import httpx
from dotenv import load_dotenv
from telegram import (BotCommand, InlineKeyboardButton, InlineKeyboardMarkup, KeyboardButton, Message,
                      ReplyKeyboardMarkup, ReplyKeyboardRemove, Update)
from telegram.constants import ChatAction, ParseMode
from telegram.ext import (Application, CallbackQueryHandler, CommandHandler, ContextTypes,
                          MessageHandler, filters)

load_dotenv(Path(__file__).resolve().parent.parent / ".env")
TOKEN = os.getenv("TELEGRAM_BOT_TOKEN", "").strip()
AI_URL = os.getenv("AI_SERVICE_URL", "http://127.0.0.1:8000").rstrip("/")
ADMIN_CHAT_ID = int(os.getenv("ADMIN_CHAT_ID", "0").strip() or 0)

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(name)s: %(message)s")
logging.getLogger("httpx").setLevel(logging.WARNING)
log = logging.getLogger("bot")

# Dipakai hanya bila layanan AI tidak bisa dihubungi (teks I2 dokumen Template)
GANGGUAN = ("Maaf, Kak, aku belum bisa menjawab sekarang. Coba kirim ulang beberapa saat lagi, "
            "atau tanya langsung ke admin.")
REAKSI_TERKIRIM = "👍"  # Telegram tidak menyediakan reaksi tanda centang
TOMBOL_PER_BARIS = 2
# Jenis pesan non-teks yang bisa diberi caption saat disalin
BISA_CAPTION = ("photo", "document", "video", "audio", "voice", "animation")
# Pengiriman WA berjeda 3 detik antarpesan (timeout Fonnte 15 detik per pesan), jadi butuh waktu lebih lama
WA_TIMEOUT_DETIK = 600


# ---------- bantuan ----------

def uid(chat_id) -> str:
    return f"telegram:{chat_id}"


def chat_id_dari(user_id: str) -> int:
    return int(user_id.split(":", 1)[1])


def profil(update: Update) -> dict:
    u = update.effective_user
    return {"first_name": u.first_name, "nama_lengkap": u.full_name, "username": u.username}


def ke_html(teks: str) -> str:
    """Template memakai **tebal**; Telegram memakai HTML."""
    return re.sub(r"\*\*(.+?)\*\*", r"<b>\1</b>", html.escape(teks or ""), flags=re.S)


def ada_kontak(buttons: list[dict]) -> bool:
    return any(b["payload"] == "kontak:bagikan" for b in buttons or [])


def markup(buttons: list[dict]):
    """Tombol dari backend -> markup Telegram. kontak:bagikan wajib berupa ReplyKeyboard."""
    if not buttons:
        return None
    if ada_kontak(buttons):
        label = next(b["label"] for b in buttons if b["payload"] == "kontak:bagikan")
        return ReplyKeyboardMarkup([[KeyboardButton(label, request_contact=True)]],
                                   resize_keyboard=True, one_time_keyboard=True)
    tombol = [InlineKeyboardButton(b["label"], url=b["payload"][4:]) if b["payload"].startswith("url:")
              else InlineKeyboardButton(b["label"], callback_data=b["payload"]) for b in buttons]
    return InlineKeyboardMarkup([tombol[i:i + TOMBOL_PER_BARIS] for i in range(0, len(tombol), TOMBOL_PER_BARIS)])


async def panggil(path: str, data: dict | None = None, metode: str = "POST", params: dict | None = None,
                  timeout: float = 40) -> dict | list | None:
    try:
        async with httpx.AsyncClient(timeout=timeout) as c:
            if metode == "GET":
                r = await c.get(f"{AI_URL}{path}", params=data)
            else:
                r = await c.post(f"{AI_URL}{path}", json=data, params=params)
            return r.json()
    except Exception as e:
        log.error("Layanan AI tidak bisa dihubungi (%s): %s", path, e)
        return None


def berhasil(h) -> bool:
    return isinstance(h, dict) and "error" not in h


def jenis_pesan(m: Message) -> str:
    if m.text:
        return "teks"
    if m.photo:
        return "foto"
    if m.document:
        return "file"
    if m.voice or m.audio:
        return "suara"
    if m.video or m.video_note or m.animation:
        return "video"
    if m.sticker:
        return "stiker"
    return "lainnya"


async def kirim(context: ContextTypes.DEFAULT_TYPE, chat_id: int, teks: str, buttons=None,
                hapus_keyboard: bool = False) -> Message | None:
    """Kirim teks (HTML) dengan tombol. hapus_keyboard: sekalian hapus keyboard bawah yang tersisa."""
    if not teks:
        return None
    rm = markup(buttons)
    if hapus_keyboard and not ada_kontak(buttons):
        m = await context.bot.send_message(chat_id, ke_html(teks), parse_mode=ParseMode.HTML,
                                           reply_markup=ReplyKeyboardRemove())
        if rm is not None:  # tombol inline ditambahkan setelah keyboard bawah dihapus
            try:
                await m.edit_reply_markup(rm)
            except Exception:
                await m.delete()
                m = await context.bot.send_message(chat_id, ke_html(teks), parse_mode=ParseMode.HTML, reply_markup=rm)
        return m
    return await context.bot.send_message(chat_id, ke_html(teks), parse_mode=ParseMode.HTML, reply_markup=rm)


async def kirim_ke_admin(context: ContextTypes.DEFAULT_TYPE, notif: dict | None, salin: Message | None = None):
    """Kirim notifikasi K1/K2/K4 ke admin (dan salinan foto/file bila ada), lalu catat id pesannya
    supaya reply admin bisa dikembalikan ke member."""
    if not notif or not ADMIN_CHAT_ID:
        return
    ids = []
    try:
        m = await kirim(context, ADMIN_CHAT_ID, notif["text"], notif.get("buttons"))
        ids.append(m.message_id)
        if salin is not None and salin.text is None:
            c = await context.bot.copy_message(ADMIN_CHAT_ID, salin.chat_id, salin.message_id,
                                               reply_to_message_id=m.message_id)
            ids.append(c.message_id)
    except Exception as e:
        log.warning("Notifikasi admin gagal: %s", e)
    if notif.get("tiket_id"):
        for i in ids:
            await panggil("/handoff/notif", {"tiket_id": notif["tiket_id"], "admin_msg_id": i})


async def tampilkan(update: Update, context: ContextTypes.DEFAULT_TYPE, h, teks_asli: str = "",
                    salin: Message | None = None, hapus_keyboard: bool = False):
    """Tampilkan respons backend ke member, lalu teruskan notifikasi admin bila ada."""
    chat_id = update.effective_chat.id
    if not berhasil(h):
        await kirim(context, chat_id, GANGGUAN)
        return
    m = await kirim(context, chat_id, h.get("reply"), h.get("buttons"), hapus_keyboard)
    if m is not None and h.get("action") == "clarify":
        # Pesan asli disimpan supaya bisa dikirim ulang saat tombol klarifikasi ditekan
        context.chat_data.setdefault("ragu", {})[m.message_id] = teks_asli
    await kirim_ke_admin(context, h.get("admin_notif"), salin)


# ---------- perintah ----------

async def menu_pilihan(update: Update, context: ContextTypes.DEFAULT_TYPE, pilihan: str):
    h = await panggil("/menu", {"user_id": uid(update.effective_chat.id), "pilihan": pilihan, **profil(update)})
    await tampilkan(update, context, h, hapus_keyboard=pilihan in ("start", "menu"))


async def cmd_start(update: Update, context: ContextTypes.DEFAULT_TYPE):
    await menu_pilihan(update, context, "start")


async def cmd_menu(update: Update, context: ContextTypes.DEFAULT_TYPE):
    await menu_pilihan(update, context, "menu")


async def cmd_admin(update: Update, context: ContextTypes.DEFAULT_TYPE):
    await menu_pilihan(update, context, "chat_admin")


async def cmd_id(update: Update, context: ContextTypes.DEFAULT_TYPE):
    await update.message.reply_text(f"Chat ID kamu: {update.effective_chat.id}\n"
                                    "Isi ke ADMIN_CHAT_ID di .env untuk menerima notifikasi admin.")


# ---------- pesan member ----------

async def terima_kontak(update: Update, context: ContextTypes.DEFAULT_TYPE):
    kontak = update.message.contact
    h = await panggil("/link-account", {
        "user_id": uid(update.effective_chat.id), "no_hp": kontak.phone_number,
        "milik_sendiri": kontak.user_id == update.effective_user.id, **profil(update)})
    # Keyboard "Bagikan nomor HP" dihapus setelah nomor diterima (kecuali diminta ulang, E9)
    await tampilkan(update, context, h, hapus_keyboard=True)


async def terima_pesan(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Teks, foto, file, suara, stiker. Backend memutuskan: chatbot, I3, atau teruskan ke admin."""
    m = update.message
    jenis = jenis_pesan(m)
    data = {"user_id": uid(update.effective_chat.id), "text": m.text or m.caption or "", "jenis": jenis,
            **profil(update)}
    if m.reply_to_message and m.reply_to_message.from_user and m.reply_to_message.from_user.id == context.bot.id:
        data["balas_pesan_id"] = m.reply_to_message.message_id
    if jenis == "teks":
        await context.bot.send_chat_action(update.effective_chat.id, ChatAction.TYPING)
    h = await panggil("/chat", data)
    await tampilkan(update, context, h, teks_asli=m.text or "", salin=m)


# ---------- pesan admin ----------

async def balasan_admin(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Admin me-reply K1/K2/K4: kirim ke member sebagai F3, lalu beri reaksi di pesan admin.
    Reply ke pesan lain diproses seperti pesan member biasa (akun admin juga dipakai untuk uji)."""
    m = update.message
    isi = m.text or m.caption or ""
    h = await panggil("/handoff/reply", {"admin_msg_id": m.reply_to_message.message_id,
                                         "text": isi or f"[{jenis_pesan(m)}]"})
    if not isinstance(h, dict) or "user_id" not in h:
        await terima_pesan(update, context)
        return
    member = chat_id_dari(h["user_id"])
    try:
        if m.text:
            await kirim(context, member, h["reply"])
        else:
            judul = h["reply"].split("\n", 1)[0]  # baris "Admin Prime Fitness Studio:"
            keterangan = h["reply"] if isi else judul
            if any(getattr(m, a) for a in BISA_CAPTION):
                await context.bot.copy_message(member, m.chat_id, m.message_id, caption=ke_html(keterangan),
                                               parse_mode=ParseMode.HTML)
            else:
                await kirim(context, member, judul)
                await context.bot.copy_message(member, m.chat_id, m.message_id)
    except Exception as e:
        log.warning("Balasan admin ke %s gagal: %s", member, e)
        await m.reply_text("Balasan tercatat, tapi gagal terkirim ke member (mungkin bot diblokir).")
        return
    try:
        await context.bot.set_message_reaction(m.chat_id, m.message_id, REAKSI_TERKIRIM)
    except Exception as e:
        log.warning("Reaksi gagal: %s", e)


# ---------- tombol ----------

async def klik_tombol(update: Update, context: ContextTypes.DEFAULT_TYPE):
    q = update.callback_query
    data = q.data or ""
    chat_id = update.effective_chat.id

    if data.startswith("menu:"):
        await q.answer()
        await menu_pilihan(update, context, data.split(":", 1)[1])

    elif data.startswith("intent:"):
        teks = context.chat_data.get("ragu", {}).pop(q.message.message_id, None)
        if teks is None:  # bot sempat dijalankan ulang, pesan aslinya tidak tersimpan
            await q.answer("Boleh diketik ulang pertanyaannya, Kak?", show_alert=True)
            return
        await q.answer()
        await q.edit_message_reply_markup(None)
        await context.bot.send_chat_action(chat_id, ChatAction.TYPING)
        h = await panggil("/chat", {"user_id": uid(chat_id), "text": teks,
                                    "intent_paksa": data.split(":", 1)[1], **profil(update)})
        await tampilkan(update, context, h, teks_asli=teks)

    elif data == "admin:kembali":
        await q.answer()
        await q.edit_message_reply_markup(None)
        h = await panggil("/handoff/end", {"oleh": "member", "user_id": uid(chat_id), **profil(update)})
        await tampilkan(update, context, h)

    elif data.startswith("admin:selesai:") and chat_id == ADMIN_CHAT_ID:
        h = await panggil("/handoff/end", {"oleh": "admin", "tiket_id": int(data.rsplit(":", 1)[1])})
        if not berhasil(h):
            await q.answer("Gagal menandai selesai.", show_alert=True)
            return
        await q.answer("Ditandai selesai.")
        await q.edit_message_reply_markup(None)
        if not h.get("sudah_selesai"):
            try:
                await kirim(context, chat_id_dari(h["user_id"]), h["reply"])
            except Exception as e:
                log.warning("F5 ke member gagal: %s", e)

    else:  # tombol dari versi bot lama
        await q.answer()


# ---------- pengingat ----------

async def kirim_pengingat(context: ContextTypes.DEFAULT_TYPE, tanggal: str | None = None) -> int:
    """Ambil pengingat jatuh tempo, kirim, lalu tandai terkirim beserta message_id-nya."""
    daftar = await panggil("/reminders/due", {"tanggal": tanggal} if tanggal else None, metode="GET")
    if not isinstance(daftar, list):
        return -1
    terkirim = 0
    for p in daftar:
        try:
            m = await kirim(context, chat_id_dari(p["user_id"]), p["text"], p.get("buttons"))
        except Exception as e:
            log.warning("Pengingat ke %s gagal: %s", p["user_id"], e)
            continue
        await panggil("/reminders/sent", {**{k: p[k] for k in ("user_id", "jenis", "berakhir")},
                                          "message_id": m.message_id})
        terkirim += 1
    log.info("Pengingat terkirim: %d", terkirim)
    return terkirim


async def kirim_pengingat_wa(tanggal: str | None = None) -> dict | None:
    """Minta layanan AI mengirim pengingat lewat WhatsApp (Fonnte). Hanya ke nomor di WA_NOMOR_UJI."""
    h = await panggil("/reminders/kirim-wa", params={"tanggal": tanggal} if tanggal else None,
                      timeout=WA_TIMEOUT_DETIK)
    if berhasil(h):
        log.info("Pengingat WA: %s terkirim, %s gagal, %s dilewati", h["terkirim"], h["gagal"], h["dilewati"])
    return h


def ringkasan_wa(h) -> str:
    """Ringkasan pengiriman WA untuk admin. Yang dilewati (bukan nomor uji) hanya dihitung."""
    if h is None:
        return "WhatsApp: layanan AI tidak bisa dihubungi."
    if not berhasil(h):
        return f"WhatsApp: {h['error'].get('message', 'gagal')}" if isinstance(h, dict) else "WhatsApp: gagal."
    if not h.get("aktif"):
        return f"WhatsApp nonaktif (FONNTE_TOKEN kosong). {h['dilewati']} pengingat jatuh tempo tidak dikirim."
    baris = [f"WhatsApp: {h['terkirim']} terkirim, {h['gagal']} gagal, "
             f"{h['dilewati']} dilewati (bukan nomor di WA_NOMOR_UJI)."]
    for d in h.get("detail", []):
        if d["status"] == "terkirim":
            baris.append(f"- {d['jenis']} ke {d['nama']} ({d['no_hp']}): terkirim")
        elif d["status"] == "gagal":
            baris.append(f"- {d['jenis']} ke {d['nama']} ({d['no_hp']}): gagal, {d['alasan']}")
    return "\n".join(baris)


async def job_pengingat(context: ContextTypes.DEFAULT_TYPE):
    await kirim_pengingat(context)
    await kirim_pengingat_wa()


async def cmd_cek_pengingat(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Untuk simulasi: /cek_pengingat atau /cek_pengingat 2026-12-09. Khusus ADMIN_CHAT_ID.
    Mengirim pengingat Telegram, lalu WhatsApp (hanya ke nomor di WA_NOMOR_UJI)."""
    if update.effective_chat.id != ADMIN_CHAT_ID:
        return
    tanggal = context.args[0] if context.args else None
    n = await kirim_pengingat(context, tanggal)
    await update.message.reply_text("Layanan AI tidak bisa dihubungi." if n < 0 else
                                    f"Selesai. {n} pengingat terkirim" + (f" (tanggal uji {tanggal})." if tanggal else "."))
    await update.message.reply_text(ringkasan_wa(await kirim_pengingat_wa(tanggal)))


# ---------- mulai ----------

async def atur_profil_bot(app: Application):
    """Daftar perintah, deskripsi, dan bio singkat bot (teks dari layanan AI)."""
    p = await panggil("/profil-bot", metode="GET")
    if not berhasil(p):
        log.warning("Profil bot tidak diatur: layanan AI belum berjalan.")
        return
    try:
        await app.bot.set_my_commands([BotCommand(c["command"], c["description"]) for c in p["commands"]])
        await app.bot.set_my_description(p["description"])
        await app.bot.set_my_short_description(p["short_description"])
    except Exception as e:
        log.warning("Gagal mengatur profil bot: %s", e)


def buat_app() -> Application:
    app = Application.builder().token(TOKEN).post_init(atur_profil_bot).build()
    pribadi = filters.ChatType.PRIVATE
    app.add_handler(CommandHandler("start", cmd_start, filters=pribadi))
    app.add_handler(CommandHandler("menu", cmd_menu, filters=pribadi))
    app.add_handler(CommandHandler("admin", cmd_admin, filters=pribadi))
    app.add_handler(CommandHandler("id", cmd_id, filters=pribadi))
    app.add_handler(CommandHandler("cek_pengingat", cmd_cek_pengingat, filters=pribadi))
    app.add_handler(MessageHandler(pribadi & filters.CONTACT, terima_kontak))
    if ADMIN_CHAT_ID:  # reply admin ke K1/K2 (didaftarkan sebelum handler pesan umum)
        app.add_handler(MessageHandler(filters.Chat(ADMIN_CHAT_ID) & filters.REPLY & ~filters.COMMAND
                                       & ~filters.CONTACT, balasan_admin))
    non_teks = (filters.PHOTO | filters.Document.ALL | filters.VOICE | filters.AUDIO | filters.VIDEO
                | filters.VIDEO_NOTE | filters.ANIMATION | filters.Sticker.ALL | filters.LOCATION)
    app.add_handler(MessageHandler(pribadi & ((filters.TEXT & ~filters.COMMAND) | non_teks), terima_pesan))
    app.add_handler(CallbackQueryHandler(klik_tombol))
    # Pengingat otomatis setiap hari pukul 09.00 WIB (selama bot berjalan): Telegram, lalu WhatsApp
    app.job_queue.run_daily(job_pengingat, time=jam(9, 0, tzinfo=ZoneInfo("Asia/Jakarta")))
    return app


if __name__ == "__main__":
    if not TOKEN or TOKEN.startswith("isi_"):
        raise SystemExit("TELEGRAM_BOT_TOKEN belum diisi di .env")
    if not ADMIN_CHAT_ID:
        log.warning("ADMIN_CHAT_ID kosong: notifikasi admin dan /cek_pengingat tidak aktif.")
    log.info("Bot berjalan. Layanan AI: %s. Tekan Ctrl+C untuk berhenti.", AI_URL)
    buat_app().run_polling(allowed_updates=Update.ALL_TYPES)
