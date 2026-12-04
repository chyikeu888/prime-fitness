"""Balasan template: untuk intent yang tidak butuh Gemini, dan cadangan saat Gemini gagal."""

MENU = ["Info gym & harga", "Daftar member", "Perpanjang membership",
        "Cek status membership", "Hubungi admin"]

TEMPLATE = {
    "basa_basi": "Halo kak! 👋 Aku asisten Prime Fitness Studio. Ada yang bisa aku bantu? Pilih menu di bawah atau ketik pertanyaanmu ya.",
    "basa_basi_salam": "Waalaikumsalam kak! 👋 Aku asisten Prime Fitness Studio. Ada yang bisa aku bantu? Pilih menu di bawah atau ketik pertanyaanmu ya.",
    "basa_basi_terima_kasih": "Sama-sama kak! 😊 Kalau ada yang ingin ditanyakan lagi, tinggal ketik ya.",
    "basa_basi_penutup": "Siap kak 👍 Kalau butuh bantuan lagi, tinggal pilih menu atau ketik pertanyaanmu ya.",
    "keluhan": "Mohon maaf atas ketidaknyamanannya, kak 🙏 Keluhanmu sudah kami catat dan diteruskan ke admin. Admin akan menghubungimu secepatnya.",
    "hubungi_admin": "Baik kak, pesanmu sudah kami teruskan ke admin. Admin akan membalas secepatnya pada jam operasional (08.00–22.00 WIB).",
    "luar_konteks": "Maaf kak, aku hanya bisa membantu seputar Prime Fitness Studio dan kebugaran (latihan & nutrisi). Untuk pertanyaan lain, silakan cari sumber yang tepat ya 🙏",
    "klarifikasi": "Maaf kak, aku belum yakin maksudnya. Kakak ingin yang mana?",
    "belum_terhubung": "Untuk cek status membership, akunmu perlu dihubungkan dulu. Tekan tombol \"Bagikan nomor HP\" ya kak.",
    "member_tidak_ditemukan": "Maaf kak, nomormu belum terdaftar sebagai member. Kalau merasa sudah daftar, silakan hubungi admin ya.",
}

# Dipakai kalau Gemini gagal / lambat / kuota habis
CADANGAN = {
    "info_gym": "Prime Fitness Studio buka setiap hari 08.00–22.00 WIB (tutup saat hari raya keagamaan). Membership mulai Rp140.000/bulan (pelajar) dan Rp160.000/bulan (umum). Untuk info lain, silakan hubungi admin ya kak.",
    "info_kebugaran": "Maaf kak, layanan jawaban kebugaran sedang sibuk. Coba lagi sebentar lagi, atau konsultasikan langsung dengan coach kami (Rinny / Donni) ya.",
    "pendaftaran": "Untuk daftar member, silakan datang ke resepsionis Prime Fitness Studio (08.00–22.00 WIB). Paket 1 bulan: Rp140.000 (pelajar) / Rp160.000 (umum), 3 bulan: Rp400.000 / Rp450.000, 6 bulan: Rp800.000 / Rp890.000, ditambah biaya kartu member.",
    "perpanjangan": "Untuk perpanjang membership, silakan datang ke resepsionis atau hubungi admin ya kak. Paket 1 bulan: Rp140.000 (pelajar) / Rp160.000 (umum), 3 bulan: Rp400.000 / Rp450.000, 6 bulan: Rp800.000 / Rp890.000.",
    "umum": "Maaf kak, aku sedang kesulitan menjawab. Silakan pilih menu di bawah atau hubungi admin ya.",
}
