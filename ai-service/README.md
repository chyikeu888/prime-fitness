# ai-service: Layanan AI Prime Fitness Studio (FastAPI)

Chatbot **Prima** untuk web member, dan API untuk menu **Chat** di web admin. Chatbot hanya ada di web
(keputusan tim 10 Des 2026). Pengingat membership lewat WhatsApp dikerjakan menu Pengingat web, bukan di sini.

Web (Laravel) memanggil layanan ini **dari server**, dengan `user_id` `web:<id user>` dan data member yang
sedang login di field `member` (nama, no member, no HP, tanggal berakhir; sumbernya Google Sheet gym yang
disinkron web). Pengunjung yang belum login (calon member, di landing, login, dan register) memakai
`user_id` `web:tamu-<acak>` dengan `member: null`. Kontrak lengkap: `docs/API_HALAMAN_CHAT.md`.

Endpoint utama:
- `GET /health`: cek layanan hidup, model termuat, dan ambang yang dipakai
- `POST /chat`: router intent → template / Gemini berpagar / data member / klarifikasi / admin, dicatat ke SQLite
- `POST /menu`: tombol menu utama (`start`, `menu`, `info_gym`, `tips_kebugaran`, `cek_membership`, `chat_admin`)
- `POST /handoff/start`, `POST /handoff/end`, `GET /handoff`, `GET /handoff/status`: mode admin dan tiket
- `GET /chat/riwayat`, `GET /chat/pesan-baru`: riwayat dan balasan admin untuk widget Prima
- `/admin/*`: menu Chat admin (Perlu dibalas, Peluang, Ringkasan + Ajari Prima, Riwayat chat)
- `POST /predict-intent`, `GET /logs`: untuk pengecekan · `GET /docs`: Swagger

Bila `ADMIN_API_KEY` diisi, semua endpoint kecuali `/health` dan dokumentasi wajib membawa header
`X-Admin-Key` (log berisi data member asli).

## Menjalankan di laptop (Windows, terminal VS Code)

```powershell
cd ai-service
python -m venv venv
venv\Scripts\activate
pip install -r requirements.txt
copy .env.example .env        # lalu isi GEMINI_API_KEY dan ADMIN_API_KEY
uvicorn app.main:app --reload # server di http://127.0.0.1:8000/docs
```

- Uji otomatis (tanpa internet, Gemini dipalsukan, data member fiktif): `python -m pytest -q`.
- Cek model sama dengan notebook: `python scripts\cek_model.py "<path>\notebook_intent\data\test.csv"`.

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
| Yakin `periksa_status_membership` | data member dari web, template E1–E8 | `langsung` | `answered` / `bukan_member` |
| Yakin `butuh_admin` | template F1, buat tiket, mode admin aktif | `langsung` | `handoff_admin` |
| Yakin `sapaan` | template D (kata kunci, versi acak) | `langsung` | `answered` |
| Yakin `luar_konteks` | template G1 + menu, atau G2 (kesehatan/cedera) | `langsung` | `rejected` |
| Ragu, teratas intent bisnis | tombol klarifikasi: 2 intent bisnis teratas + Bukan keduanya | `klarifikasi` | `clarify` |
| Ragu, teratas `sapaan` / `luar_konteks` | Gemini berpagar (arahan tidak yakin) | `gemini_ragu` | `answered` / `rejected` |
| Gemini menilai tidak relevan | template G1 + menu (G2 bila kesehatan) | tetap | `rejected` |
| Gemini gagal atau timeout | template I2 + Chat Admin | `cadangan` | `answered` |

Gemini memakai keluaran JSON (`relevan`, `jawaban`, `tawarkan_admin`). Kalimat tolak selalu dari template.

Respons `/chat`, `/menu`, dan `/handoff/*` berbentuk sama: `reply`, `buttons` (daftar
`{label, payload}`), `mode_admin`, `action`, `admin_notif` (pesan untuk admin, bila ada), serta field lama
(`intent`, `confidence`, `options`, `sumber`). Semua teks ada di `app/templates.py`; web cukup menampilkan.

Kolom log tambahan: `intent_model`, `rute`, `pilihan_tombol` (pilihan tombol klarifikasi), `gemini_relevan`.

## Catatan
- Data member tidak disimpan di repo. Web mengirimnya di setiap request; layanan ini menyimpan salinan
  terakhir di tabel `member_web` (SQLite) untuk cek membership dan halaman admin.
- `.env` dan `*.db` tidak boleh di-commit (sudah di `.gitignore`).
- Mode admin berakhir saat member menekan Kembali ke Prima, admin menekan Tandai selesai, atau
  diam-diam setelah `BATAS_DIAM_ADMIN_JAM` (bawaan 2 jam) tanpa pesan.
- Balasan admin tersimpan di log; widget Prima mengambilnya lewat `GET /chat/pesan-baru` (polling).
