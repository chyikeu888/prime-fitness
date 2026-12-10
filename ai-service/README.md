# ai-service: Layanan AI Prime Fitness Studio (FastAPI)

Endpoint utama:
- `GET /health`: cek layanan hidup, model termuat, dan ambang yang dipakai
- `POST /predict-intent`: tebak intent satu pesan (3 tebakan teratas)
- `POST /chat`: router intent → template / Gemini berpagar / data member / klarifikasi / admin, dicatat ke SQLite
- `POST /menu`: tombol menu utama dan perintah `/start`, `/menu`, `/admin`
- `POST /link-account`: hubungkan akun chat dengan member lewat nomor HP
- `POST /handoff/start`, `POST /handoff/end`, `POST /handoff/reply`, `POST /handoff/notif`, `GET /handoff`: tiket dan mode admin
- `GET /reminders/due`, `POST /reminders/sent`: pengingat P1–P4 (Telegram)
- `POST /reminders/kirim-wa`: pengingat P1–P4 lewat WhatsApp (Fonnte), hanya ke `WA_NOMOR_UJI`
- `GET /logs`: log terakhir (demo) · `GET /docs`: Swagger

## Menjalankan di laptop (Windows, terminal VS Code)

```powershell
cd ai-service
python -m venv venv
venv\Scripts\activate
pip install -r requirements.txt
copy .env.example .env        # lalu isi GEMINI_API_KEY dan MEMBER_PATH di .env
python scripts\cek_gemini.py  # langkah 0: cek key, model, waktu respons
uvicorn app.main:app --reload # server di http://127.0.0.1:8000/docs
```

- Uji otomatis (tanpa internet, Gemini dipalsukan, data member fiktif): `python -m pytest -q`.
- Cek model sama dengan notebook: `python scripts\cek_model.py "<path>\notebook_intent\data\test.csv"` (macro F1 0,8958; cakupan rute langsung 0,7107).
- Uji 10 pesan luar konteks end-to-end (server harus jalan): `python scripts\coba_10_pesan.py`.

## Model intent

Model 1 dari notebook Kaggle Versi 9: TF-IDF (char_wb 2–5) + Logistic Regression, scikit-learn 1.6.1, 6 intent:
`informasi_gym`, `informasi_kebugaran`, `periksa_status_membership`, `butuh_admin`, `sapaan`, `luar_konteks`.
File: `models/intent_tfidf_lr.joblib` dan `models/intent_meta.json`. Model lama ada di `models/arsip/`.

Teks dinormalisasi dengan `normalize_text` (`app/preprocess.py`, wajib identik dengan notebook): huruf kecil,
huruf berulang 3+ menjadi 2, spasi dirapikan. Ambang diambil dari `confidence_threshold` di meta (0,5431),
bisa ditimpa `AMBANG_INTENT` di `.env`.

## Alur /chat

| Kondisi | Yang menjawab | `rute` | `action` |
|---|---|---|---|
| Mode admin aktif | diteruskan ke admin, tanpa model dan Gemini | `admin` | `teruskan_admin` |
| Yakin `informasi_gym` / `informasi_kebugaran` | Gemini berpagar + `data/info_gym.md` | `langsung` | `answered` |
| Yakin `periksa_status_membership` | data member, template E1–E8 | `langsung` | `answered` / `need_phone` |
| Yakin `butuh_admin` | template F1, buat tiket, mode admin aktif | `langsung` | `handoff_admin` |
| Yakin `sapaan` | template D (kata kunci, versi acak) | `langsung` | `answered` |
| Yakin `luar_konteks` | template G1 + menu, atau G2 (kesehatan/cedera) | `langsung` | `rejected` |
| Ragu, teratas intent bisnis | tombol klarifikasi: 2 intent bisnis teratas + Bukan keduanya | `klarifikasi` | `clarify` |
| Ragu, teratas `sapaan` / `luar_konteks` | Gemini berpagar (arahan tidak yakin) | `gemini_ragu` | `answered` / `rejected` |
| Gemini menilai tidak relevan | template G1 + menu (G2 bila kesehatan) | tetap | `rejected` |
| Gemini gagal atau timeout | template I2 + Chat Admin | `cadangan` | `answered` |

Gemini memakai keluaran JSON (`relevan`, `jawaban`, `tawarkan_admin`). Kalimat tolak selalu dari template.

Respons `/chat`, `/menu`, `/link-account`, dan `/handoff/*` berbentuk sama: `reply`, `buttons` (daftar
`{label, payload}`), `mode_admin`, `action`, `admin_notif` (pesan untuk admin, bila ada), serta field lama
(`intent`, `confidence`, `options`, `sumber`). Semua teks ada di `app/templates.py`; kanal cukup menampilkan.

Kolom log tambahan: `intent_model`, `rute`, `pilihan_tombol` (pilihan tombol klarifikasi), `gemini_relevan`.

## Catatan
- Data member dibaca dari `MEMBER_PATH` (`.xlsx` simulasi di luar repo, atau `.json` format lama). File
  dibaca ulang otomatis saat berubah. **Jangan menyalin data member ke repo.**
- `.env` dan `*.db` tidak boleh di-commit (sudah di `.gitignore`).
- Mode admin berakhir saat member menekan Kembali ke Prima, admin menekan Tandai selesai, atau
  diam-diam setelah `BATAS_DIAM_ADMIN_JAM` (bawaan 2 jam) tanpa pesan.

## Bot Telegram

