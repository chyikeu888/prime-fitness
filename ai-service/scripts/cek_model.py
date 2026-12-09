"""Cek model intent di ai-service sama dengan hasil notebook: macro F1 dan cakupan rute langsung.

Data uji tidak disimpan di repo, jadi path test.csv diberikan sebagai argumen.
Jalankan dari folder ai-service:
    python scripts/cek_model.py "<path>/notebook_intent/data/test.csv"
"""
import csv
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))
from sklearn.metrics import f1_score  # noqa: E402

from app import intent  # noqa: E402


def main(path_test: str):
    if not intent.muat_model():
        sys.exit(f"Model gagal dimuat: {intent.error_muat()}")
    with open(path_test, encoding="utf-8", newline="") as f:
        baris = list(csv.DictReader(f))

    benar, tebakan, yakin = [], [], 0
    for b in baris:
        t = intent.tebak(b["teks"])
        benar.append(b["intent"])
        tebakan.append(t["intent"])
        yakin += t["is_confident"]

    meta = intent._meta.get("test_metrics", {})
    f1 = f1_score(benar, tebakan, average="macro")
    cakupan = yakin / len(baris)
    print(f"Model           : {intent.versi()} ({intent._meta.get('approach')})")
    print(f"Jumlah data uji : {len(baris)}")
    print(f"Ambang          : {intent.ambang()}")
    print(f"Macro F1        : {f1:.4f}  (meta {meta.get('macro_f1')})")
    print(f"Cakupan langsung: {cakupan:.4f}  (meta {meta.get('direct_route_coverage')})")
    cocok = round(f1, 4) == meta.get("macro_f1") and round(cakupan, 4) == meta.get("direct_route_coverage")
    print("Hasil           :", "SAMA dengan meta" if cocok else "BERBEDA dari meta")
    return 0 if cocok else 1


if __name__ == "__main__":
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    sys.exit(main(sys.argv[1]))
