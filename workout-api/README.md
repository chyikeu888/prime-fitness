# workout-api: Layanan Rekomendasi Latihan Prime Fitness (FastAPI)

Layanan API berbasis **Content-Based Filtering (TF-IDF + Cosine Similarity)** menggunakan dataset `megaGymDataset.csv` untuk merekomendasikan latihan berdasarkan target bagian tubuh, tingkat kesulitan, ketersediaan alat, dan jenis latihan.

## Struktur File

- `main.py` — Aplikasi FastAPI (preprocessing dataset, pembangunan model TF-IDF, fungsi rekomendasi, dan endpoint API)
- `megaGymDataset.csv` — Dataset latihan gym (`Title`, `Desc`, `Type`, `BodyPart`, `Equipment`, `Level`, `Rating`, `RatingDesc`)
- `requirements.txt` — Daftar dependensi Python

## Menjalankan Layanan (Windows PowerShell)

```powershell
cd workout-api
python -m venv .venv
.venv\Scripts\activate
pip install -r requirements.txt
uvicorn main:app --reload --port 8001
```

- Dokumentasi interaktif (Swagger UI): `http://127.0.0.1:8001/docs`
- *(Catatan: gunakan port selain `8000` jika `ai-service` sedang berjalan di port `8000`.)*

---

## Daftar Endpoint

### 1. `GET /health`
Mengecek status layanan, nama dataset, jumlah latihan setelah pembersihan, dan ukuran kosakata TF-IDF.

**Contoh Respons:**
```json
{
  "status": "ok",
  "dataset": "megaGymDataset.csv",
  "exercises_count": 2898,
  "vocab_size": 57
}
```

### 2. `GET /options`
Mengambil daftar pilihan yang valid untuk form/filter UI serta pemetaan alat yang tersedia per bagian tubuh (`equipment_by_body_part`).

**Field Respons:**
- `body_part`: daftar bagian tubuh (`Upper Body`, `Lower Body`, `Chest`, `Biceps`, `Shoulders`, dll.)
- `level`: `["Beginner", "Intermediate", "Expert"]`
- `equipment`: daftar alat (`Bands`, `Barbell`, `Body Only`, `Cable`, `Dumbbell`, `E-Z Curl Bar`, `Kettlebells`, `Machine`, serta tipe mesin spesifik seperti `Smith Machine`, `Leg Press Machine`, dll.)
- `exercise_type`: `["Cardio", "Weightlifting", "Plyometrics", "Powerlifting", "Strength", "Stretching", "Strongman"]`
- `equipment_by_body_part`: objek `{ "<body_part>": ["<equipment>", ...] }`

### 3. `POST /recommend` (atau `GET /recommend`)
Menghasilkan daftar rekomendasi latihan terurut berdasarkan skor *cosine similarity* dan `Rating`.

**Parameter Input (minimal satu preferensi harus diisi):**
| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `body_part` | `string \| string[] \| null` | `null` | Target otot atau grup (`Upper Body` / `Lower Body`) |
| `level` | `string \| string[] \| null` | `null` | `Beginner`, `Intermediate`, atau `Expert` |
| `equipment` | `string \| string[] \| null` | `null` | Nama alat dari `/options` (nilai `"all"`, `"semua"`, atau `"semua peralatan"` diabaikan/tidak memfilter alat) |
| `exercise_type` | `string \| string[] \| null` | `null` | Jenis latihan dari `/options` |
| `top_n` | `integer` (`1`–`50`) | `10` | Jumlah maksimal rekomendasi |
| `strict_filters` | `boolean` | `true` | Jika `true`, semua filter yang diisi harus terpenuhi |
| `strict_body_part` | `boolean` | `true` | Berlaku jika `strict_filters=false`, membatasi hasil pada `body_part` yang dipilih |

**Contoh Request (`POST /recommend`):**
```json
{
  "body_part": "Chest",
  "level": "Beginner",
  "equipment": "Dumbbell",
  "exercise_type": "Strength",
  "top_n": 5
}
```

**Contoh Respons:**
```json
{
  "preferences": {
    "BodyPart": ["Chest"],
    "Level": ["Beginner"],
    "Equipment": ["Dumbbell"],
    "Type": ["Strength"]
  },
  "count": 5,
  "recommendations": [
    {
      "rank": 1,
      "exercise": "Dumbbell Bench Press",
      "target_muscle": "Chest",
      "exercise_type": "Strength",
      "equipment": "Dumbbell",
      "level": "Beginner",
      "rating": 8.9,
      "similarity": 1.0
    }
  ]
}
```

Jika seluruh parameter preferensi kosong atau nilainya tidak ada di daftar `/options`, API akan mengembalikan HTTP `422` beserta pesan detailnya.
