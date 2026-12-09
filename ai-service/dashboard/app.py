"""Dashboard laporan admin Prime Fitness (Streamlit), membaca log percakapan SQLite.

Jalankan dari folder ai-service:   streamlit run dashboard/app.py
"""
import sqlite3
import sys
from pathlib import Path

import altair as alt
import pandas as pd
import streamlit as st

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))
from app import config  # noqa: E402
from app.preprocess import bersihkan  # noqa: E402

WARNA = "#257de0"  # satu seri = satu warna; tidak perlu legenda
NAMA_INTENT = {
    "info_gym": "Info gym", "info_kebugaran": "Info kebugaran", "pendaftaran": "Pendaftaran",
    "perpanjangan": "Perpanjangan", "status_membership": "Status membership", "keluhan": "Keluhan",
    "hubungi_admin": "Hubungi admin", "basa_basi": "Basa-basi", "luar_konteks": "Luar konteks",
}
# Topik pertanyaan info gym, dari kata kunci (belum pakai model ketiga)
TOPIK = {
    "Jam operasional": ["jam", "buka", "tutup", "libur", "ramadan", "puasa", "lebaran"],
    "Harga & paket": ["harga", "biaya", "berapa", "paket", "bayar", "promo", "diskon", "tarif"],
    "Personal trainer": ["trainer", "coach", "pelatih", "rinny", "donni"],
    "Fasilitas": ["fasilitas", "alat", "treadmill", "loker", "kamar", "mandi", "parkir", "boxing", "ac"],
    "Peraturan": ["aturan", "peraturan", "boleh", "dilarang", "sepatu", "handuk"],
}

st.set_page_config(page_title="Dashboard Prime Fitness", page_icon="📊", layout="wide")


def topik(pesan: str) -> str:
    kata = set(bersihkan(pesan).split())
    for nama, kunci in TOPIK.items():
        if kata & set(kunci):
            return nama
    return "Lainnya"


@st.cache_data(ttl=30)
def muat(db_path: str) -> pd.DataFrame:
    if not Path(db_path).exists():
        return pd.DataFrame()
    with sqlite3.connect(db_path) as con:
        df = pd.read_sql("SELECT * FROM log_percakapan", con)
        try:
            tl = pd.read_sql("SELECT log_id AS id, status, balasan_admin FROM tindak_lanjut", con)
        except Exception:  # database lama tanpa tabel tindak_lanjut
            tl = pd.DataFrame(columns=["id", "status", "balasan_admin"])
    df = df.merge(tl, on="id", how="left")
    df.loc[df["action"].eq("handoff_admin") & df["status"].isna(), "status"] = "Baru"
    df["waktu"] = pd.to_datetime(df["waktu"])
    df["tanggal"] = df["waktu"].dt.date
    return df


def bar_horizontal(data: pd.DataFrame, kolom: str, judul_x="Jumlah pesan"):
    return (alt.Chart(data).mark_bar(color=WARNA, cornerRadiusEnd=4, size=18)
            .encode(x=alt.X("jumlah:Q", title=judul_x),
                    y=alt.Y(f"{kolom}:N", sort="-x", title=None, axis=alt.Axis(labelOverlap=False, labelLimit=200)),
                    tooltip=[alt.Tooltip(f"{kolom}:N", title="Kategori"), alt.Tooltip("jumlah:Q", title="Jumlah")])
            .properties(height=max(120, 36 * len(data))))


st.title("📊 Dashboard Chatbot Prime Fitness")
df_semua = muat(str(config.DB_PATH))
if df_semua.empty:
    st.info(f"Belum ada log di `{config.DB_PATH}`. Kirim pesan ke bot dulu, atau jalankan `python scripts/isi_log_demo.py`.")
    st.stop()

# ---- Filter (satu baris di atas) ----
f1, f2, f3 = st.columns([2, 2, 1])
tgl_min, tgl_max = df_semua["tanggal"].min(), df_semua["tanggal"].max()
rentang = f1.date_input("Rentang tanggal", (tgl_min, tgl_max), min_value=tgl_min, max_value=tgl_max)
ada_demo = df_semua["user_id"].str.startswith("demo:").any()
pakai_demo = f3.toggle("Sertakan data demo", value=True, disabled=not ada_demo,
                       help="Data demo dibuat oleh scripts/isi_log_demo.py (user_id diawali 'demo:').")
if f2.button("🔄 Muat ulang data"):
    st.cache_data.clear()
    st.rerun()

df = df_semua.copy()
if isinstance(rentang, tuple) and len(rentang) == 2:
    df = df[(df["tanggal"] >= rentang[0]) & (df["tanggal"] <= rentang[1])]
