"""Bot Telegram Prime Fitness. Meneruskan pesan ke layanan AI (FastAPI /chat).

Jalankan (server FastAPI harus sudah jalan di terminal lain):
    python bot/telegram_bot.py
"""
import logging
import os
from datetime import time as jam
from zoneinfo import ZoneInfo
from pathlib import Path

import httpx
from dotenv import load_dotenv
from telegram import (InlineKeyboardButton, InlineKeyboardMarkup, KeyboardButton,
                      ReplyKeyboardMarkup, Update)
from telegram.constants import ChatAction
from telegram.ext import (Application, CallbackQueryHandler, CommandHandler, ContextTypes,
                          MessageHandler, filters)

load_dotenv(Path(__file__).resolve().parent.parent / ".env")
TOKEN = os.getenv("TELEGRAM_BOT_TOKEN", "").strip()
AI_URL = os.getenv("AI_SERVICE_URL", "http://127.0.0.1:8000").rstrip("/")
ADMIN_CHAT_ID = os.getenv("ADMIN_CHAT_ID", "").strip()

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(name)s: %(message)s")
logging.getLogger("httpx").setLevel(logging.WARNING)
log = logging.getLogger("bot")

# Tombol menu -> intent (klik tombol = intent pasti, sekaligus data berlabel di log)
MENU_INTENT = {
    "ℹ️ Info gym & harga": "info_gym",
    "📝 Daftar member": "pendaftaran",
    "🔄 Perpanjang membership": "perpanjangan",
    "📅 Cek status membership": "status_membership",
    "🙋 Hubungi admin": "hubungi_admin",
}
# Label tombol dari /chat (options) -> intent
OPSI_INTENT = {
    "Info gym & harga": "info_gym", "Daftar member": "pendaftaran",
    "Perpanjang membership": "perpanjangan", "Cek status membership": "status_membership",
    "Sampaikan keluhan": "keluhan", "Hubungi admin": "hubungi_admin",
    "Tanya latihan / nutrisi": "info_kebugaran",
}
TOMBOL_HP = "📱 Bagikan nomor HP"
GANGGUAN = "Maaf kak, layanan sedang gangguan. Coba lagi beberapa saat lagi ya 🙏"


def keyboard_menu():
    baris = [list(MENU_INTENT)[i:i + 2] for i in range(0, len(MENU_INTENT), 2)]
    baris.append([KeyboardButton(TOMBOL_HP, request_contact=True)])
    return ReplyKeyboardMarkup(baris, resize_keyboard=True)


def keyboard_hp():
    return ReplyKeyboardMarkup([[KeyboardButton(TOMBOL_HP, request_contact=True)]],
                               resize_keyboard=True, one_time_keyboard=True)


async def panggil(path: str, data: dict) -> dict | None:
    try:
        async with httpx.AsyncClient(timeout=30) as c:
            r = await c.post(f"{AI_URL}{path}", json=data)
            return r.json()
    except Exception as e:
        log.error("Layanan AI tidak bisa dihubungi: %s", e)
        return None


async def start(update: Update, context: ContextTypes.DEFAULT_TYPE):
    nama = update.effective_user.first_name or "kak"
    await update.message.reply_text(
        f"Halo {nama}! 👋 Aku asisten Prime Fitness Studio.\n\n"
        "Kamu bisa pilih menu di bawah atau langsung ketik pertanyaan.\n"
        f"Kalau sudah jadi member, tekan \"{TOMBOL_HP}\" supaya aku bisa cek status membership-mu.",
        reply_markup=keyboard_menu())


async def cmd_id(update: Update, context: ContextTypes.DEFAULT_TYPE):
    await update.message.reply_text(f"Chat ID kamu: {update.effective_chat.id}\n"
                                    "Isi ke ADMIN_CHAT_ID di .env kalau ingin menerima notifikasi admin.")


