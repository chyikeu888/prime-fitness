"""Kirim 10 pesan contoh ke /chat yang sedang berjalan. Jalankan: python scripts/coba_10_pesan.py"""
import json
import urllib.request

PESAN = [
    ("telegram:111", "halo kak"),
    ("telegram:111", "gym buka jam berapa ya?"),
    ("telegram:222", "kak aku mau daftar member, berapa harganya?"),
    ("telegram:111", "mau perpanjang membership dong"),
    ("telegram:111", "member aku sampai kapan ya?"),
    ("telegram:222", "member aku sampai kapan ya?"),
    ("telegram:111", "makanan apa yang bagus buat nambah otot?"),
    ("telegram:222", "udah transfer kok member belum aktif"),
    ("telegram:222", "mau ngobrol sama admin"),
    ("telegram:111", "siapa presiden indonesia"),
]
for uid, teks in PESAN:
    req = urllib.request.Request("http://127.0.0.1:8000/chat", method="POST",
                                 data=json.dumps({"user_id": uid, "text": teks}).encode(),
                                 headers={"Content-Type": "application/json"})
    r = json.load(urllib.request.urlopen(req))
    print(f"\n> {teks}\n  [{r['intent']} {r['confidence']:.2f} | {r['action']} | {r['sumber']} | {r['durasi_ms']} ms]\n  {r['reply']}")
