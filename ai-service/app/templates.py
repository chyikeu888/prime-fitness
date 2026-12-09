"""Semua teks yang dilihat member dan admin, sesuai `Daftar Template dan Nama Menu Chatbot.md`
(bagian B-K) dan `Aturan Pengingat Otomatis.md` (P1-P4).

Konvensi:
- Placeholder: {nama}, {tanggal}, {sisa}, {waktu}, {tanggal_berakhir}, {tanggal_batas}, dan seterusnya.
- "Kak {nama}" otomatis menjadi "Kak" bila nama tidak diketahui.
- Teks tebal ditulis **seperti ini**; kanal (bot) yang mengubahnya ke format kanal masing-masing.
- Tombol adalah data {label, payload}. Awalan payload:
    menu:<pilihan>      tombol menu utama (info_gym, tips_kebugaran, cek_membership, chat_admin)
    intent:<intent>     tombol klarifikasi (kirim ulang pesan asli dengan intent_paksa)
    admin:kembali       member kembali ke Prima
    admin:selesai:<id>  admin menandai tiket selesai
    kontak:bagikan      minta nomor HP (di Telegram: tombol request_contact)
    url:<alamat>        tombol tautan
"""
import random
from datetime import date

BULAN = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli",
         "Agustus", "September", "Oktober", "November", "Desember"]


def format_tanggal(d: date) -> str:
    """date(2026, 12, 20) -> '20 Desember 2026'."""
    return f"{d.day} {BULAN[d.month - 1]} {d.year}"


def tombol(label: str, payload: str) -> dict:
    return {"label": label, "payload": payload}


def isi(teks: str, nama: str | None = None, **nilai) -> str:
    """Isi placeholder. Tanpa nama, 'Kak {nama}' menjadi 'Kak'."""
    if not nama:
        teks = teks.replace("Kak {nama}", "Kak")
    return teks.format(nama=nama or "", **nilai)


def pilih(versi: list[str]) -> str:
    return random.choice(versi)


# ---- B. Menu ----
MENU = [
    tombol("Info Gym", "menu:info_gym"),
    tombol("Tips Kebugaran", "menu:tips_kebugaran"),
    tombol("Cek Membership", "menu:cek_membership"),
    tombol("Chat Admin", "menu:chat_admin"),
]
TOMBOL_CHAT_ADMIN = tombol("Chat Admin", "menu:chat_admin")
TOMBOL_KEMBALI = tombol("Kembali ke Prima", "admin:kembali")
TOMBOL_BAGIKAN_HP = tombol("Bagikan nomor HP", "kontak:bagikan")

# B2. Profil bot
DESKRIPSI_BOT = ("Halo! Aku Prima, asisten virtual Prime Fitness Studio. Aku siap bantu soal info gym, "
                 "tips kebugaran, cek membership, sampai menghubungkan Kakak dengan admin.")
BIO_SINGKAT = "Prima, asisten virtual resmi Prime Fitness Studio"
PERINTAH_BOT = [("start", "Mulai ulang"), ("menu", "Tampilkan menu"), ("admin", "Chat admin")]

# B3. Saat tombol menu ditekan
INFO_GYM_MENU = (
    "Ini info singkat Prime Fitness Studio, Kak:\n"
    "- Buka setiap hari 08.00–22.00 WIB (tutup saat hari raya keagamaan)\n"
    "- Membership: 1 bulan Rp160.000, 3 bulan Rp450.000, 6 bulan Rp890.000 (pelajar SD–SMA lebih hemat)\n"
    "- Fasilitas: treadmill, alat beban, area boxing, loker, kamar mandi, parkir\n"
    "- Personal trainer: mulai Rp480.000 untuk 6 sesi\n"
    "\n"
    "Mau tahu lebih detail, misalnya harga pelajar, pilihan coach, atau aturan gym? Ketik saja, Kak."
)
TIPS_KEBUGARAN_MENU = (
    "Mau tanya apa soal kebugaran, Kak? Apa saja boleh, misalnya program latihan untuk pemula, "
    "cara menurunkan berat badan atau menambah otot, pola diet, kebutuhan protein, cara pakai alat, "
    "sampai pemanasan dan pemulihan setelah latihan. Ketik saja pertanyaannya."
)

# ---- C. Pembuka ----
C1_MEMBER_BARU = ("Halo, Kak {nama}! 👋 Aku Prima, asisten virtual Prime Fitness Studio.\n"
                  "Ada yang bisa aku bantu? Ketik saja pertanyaannya, atau pilih di bawah.")
C2_MEMBER_LAMA = "Halo lagi, Kak {nama}! Ada yang bisa aku bantu?"

