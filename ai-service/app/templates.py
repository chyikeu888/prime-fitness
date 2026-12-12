"""Semua teks yang dilihat member dan admin, sesuai `Daftar Template dan Nama Menu Chatbot.md`
(bagian B-K). Chatbot hanya di web; pengingat membership dikerjakan menu Pengingat web tim.

Konvensi:
- Placeholder: {nama}, {tanggal}, {sisa}, {waktu}, {tanggal_berakhir}, {tanggal_batas}, dan seterusnya.
- "Kak {nama}" otomatis menjadi "Kak" bila nama tidak diketahui.
- Teks tebal ditulis **seperti ini**; web yang mengubahnya ke <b>.
- Tombol adalah data {label, payload}. Awalan payload:
    menu:<pilihan>      tombol menu utama (info_gym, tips_kebugaran, cek_membership, chat_admin)
    intent:<intent>     tombol klarifikasi (kirim ulang pesan asli dengan intent_paksa)
    admin:kembali       member kembali ke Prima
    admin:selesai:<id>  admin menandai tiket selesai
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
E1_BELUM_TERHUBUNG = ("Akun Kakak belum tercatat sebagai member Prime Fitness Studio. "
                      "Kalau Kakak sudah daftar atau bayar, admin bisa bantu cek, ya.")
E3_AKTIF = "Membership Kakak aktif sampai **{tanggal}**, masih {sisa} hari lagi. Tetap semangat latihannya, Kak! 💪"
E4_HAMPIR_HABIS = ("Membership Kakak tinggal **{sisa} hari lagi** (sampai {tanggal}). "
                   "Kalau mau perpanjang, admin siap bantu.")
E5_HARI_TERAKHIR = ("Hari ini hari terakhir membership Kakak. Masih bisa latihan sampai tutup nanti, ya. "
                    "Mau perpanjang?")
E6_EXPIRED = ("Membership Kakak sudah berakhir sejak {tanggal}. Kakak masih bisa langsung perpanjang "
              "tanpa daftar ulang, cukup datang ke bagian administrasi atau chat admin dulu.")
E7_EXPIRED_LAMA = ("Membership Kakak sudah berakhir sejak {tanggal}. Karena sudah lebih dari 1 bulan, "
                   "Kakak perlu daftar ulang di bagian administrasi. Admin bisa bantu jelaskan prosesnya.")
E8_TIDAK_DITEMUKAN = ("Membership Kakak belum aktif atau tanggalnya belum tercatat. "
                      "Admin akan membantu mengecek, ya, Kak.")

# E0. Pengunjung web yang belum login (user_id web:tamu-...): arahkan ke halaman masuk/daftar
E0_TAMU = "Untuk cek masa aktif membership, silakan masuk dulu ke akun Kakak ya."
TOMBOL_MASUK = tombol("Masuk", "url:/login")
TOMBOL_DAFTAR = tombol("Daftar", "url:/register")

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