async def terima_kontak(update: Update, context: ContextTypes.DEFAULT_TYPE):
    kontak = update.message.contact
    if kontak.user_id != update.effective_user.id:
        await update.message.reply_text("Mohon bagikan nomor HP milikmu sendiri lewat tombol ya kak.")
        return
    h = await panggil("/link-account", {"user_id": f"telegram:{update.effective_chat.id}",
                                        "no_hp": kontak.phone_number})
    await update.message.reply_text(h["reply"] if h else GANGGUAN, reply_markup=keyboard_menu())


async def kirim_ke_ai(update: Update, context: ContextTypes.DEFAULT_TYPE, teks: str,
                      intent_paksa: str | None = None):
    chat = update.effective_chat
    await context.bot.send_chat_action(chat.id, ChatAction.TYPING)
    h = await panggil("/chat", {"user_id": f"telegram:{chat.id}", "text": teks,
                                "intent_paksa": intent_paksa})
    if not h or "reply" not in h:
        await context.bot.send_message(chat.id, (h or {}).get("error", {}).get("message", GANGGUAN))
        return

    markup = None
    if h["action"] == "clarify" and h.get("options"):
        context.user_data["pesan_ragu"] = teks
        markup = InlineKeyboardMarkup([[InlineKeyboardButton(o, callback_data=OPSI_INTENT[o])]
                                       for o in h["options"] if o in OPSI_INTENT])
    elif h["action"] == "need_phone":
        markup = keyboard_hp()
    await context.bot.send_message(chat.id, h["reply"], reply_markup=markup)

    if h["action"] == "handoff_admin" and ADMIN_CHAT_ID:
        await kirim_notif_admin(update, context, h, teks)


async def kirim_notif_admin(update: Update, context: ContextTypes.DEFAULT_TYPE, h: dict, teks: str):
    """Notifikasi 🔔 ke admin. Admin cukup REPLY pesan ini, bot meneruskan balasannya ke member."""
    u, chat = update.effective_user, update.effective_chat
    tombol = []
    if u.username:  # tanpa username, Telegram tidak menyediakan tautan chat ke akun itu
        tombol.append(InlineKeyboardButton("💬 Buka chat", url=f"https://t.me/{u.username}"))
    tombol.append(InlineKeyboardButton("✅ Tandai selesai", callback_data="selesai"))
    m = await context.bot.send_message(
        ADMIN_CHAT_ID,
        f"🔔 [{h['intent']}] dari {u.full_name} (@{u.username or '-'}, chat {chat.id}):\n{teks}\n\n"
        "↩️ Reply pesan ini untuk membalas lewat bot.",
        reply_markup=InlineKeyboardMarkup([tombol]))
    if h.get("handoff_id"):
        await panggil("/handoff/notif", {"handoff_id": h["handoff_id"], "admin_msg_id": m.message_id})