# ---- D. Sapaan (dipilih acak per jenis) ----
D_TERIMA_KASIH = ["Sama-sama, Kak {nama}! Semangat latihannya 💪",
                  "Sama-sama, Kak! Kalau ada yang mau ditanya lagi, chat aja."]
D_PAMIT = ["Oke, Kak {nama}. Sampai ketemu di gym!",
           "Siap, Kak. Jaga kesehatan ya!"]
D_SALAM_WAKTU = "Selamat {waktu}, Kak {nama}! Ada yang bisa aku bantu?"
D_KONFIRMASI = ["Siap, Kak!",
                "Oke, Kak. Kabari aja kalau butuh bantuan lagi."]
D_UMUM = "Halo, Kak {nama}! Ada yang bisa aku bantu?"

# ---- E. Cek membership ----
E1_BELUM_TERHUBUNG = ("Untuk cek membership, aku perlu nomor HP yang terdaftar di Prime Fitness Studio. "
                      "Tekan tombol di bawah ya, Kak.")
E2_TERHUBUNG = ("Makasih, Kak {nama}, nomornya sudah tersambung. "
                "Lain kali Kakak bisa langsung cek tanpa bagikan nomor lagi.")
E3_AKTIF = "Membership Kakak aktif sampai **{tanggal}**, masih {sisa} hari lagi. Tetap semangat latihannya, Kak! 💪"
E4_HAMPIR_HABIS = ("Membership Kakak tinggal **{sisa} hari lagi** (sampai {tanggal}). "
                   "Kalau mau perpanjang, admin siap bantu.")
E5_HARI_TERAKHIR = ("Hari ini hari terakhir membership Kakak. Masih bisa latihan sampai tutup nanti, ya. "
                    "Mau perpanjang?")
E6_EXPIRED = ("Membership Kakak sudah berakhir sejak {tanggal}. Kakak masih bisa langsung perpanjang "
              "tanpa daftar ulang, cukup datang ke bagian administrasi atau chat admin dulu.")
E7_EXPIRED_LAMA = ("Membership Kakak sudah berakhir sejak {tanggal}. Karena sudah lebih dari 1 bulan, "
                   "Kakak perlu daftar ulang di bagian administrasi. Admin bisa bantu jelaskan prosesnya.")
E8_TIDAK_DITEMUKAN = ("Nomor ini belum tercatat sebagai member Prime Fitness Studio. "
                      "Kalau menurut Kakak ini keliru, admin bisa bantu cek.")
E9_KONTAK_ORANG_LAIN = ("Sepertinya itu nomor orang lain, Kak. Tekan tombol [Bagikan nomor HP] "
                        "supaya nomor Kakak sendiri yang terkirim.")

TEKS_STATUS = {"E3": E3_AKTIF, "E4": E4_HAMPIR_HABIS, "E5": E5_HARI_TERAKHIR,
               "E6": E6_EXPIRED, "E7": E7_EXPIRED_LAMA, "E8": E8_TIDAK_DITEMUKAN}

# ---- F. Admin ----
F1_KELUHAN = ("Makasih sudah kasih tahu, Kak. Pesannya sudah aku teruskan ke admin, "
              "dan balasannya nanti muncul di chat ini.\n"
              "Kalau ada yang mau ditambahkan, kirim saja di sini, nanti langsung sampai ke admin juga.")
F2_MINTA_PESAN = "Silakan tulis pesannya untuk admin, Kak. Nanti langsung aku teruskan."
F2_DITERUSKAN = ("Sudah aku teruskan ke admin, Kak. Balasannya nanti muncul di sini. "
                 "Kalau ada tambahan, kirim saja, nanti ikut sampai ke admin.")
F3_BALASAN_ADMIN = "**Admin Prime Fitness Studio:**\n{isi}"
F4_KEMBALI = ("Siap! Sekarang Kakak ngobrol lagi dengan Prima. "
              "Kalau admin membalas, pesannya tetap masuk ke sini ya.")
F5_SELESAI = ("Percakapan dengan admin sudah selesai. Semoga terbantu, Kak {nama}! "
              "Kalau ada yang lain, chat aja di sini.")
F7_DI_LUAR_JAM = ("Pesannya sudah aku teruskan, Kak. Admin sedang di luar jam layanan, "
                  "jadi balasannya kemungkinan besok mulai pukul 08.00.")

# ---- G. Di luar topik ----
G1_LUAR_TOPIK = [
    "Wah, kalau soal itu aku belum bisa bantu, Kak. Aku khusus untuk urusan Prime Fitness Studio "
    "dan kebugaran. Ada yang mau ditanyakan soal gym?",
    "Maaf, Kak, yang itu di luar kemampuanku. Kalau soal gym atau tips kebugaran, aku siap bantu.",
]
G2_KESEHATAN = ("Semoga cepat pulih, Kak. Untuk keluhan kesehatan atau cedera, sebaiknya periksa ke "
                "dokter atau fisioterapis dulu ya. Setelah pulih, aku bisa bantu tips kembali latihan dengan aman.")

