# Kontrak API: Prima di web member dan menu Chat (admin)

Chatbot hanya ada di web. Base URL: `AI_SERVICE_URL` (lokal `http://127.0.0.1:8000`). Dokumentasi interaktif: `/docs`.
Semua endpoint dipanggil **dari server Laravel** (bukan dari browser) dengan header `X-Admin-Key: <ADMIN_API_KEY>`
bila kunci diisi di `.env` ai-service. Hanya `GET /health` yang bebas kunci.
Error: `{"error": {"code": "...", "message": "..."}}` (401 kunci salah, 404 tidak ditemukan, 422 format salah).

`user_id` = `web:<id user Laravel>`.

## Data member (wajib dikirim web)
Setiap request `POST /chat`, `POST /menu`, `POST /handoff/start` membawa data akun dan member yang sedang login:

```json
{
  "user_id": "web:15",
  "text": "membership aku sampai kapan?",
  "first_name": "Sinta",
  "nama_lengkap": "Sinta Dewi",
  "member": {"nama": "SINTA DEWI", "no_member": "017", "no_hp": "081316891965",
             "berakhir": "2027-01-04", "status": "active"}
}
```
- `member` diambil dari tabel members di web (disinkron dari Google Sheet gym). `berakhir` = tanggal membership
  berakhir (YYYY-MM-DD), `null` bila belum aktif.
- Akun yang belum tercatat sebagai member: kirim `"member": null` (dianggap calon member).
- Bila field `member` tidak dikirim sama sekali, data terakhir yang tersimpan tetap dipakai.

## Pengunjung yang belum login (calon member)
Widget juga tampil di halaman landing, login, dan register. Pengunjung tanpa akun memakai
`user_id` = `web:tamu-<acak>` (nilai acak dibuat Laravel, disimpan di cookie terenkripsi ~30 hari) dan `"member": null`.
- Sapaan sama seperti member, tanpa nama ("Kak"); web tidak mengirim `first_name` atau `nama_lengkap` untuk tamu.
- Cek Membership: `E0_TAMU` dengan tombol `url:/login` (Masuk) dan `url:/register` (Daftar).
- Chat Admin sama seperti member (`POST /menu` `{pilihan:"chat_admin"}`, atau permintaan admin lewat pesan), tanpa
  data kontak. Balasan admin diambil widget lewat `GET /chat/pesan-baru` selama cookie tamu masih sama.
- Untuk admin, tamu selalu bernama "Pengunjung web" dengan `jenis` "calon member".
- Kolom `profil_pengguna.no_hp` sudah ada di database, tetapi saat ini tidak dipakai.

## Prima di web member
| Aksi | Endpoint |
|---|---|
| Widget dibuka pertama kali | `POST /menu` `{user_id, pilihan:"start", ...profil}` |
| Kirim pesan | `POST /chat` `{user_id, text, ...profil}` |
| Tombol `intent:<x>` / `bukan_keduanya` | `POST /chat` dengan pesan asli + `intent_paksa:"<x>"` |
| Tombol `menu:<pilihan>` | `POST /menu` `{user_id, pilihan}` (`menu:chat_admin` = mode admin) |
| Tombol `admin:kembali` | `POST /handoff/end` `{oleh:"member", user_id}` |
| Riwayat saat widget dibuka | `GET /chat/riwayat?user_id=&sebelum=&limit=30` |
| Balasan admin baru (polling ~10 dtk) | `GET /chat/pesan-baru?user_id=&setelah=<log_id terakhir>` → `{pesan:[{log_id,waktu,dari,teks}], terakhir}` |

Respons `/chat`, `/menu`, `/handoff/*`: `reply` (teks, `**tebal**` → `<b>`), `buttons` (`[{label, payload}]`),
`mode_admin` (true = pesan berikutnya diteruskan ke admin), `action`. Field lain untuk pengecekan, tidak perlu ditampilkan.

## Menu Chat admin: tab Perlu dibalas
| Aksi | Endpoint |
|---|---|
| Daftar | `GET /admin/percakapan?status=Baru` (atau `Selesai`) → `percakapan[]`: `tiket_id, user_id, nama, kanal, jenis (member/calon member), status_member{label,warna,sisa_hari,berakhir,terhubung}, alasan, pesan_pertama, pesan_terakhir, jumlah_pesan, menunggu_menit, sudah_dibalas, mulai` (sudah urut: belum dibalas & paling lama menunggu di atas) |
| Isi chat | `GET /admin/percakapan/{user_id}/riwayat?sebelum=&limit=30` → `pesan[]{log_id,waktu,dari: member/prima/admin,teks}, ada_lebih_lama, sebelum_berikutnya` |
| Kirim balasan | `POST /admin/percakapan/{tiket_id}/balas` `{text}` (member menerimanya lewat /chat/pesan-baru) |
| Tandai selesai (pakai konfirmasi) | `POST /admin/percakapan/{tiket_id}/selesai?kabari_member=true` |
| Balasan cepat | `GET /admin/saran/{tiket_id}` → `{saran_prima: teks|null, template:[{id,judul,isi}]}` |
| Kelola template | `GET/POST /admin/template`, `PUT/DELETE /admin/template/{id}` `{judul, isi}` |
| Panel data member | `GET /admin/orang/{user_id}` |

## Tab Peluang
`GET /admin/peluang` → `{calon:[{user_id,nama,kanal,pesan_asli,waktu,draf}], perpanjang:[{...,status_member}]}`
Kirim (draf boleh diedit admin): `POST /admin/peluang/kirim` `{user_id, jenis:"calon"|"perpanjang", text}`.
Lewati: `POST /admin/peluang/lewati` `{user_id, jenis}`.

## Tab Ringkasan + Ajari Prima
`GET /admin/ringkasan?periode=hari|minggu|bulan` → `total_pesan, orang, dijawab_prima, persen_dijawab_prima,
perlu_admin, perlu_admin_belum_selesai, menit_dihemat, rata_balas_admin_menit, member_pernah_chat,
per_jam[{jam,jumlah}] (06-21), topik[{nama,jumlah}], belum_terjawab`.

Ajari Prima: `GET /admin/belum-terjawab` → `pertanyaan[{kunci, contoh, jumlah, orang, terakhir}]`;
`POST /admin/ajari` `{pertanyaan, jawaban, kunci}` (langsung dipakai Prima); `GET /admin/ajari`;
`DELETE /admin/ajari/{id}`; `POST /admin/belum-terjawab/abaikan` `{kunci}`.

## Tab Riwayat chat
`GET /admin/riwayat-chat?hari=7&cari=` → `pesan[{log_id,waktu,user_id,nama,kanal,pesan,ditangani,topik}]`.
Kirim dari laci chat: `POST /admin/kirim` `{user_id, text}`.