if not pakai_demo:
    df = df[~df["user_id"].str.startswith("demo:")]
if ada_demo and pakai_demo:
    st.caption("⚠️ Termasuk data DEMO (simulasi), bukan percakapan asli.")

chat = df[~df["action"].isin(["reminder", "admin_reply"])]
pengingat = df[df["action"] == "reminder"]

# ---- Angka utama ----
k = st.columns(5)
k[0].metric("Total pesan", f"{len(chat):,}".replace(",", "."))
k[1].metric("Pengguna unik", chat["user_id"].nunique())
k[2].metric("Keluhan & minta admin", int(chat["action"].eq("handoff_admin").sum()))
butuh_ai = chat[chat["sumber"].str.startswith(("gemini", "cadangan"))]
persen_ai = 100 * butuh_ai["sumber"].str.startswith("gemini").mean() if len(butuh_ai) else 0
k[3].metric("Dijawab Gemini", f"{persen_ai:.0f}%", help="Sisanya memakai jawaban cadangan karena Gemini gagal/lambat.")
k[4].metric("Pengingat terkirim", len(pengingat))

# ---- Grafik ----
g1, g2 = st.columns(2)
with g1:
    st.subheader("Pesan per intent")
    per_intent = (chat["intent"].map(NAMA_INTENT).fillna(chat["intent"])
                  .value_counts().rename_axis("intent").reset_index(name="jumlah"))
    st.altair_chart(bar_horizontal(per_intent, "intent"), width="stretch")
with g2:
    st.subheader("Topik pertanyaan info gym")
    info = chat[chat["intent"] == "info_gym"]
    if info.empty:
        st.caption("Belum ada pertanyaan info gym.")
    else:
        per_topik = info["pesan"].map(topik).value_counts().rename_axis("topik").reset_index(name="jumlah")
        st.altair_chart(bar_horizontal(per_topik, "topik"), width="stretch")
        st.caption("Topik ditentukan dari kata kunci di pesan.")

st.subheader("Pesan per hari")
harian = chat.groupby("tanggal").size().reset_index(name="jumlah")
harian["tanggal"] = pd.to_datetime(harian["tanggal"])
garis = (alt.Chart(harian).mark_line(color=WARNA, strokeWidth=2, point=alt.OverlayMarkDef(size=64, color=WARNA))
         .encode(x=alt.X("tanggal:T", title=None, axis=alt.Axis(format="%d %b")),
                 y=alt.Y("jumlah:Q", title="Jumlah pesan"),
                 tooltip=[alt.Tooltip("tanggal:T", title="Tanggal", format="%d %b %Y"),
                          alt.Tooltip("jumlah:Q", title="Pesan")])
         .properties(height=220))
st.altair_chart(garis, width="stretch")

# ---- Tabel tindak lanjut ----
t1, t2 = st.columns(2)
with t1:
    st.subheader("Perlu ditindaklanjuti admin")
    tl = chat[chat["action"] == "handoff_admin"].sort_values(["status", "waktu"], ascending=[True, False])
    st.caption(f"Baru: {int(tl['status'].eq('Baru').sum())} · Selesai: {int(tl['status'].eq('Selesai').sum())}")
    st.dataframe(tl[["status", "waktu", "intent", "user_id", "pesan", "balasan_admin"]]
                 .rename(columns={"balasan_admin": "Balasan admin"}).rename(columns=str.capitalize),
                 hide_index=True, width="stretch")
with t2:
    st.subheader("Model kurang yakin (bahan perbaikan)")
    ragu = chat[(chat["confidence"] < 0.6) & ~chat["sumber"].str.contains("tombol", na=False)]
    ragu = (ragu.groupby(["pesan", "intent"], as_index=False)
            .agg(confidence=("confidence", "min"), jumlah=("id", "count"))
            .sort_values("confidence"))
    st.dataframe(ragu.rename(columns=str.capitalize), hide_index=True, width="stretch")
    st.caption("Pesan dari klik tombol tidak dihitung. Ambang ragu: 0,6.")

with st.expander("Waktu respons per sumber jawaban"):
    wr = (chat.groupby("sumber")["durasi_ms"].agg(["count", "median", "max"])
          .rename(columns={"count": "Jumlah", "median": "Median (ms)", "max": "Maks (ms)"}))
    st.dataframe(wr, width="stretch")
with st.expander("Semua log (tabel)"):
    st.dataframe(df.sort_values("waktu", ascending=False), hide_index=True, width="stretch")