# ---- H. Klarifikasi ----
H_PERTANYAAN = ["Biar jawabanku pas, maksud Kakak yang mana?",
                "Kakak lagi cari yang mana nih?"]
LABEL_INTENT = {
    "informasi_gym": "Info Gym",
    "informasi_kebugaran": "Tips Kebugaran",
    "periksa_status_membership": "Cek Membership",
    "butuh_admin": "Chat Admin",
}
TOMBOL_BUKAN_KEDUANYA = tombol("Bukan keduanya", "intent:bukan_keduanya")
H_BUKAN_KEDUANYA = "Oke, Kak. Boleh ceritakan lagi dengan kalimat lain? Atau pilih di bawah ini."

# ---- I. Saat jawaban tidak tersedia ----
I2_GAGAL = ("Maaf, Kak, aku belum bisa menjawab sekarang. Coba kirim ulang beberapa saat lagi, "
            "atau tanya langsung ke admin.")
I3_NON_TEKS = ("Aku baru bisa membaca pesan teks, Kak. Boleh diketik saja? "
               "Kalau mau kirim foto ke admin, tekan [Chat Admin].")

# ---- Pengingat (Aturan Pengingat Otomatis.md) ----
# P1 memakai {sisa} dan P3 memakai {sisa_batas} (bukan angka tetap 3 dan 10) supaya tetap benar
# bila pengingat terkirim terlambat di dalam rentangnya. Pada hari yang dijadwalkan, teksnya sama persis.
P1 = ("Halo, Kak {nama}! 🔔 Masa aktif membership Kakak di Prime Fitness Studio berakhir {sisa} hari lagi, "
      "tanggal {tanggal_berakhir}.\n"
      "Yuk perpanjang supaya latihannya tidak terputus. Cukup datang ke bagian administrasi dan tunjukkan "
      "ID member Kakak.")
P2 = ("Halo, Kak {nama}. Masa aktif membership Kakak di Prime Fitness Studio sudah berakhir sejak "
      "{tanggal_berakhir}.\n"
      "Kakak masih bisa memperpanjang tanpa biaya administrasi sampai {tanggal_batas}. "
      "Ditunggu kembali latihannya ya!")
P3 = ("Halo, Kak {nama}! Kami kangen melihat Kakak berlatih di Prime Fitness Studio 💪\n"
      "Batas perpanjangan tanpa biaya administrasi tinggal {sisa_batas} hari lagi, sampai {tanggal_batas}. "
      "Setelah itu, perpanjangan dikenakan biaya administrasi kembali.")
P4 = ("Halo, Kak {nama}! Sudah 2 bulan kami tidak melihat Kakak di Prime Fitness Studio. "
      "Kalau ingin mulai latihan lagi, Kakak bisa daftar ulang kapan saja di bagian administrasi.\n"
      "Ada yang ingin ditanyakan dulu? Balas pesan ini saja, nanti admin kami yang membantu.")
TEKS_PENGINGAT = {"P1": P1, "P2": P2, "P3": P3, "P4": P4}

# Profil bot di Telegram (B2 dan B3): deskripsi, bio singkat, dan daftar perintah
PROFIL_BOT = {"description": DESKRIPSI_BOT, "short_description": BIO_SINGKAT,
              "commands": [{"command": c, "description": d} for c, d in PERINTAH_BOT]}
# Penanda isi pesan non-teks di notifikasi admin (K1/K2)
LABEL_NON_TEKS = {"foto": "[foto]", "file": "[file]", "suara": "[pesan suara]", "video": "[video]",
                  "stiker": "[stiker]", "lainnya": "[pesan non-teks]"}

# ---- K. Pesan untuk admin ----
K1_NOTIFIKASI = ("🔔 **Pesan baru dari member**\n"
                 "Nama: {nama_lengkap}\n"
                 "Membership: {membership}\n"
                 "Pesan: \"{isi}\"\n"
                 "\n"
                 "Balas (reply) pesan ini untuk menjawab.")
K2_LANJUTAN = "**{nama}:** \"{isi}\""
K4_KEMBALI = "{nama} kembali ke Prima. Kalau Anda membalas, pesannya tetap akan diteruskan ke member."
K_MEMBERSHIP_AKTIF = "aktif s.d. {tanggal}"
K_MEMBERSHIP_BERAKHIR = "berakhir sejak {tanggal}"
K_MEMBERSHIP_BELUM = "belum terhubung"
