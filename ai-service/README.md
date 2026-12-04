# ai-service: Layanan AI Prime Fitness (FastAPI)

Endpoint:
- `GET /health`: cek layanan hidup dan model termuat
- `POST /predict-intent`: tebak intent satu pesan
- `POST /chat`: intent → template / Gemini / data member → balasan + `action`, dicatat ke SQLite
- `GET /logs`: 20 log terakhir (demo)
- `GET /docs`: Swagger, untuk mencoba semua endpoint di browser

## Menjalankan di laptop (Windows, terminal VS Code)

```powershell
cd ai-service
python -m venv venv
venv\Scripts\activate
pip install -r requirements.txt
copy .env.example .env        # lalu isi GEMINI_API_KEY di .env
python scripts\cek_gemini.py  # langkah 0: cek key, model, waktu respons
uvicorn app.main:app --reload # server di http://127.0.0.1:8000/docs
```

Terminal kedua (server tetap jalan): `python scripts\coba_10_pesan.py`.
Uji otomatis (tanpa internet, Gemini dipalsukan): `python -m pytest -q`.

## Alur /chat

| Kondisi | Yang menjawab | `action` |
|---|---|---|
| confidence < `AMBANG_INTENT`, dua tebakan teratas sama-sama intent bisnis | tombol klarifikasi (`options`) | `clarify` |
| confidence < ambang, lainnya | Gemini (mode "tidak yakin") | `answered` |
| `keluhan`, `hubungi_admin` | template | `handoff_admin` |
| `luar_konteks` | template + menu | `rejected` |
| `basa_basi` | template + menu | `answered` |
| `status_membership` | data member (sementara `data/member_tiruan.json`) | `answered` / `need_phone` |
| `info_gym`, `info_kebugaran`, `pendaftaran`, `perpanjangan` | Gemini + `data/info_gym.md`; gagal → template cadangan | `answered` |

Kolom `sumber` di response/log: `template`, `gemini`, `cadangan` (Gemini gagal), `sistem` (data member).

## Catatan
- `models/` saat ini berisi **model uji** (dilatih ulang dari data v5 dengan setelan notebook, macro F1 0,978). Ganti dengan file dari Kaggle: `model_a_tfidf_lr.joblib` dan `intent_meta.json`.
- `app/preprocess.py` wajib identik dengan notebook. Ubah notebook → salin ulang → `pytest`.
- `.env` dan `*.db` tidak boleh di-commit (sudah di `.gitignore`).
- Member tiruan: chat ID `111` = Budi (aktif). Diganti endpoint Laravel setelah tim Full-Stack siap.

## Bot Telegram (langkah 2)

1. Buat bot lewat @BotFather (`/newbot`), lalu isi `TELEGRAM_BOT_TOKEN` di `.env`.
2. Terminal 1: `uvicorn app.main:app` · Terminal 2: `python bot\telegram_bot.py`
3. Di Telegram, buka bot-mu dan ketik `/start`.

Fitur: menu tombol (klik tombol = intent pasti, tercatat `sumber ...+tombol` di log), tombol "Bagikan nomor HP"
(`POST /link-account`, dicocokkan dengan `data/member_tiruan.json`), tombol klarifikasi saat model ragu,
notifikasi keluhan/hubungi admin ke `ADMIN_CHAT_ID` (ketik `/id` ke bot untuk melihat chat ID-mu).
Untuk demo: ganti salah satu `no_hp` di `data/member_tiruan.json` dengan nomor HP-mu sendiri.

## Pengingat

Pengingat membership otomatis (`app/reminders.py`) untuk member yang akun chat-nya sudah terhubung lewat tombol "Bagikan nomor HP":

| Jenis | Kapan dikirim (relatif terhadap tanggal berakhir) |
|---|---|
| `H-3` | 3 sampai 1 hari sebelum berakhir |
| `+5` | 5 sampai 19 hari setelah berakhir |
| `+20` | 20 sampai 30 hari setelah berakhir (pengingat terakhir) |

- Rentang hari dipakai, bukan tanggal tepat, supaya pengingat tetap terkirim walau bot sempat mati sehari.
- Setiap jenis dikirim sekali per masa aktif (dicatat di tabel `pengingat_terkirim`).
- Endpoint: `GET /reminders/due?tanggal=YYYY-MM-DD` (daftar yang perlu dikirim; `tanggal` opsional untuk demo) dan `POST /reminders/sent` (tandai terkirim, ikut dicatat di log dengan `action` `reminder`).
- Bot mengirim otomatis setiap hari pukul 09.00 WIB selama bot berjalan.
- Demo: `/cek_pengingat` atau `/cek_pengingat 2026-12-07` (pura-pura hari ini tanggal itu). Kalau `ADMIN_CHAT_ID` diisi, perintah ini khusus admin.

## Dashboard

Dashboard laporan admin (`dashboard/app.py`, Streamlit) yang membaca log percakapan SQLite:

```powershell
python scripts\isi_log_demo.py   # opsional: isi log simulasi 15 hari (user_id demo:..., Gemini tidak dipanggil)
streamlit run dashboard/app.py   # buka http://localhost:8501
```

Isi: total pesan, pengguna unik, keluhan dan permintaan admin, persentase dijawab Gemini, pengingat terkirim, grafik pesan per intent, topik pertanyaan info gym (dari kata kunci), pesan per hari, tabel tindak lanjut admin, pesan yang membuat model kurang yakin (confidence < 0,6), dan waktu respons per sumber. Data demo bisa disembunyikan dengan toggle, atau dihapus dengan `python scripts\isi_log_demo.py --hapus`.
