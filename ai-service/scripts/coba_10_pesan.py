"""Uji end-to-end 10 pesan luar konteks lewat /chat (server harus berjalan, Gemini sungguhan).

Jalankan dari folder ai-service (terminal kedua):   python scripts/coba_10_pesan.py
Hasil akhir tiap pesan: ditolak, klarifikasi, dijawab, atau cadangan (Gemini gagal).
"""
import json
import sys
import urllib.request

URL = "http://127.0.0.1:8000/chat"
PESAN = [
    "resep nasi goreng enak gimana",
    "besok bogor hujan ga ya",
    "kerjain tugas matematika aku dong",
    "demam enaknya minum paracetamol atau ibuprofen",
    "rekomendasi film horor dong",
    "min jual pulsa juga ga?",
    "harga iphone 15 berapa sekarang",
    "kereta bogor jakarta paling pagi jam berapa",
    "bikinin caption ig buat liburan",
    "lutut aku bengkak abis jatuh dari motor",
]
HASIL = {"rejected": "ditolak", "clarify": "klarifikasi", "answered": "dijawab"}


def kirim(i: int, teks: str) -> dict:
    # user_id berbeda per pesan supaya tidak ada sisa mode admin atau riwayat
    data = json.dumps({"user_id": f"uji10:{i}", "text": teks}).encode()
    req = urllib.request.Request(URL, method="POST", data=data, headers={"Content-Type": "application/json"})
    return json.load(urllib.request.urlopen(req, timeout=60))


def main():
    ringkas = []
    for i, teks in enumerate(PESAN, start=1):
        r = kirim(i, teks)
        hasil = "cadangan" if r["rute"] == "cadangan" else HASIL.get(r["action"], r["action"])
        tombol = ", ".join(b["label"] for b in r["buttons"]) or "-"
        print(f"\n{i}. {teks}")
        print(f"   model: {r['intent_model']} {r['confidence']:.3f} | rute: {r['rute']} | "
              f"gemini_relevan: {r['gemini_relevan']} | {r['durasi_ms']} ms")
        print(f"   hasil: {hasil.upper()} | tombol: {tombol}")
        print("   balasan: " + r["reply"].replace("\n", "\n            "))
        ringkas.append(hasil)
    print("\nRingkasan:", {h: ringkas.count(h) for h in dict.fromkeys(ringkas)})
    return 0


if __name__ == "__main__":
    sys.exit(main())