1. Buat bot lewat @BotFather (`/newbot`), lalu isi `TELEGRAM_BOT_TOKEN` dan `ADMIN_CHAT_ID` di `.env`
   (ketik `/id` ke bot untuk melihat chat ID akun admin).
2. Terminal 1: `uvicorn app.main:app` · Terminal 2: `python bot\telegram_bot.py`
3. Di Telegram, buka bot-mu dan ketik `/start`.

Bot hanya menampilkan respons layanan AI (`reply` + `buttons`), jadi kanal lain bisa memakai respons yang sama.

- Menu utama berupa tombol inline 2 x 2 (Info Gym, Tips Kebugaran, Cek Membership, Chat Admin). Satu-satunya
  keyboard bawah adalah tombol sementara "Bagikan nomor HP", yang dihapus setelah nomor diterima.
- Tombol klarifikasi mengirim ulang pesan asli dengan `intent_paksa`, lalu tombolnya dihapus.
- Mode admin: pesan member (teks, foto, file) diteruskan ke admin (K1/K2). Admin cukup me-reply K1/K2;
  balasan sampai ke member sebagai F3 dan pesan admin diberi reaksi 👍 (Telegram tidak menyediakan reaksi ✓).
  Tandai selesai mengirim F5; Kembali ke Prima mengirim F4 ke member dan K4 ke admin.
- Reply member atas pesan pengingat langsung diteruskan ke admin (message_id pengingat disimpan backend).
- Stiker, foto, suara, atau file di luar mode admin dijawab I3.
- Saat bot mulai, daftar perintah, deskripsi, dan bio singkat diatur dari `GET /profil-bot`.
- Simulasi pengingat (khusus `ADMIN_CHAT_ID`): `/cek_pengingat` atau `/cek_pengingat 2026-12-09`.

## Pengingat

Pengingat membership otomatis (`app/reminders.py`) untuk member yang akun chat-nya sudah terhubung lewat tombol "Bagikan nomor HP":

| Kode | Kapan dikirim (relatif terhadap tanggal berakhir) |
|---|---|
| `P1` | sisa 3 sampai 1 hari |
| `P2` | expired 5–19 hari |
| `P3` | expired 20–29 hari |
| `P4` | tepat expired 60 hari, sekali saja (ajakan kembali) |

- P1–P3 memakai rentang hari supaya tetap terkirim walau bot sempat mati. P4 hanya pada H+60, supaya
  member yang sudah lama expired tidak dikirimi pesan massal.
- Reply member atas pesan pengingat langsung diteruskan ke admin dan mode admin aktif.
- Setiap jenis dikirim sekali per tanggal berakhir (tabel `pengingat_terkirim`).
- Endpoint: `GET /reminders/due?tanggal=YYYY-MM-DD` (`tanggal` opsional untuk simulasi) dan `POST /reminders/sent` (dengan `message_id`). Setiap item berisi `text`, `buttons` (Chat Admin), dan `message_kind="pengingat"`.
- Bot mengirim otomatis setiap hari pukul 09.00 WIB selama bot berjalan.

### Pengingat lewat WhatsApp (Fonnte)

Chatbot tetap di Telegram, tetapi pengingat P1–P4 juga dikirim lewat WhatsApp memakai Fonnte
(gateway tidak resmi, `app/wa_fonnte.py`).

- Sumbernya semua member di data member yang punya nomor HP (tidak perlu akun Telegram terhubung).
  Catatan terkirim memakai `user_id` `wa:<no_hp>`, jadi terpisah dari Telegram dan tetap sekali per
  jenis per tanggal berakhir.
- Teks sama dengan Telegram dalam format WA (`*tebal*`). Tombol Chat Admin diganti satu baris link
  `https://wa.me/<WA_ADMIN>`.
- `.env`: `FONNTE_TOKEN` (kosong = WA nonaktif), `WA_ADMIN`, dan `WA_NOMOR_UJI`.
- **Pengaman demo:** WA hanya dikirim ke nomor di `WA_NOMOR_UJI` (dipisah koma). Kosong = tidak dikirim
  ke siapa pun, karena data member tiruan memakai nomor karangan.
- Endpoint: `POST /reminders/kirim-wa?tanggal=YYYY-MM-DD` (`tanggal` opsional). Jeda 3 detik antarpesan,
  hanya yang berhasil yang ditandai terkirim dan dicatat di log. Respons berisi jumlah `terkirim`,
  `gagal`, dan `dilewati` beserta `detail`.
- Job harian 09.00 WIB dan `/cek_pengingat` di bot ikut memanggil endpoint ini; `/cek_pengingat`
  menampilkan ringkasan WA ke admin.
- Balasan member atas pengingat WA masuk ke WhatsApp nomor pengirim dan dibaca manual (webhook Fonnte
  belum dipakai).

## Dashboard

Dashboard laporan admin (`dashboard/app.py`, Streamlit) yang membaca log percakapan SQLite:

```powershell
python scripts\isi_log_demo.py   # opsional: isi log simulasi 15 hari (user_id demo:..., Gemini tidak dipanggil)
streamlit run dashboard/app.py   # buka http://localhost:8501
```

Isi: total pesan, pengguna unik, keluhan dan permintaan admin, persentase dijawab Gemini, pengingat terkirim, grafik pesan per intent, topik pertanyaan info gym (dari kata kunci), pesan per hari, tabel tindak lanjut admin, pesan yang membuat model kurang yakin (confidence < 0,6), dan waktu respons per sumber. Data demo bisa disembunyikan dengan toggle, atau dihapus dengan `python scripts\isi_log_demo.py --hapus`.