async def balasan_admin(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Admin me-reply notifikasi 🔔: teruskan ke member atas nama gym, status jadi Selesai."""
    asal = update.message.reply_to_message
    h = await panggil("/handoff/reply", {"admin_msg_id": asal.message_id, "text": update.message.text})
    if not h or "user_id" not in h:
        await update.message.reply_text((h or {}).get("error", {}).get("message", GANGGUAN)
                                        + "\nUntuk membalas member, reply pesan notifikasi 🔔.")
        return
    chat_member = h["user_id"].split(":", 1)[1]
    try:
        await context.bot.send_message(chat_member, f"💬 Balasan dari admin Prime Fitness Studio:\n{update.message.text}")
    except Exception as e:
        log.warning("Balasan admin ke %s gagal: %s", chat_member, e)
        await update.message.reply_text("Balasan tercatat, tapi gagal terkirim ke member (mungkin bot diblokir).")
        return
    await update.message.reply_text("✅ Terkirim ke member. Status: Selesai.")


async def klik_selesai(update: Update, context: ContextTypes.DEFAULT_TYPE):
    q = update.callback_query
    h = await panggil("/handoff/reply", {"admin_msg_id": q.message.message_id})
    await q.answer("Ditandai selesai ✅" if h and "user_id" in h else "Gagal menandai.")
    if h and "user_id" in h:
        await q.edit_message_text(q.message.text + "\n\n✅ Selesai", reply_markup=None)


async def terima_teks(update: Update, context: ContextTypes.DEFAULT_TYPE):
    teks = update.message.text
    await kirim_ke_ai(update, context, teks, MENU_INTENT.get(teks))


async def klik_klarifikasi(update: Update, context: ContextTypes.DEFAULT_TYPE):
    q = update.callback_query
    await q.answer()
    await q.edit_message_reply_markup(None)
    teks = context.user_data.pop("pesan_ragu", q.data)
    await kirim_ke_ai(update, context, teks, q.data)


async def kirim_pengingat(context: ContextTypes.DEFAULT_TYPE, tanggal: str | None = None) -> int:
    """Ambil pengingat yang jatuh tempo dari layanan AI, kirim, lalu tandai terkirim."""
    try:
        async with httpx.AsyncClient(timeout=30) as c:
            r = await c.get(f"{AI_URL}/reminders/due", params={"tanggal": tanggal} if tanggal else None)
            daftar = r.json()
            terkirim = 0
            for p in daftar:
                chat_id = p["user_id"].split(":", 1)[1]
                try:
                    await context.bot.send_message(chat_id, p["text"])
                except Exception as e:
                    log.warning("Pengingat ke %s gagal: %s", chat_id, e)
                    continue
                await c.post(f"{AI_URL}/reminders/sent",
                             json={k: p[k] for k in ("user_id", "jenis", "berakhir")})
                terkirim += 1
    except Exception as e:
        log.error("Gagal memproses pengingat: %s", e)
        return -1
    log.info("Pengingat terkirim: %d", terkirim)
    return terkirim


async def job_pengingat(context: ContextTypes.DEFAULT_TYPE):
    await kirim_pengingat(context)


async def cmd_cek_pengingat(update: Update, context: ContextTypes.DEFAULT_TYPE):
    """Untuk demo: /cek_pengingat atau /cek_pengingat 2026-12-07 (pura-pura hari ini tanggal itu)."""
    if ADMIN_CHAT_ID and str(update.effective_chat.id) != ADMIN_CHAT_ID:
        await update.message.reply_text("Perintah ini khusus admin.")
        return
    tanggal = context.args[0] if context.args else None
    n = await kirim_pengingat(context, tanggal)
    await update.message.reply_text(GANGGUAN if n < 0 else
                                    f"Selesai. {n} pengingat terkirim" + (f" (tanggal uji {tanggal})." if tanggal else "."))


def buat_app() -> Application:
    app = Application.builder().token(TOKEN).build()
    app.add_handler(CommandHandler("start", start))
    app.add_handler(CommandHandler("menu", start))
    app.add_handler(CommandHandler("id", cmd_id))
    app.add_handler(MessageHandler(filters.CONTACT, terima_kontak))
    if ADMIN_CHAT_ID:  # reply admin ke notifikasi 🔔 (didaftarkan sebelum handler teks umum)
        app.add_handler(MessageHandler(filters.Chat(int(ADMIN_CHAT_ID)) & filters.REPLY & filters.TEXT
                                       & ~filters.COMMAND, balasan_admin))
    app.add_handler(MessageHandler(filters.TEXT & ~filters.COMMAND, terima_teks))
    app.add_handler(CommandHandler("cek_pengingat", cmd_cek_pengingat))
    app.add_handler(CallbackQueryHandler(klik_selesai, pattern="^selesai$"))
    app.add_handler(CallbackQueryHandler(klik_klarifikasi))
    # Pengingat otomatis setiap hari pukul 09.00 WIB (selama bot berjalan)
    app.job_queue.run_daily(job_pengingat, time=jam(9, 0, tzinfo=ZoneInfo("Asia/Jakarta")))
    return app


if __name__ == "__main__":
    if not TOKEN or TOKEN.startswith("isi_"):
        raise SystemExit("TELEGRAM_BOT_TOKEN belum diisi di .env")
    log.info("Bot berjalan. Layanan AI: %s. Tekan Ctrl+C untuk berhenti.", AI_URL)
    buat_app().run_polling(allowed_updates=Update.ALL_TYPES)
