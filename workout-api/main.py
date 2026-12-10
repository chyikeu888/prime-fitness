from pathlib import Path
import re
from typing import List, Optional, Union

from fastapi import FastAPI, HTTPException, Query
from fastapi.middleware.cors import CORSMiddleware
import numpy as np
import pandas as pd
from pydantic import BaseModel, Field
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

# =====================================================================
# 1. Load & Preprocess Dataset (sesuai Workout_Recommendation_System.ipynb)
# =====================================================================
BASE_DIR = Path(__file__).resolve().parent
DATA_PATH = BASE_DIR / "megaGymDataset.csv"

if not DATA_PATH.exists():
    raise FileNotFoundError(f"Dataset tidak ditemukan pada path relatif: {DATA_PATH}")

df_raw = pd.read_csv(DATA_PATH)
df = df_raw.drop(columns=["Unnamed: 0"]).copy()

# Merapikan spasi pada kolom teks
for col in df.select_dtypes(include=["object", "string"]).columns:
    df[col] = df[col].astype("object").where(df[col].isna(), df[col].astype(str).str.strip())

# Equipment kosong -> label penanda
df["Equipment"] = df["Equipment"].fillna("Not Specified")

# Menghapus duplikat: pertahankan baris yang memiliki rating tertinggi
key_cols = ["Title", "Type", "BodyPart", "Equipment", "Level"]
df = (
    df.sort_values("Rating", ascending=False, na_position="last", kind="stable")
    .drop_duplicates(subset=key_cols, keep="first")
    .sort_index()
    .reset_index(drop=True)
)

# Penyesuaian kategori (Bagian 4.1)
df["Type"] = df["Type"].replace({"Olympic Weightlifting": "Weightlifting"})

BODY_GROUP = {
    "Chest": "Upper Body",
    "Shoulders": "Upper Body",
    "Biceps": "Upper Body",
    "Triceps": "Upper Body",
    "Forearms": "Upper Body",
    "Lats": "Upper Body",
    "Middle Back": "Upper Body",
    "Traps": "Upper Body",
    "Neck": "Upper Body",
    "Quadriceps": "Lower Body",
    "Hamstrings": "Lower Body",
    "Glutes": "Lower Body",
    "Calves": "Lower Body",
    "Abductors": "Lower Body",
    "Adductors": "Lower Body",
}
df["BodyGroup"] = df["BodyPart"].map(BODY_GROUP)

MACHINE_RULES = [
    ("Smith Machine", r"smith"),
    ("Hack Squat Machine", r"hack squat"),
    ("Leg Press Machine", r"leg press"),
    ("Leg Extension Machine", r"leg extension"),
    ("Leg Curl Machine", r"leg curl|hamstring curl"),
    ("Lat Pulldown Machine", r"pull-?down"),
    ("Row Machine", r"\brow\b"),
    ("Chest Press Machine", r"chest press|bench press"),
    ("Shoulder Press Machine", r"shoulder press"),
    ("Pec Deck / Fly Machine", r"pec[- ]dec|butterfly|\bfly\b|flyes"),
    ("Calf Machine", r"calf"),
]
MACHINE_NAMES = [name for name, _ in MACHINE_RULES]


def detect_machine(row: pd.Series):
    if row["Equipment"] != "Machine":
        return np.nan
    for name, pattern in MACHINE_RULES:
        if re.search(pattern, row["Title"], flags=re.IGNORECASE):
            return name
    return np.nan


df["MachineType"] = df.apply(detect_machine, axis=1)

UI_BODYPART = [
    "Upper Body",
    "Lower Body",
    "Biceps",
    "Chest",
    "Forearms",
    "Glutes",
    "Hamstrings",
    "Lats",
    "Lower Back",
    "Middle Back",
    "Triceps",
    "Shoulders",
    "Abdominals",
]
UI_LEVEL = ["Beginner", "Intermediate", "Expert"]
UI_EQUIPMENT = [
    "Bands",
    "Barbell",
    "Body Only",
    "Cable",
    "Dumbbell",
    "E-Z Curl Bar",
    "Kettlebells",
    "Machine",
] + MACHINE_NAMES
UI_TYPE = [
    "Cardio",
    "Weightlifting",
    "Plyometrics",
    "Powerlifting",
    "Strength",
    "Stretching",
    "Strongman",
]
GROUP_NAMES = ["Upper Body", "Lower Body"]

# =====================================================================
# 2. Fitur Teks & Model TF-IDF + Cosine Similarity (Bagian 4.2 & 5)
# =====================================================================
PREFIX = {
    "Type": "tp",
    "BodyPart": "bp",
    "BodyGroup": "gp",
    "Equipment": "eq",
    "MachineType": "mt",
    "Level": "lv",
}


def to_token(attr: str, value: str) -> str:
    clean = re.sub(r"[^a-z0-9]+", "_", str(value).lower()).strip("_")
    return f"{PREFIX[attr]}_{clean}"


def build_features(row: pd.Series) -> str:
    return " ".join(to_token(a, row[a]) for a in PREFIX if pd.notna(row[a]))


def query_token(attr: str, value: str) -> str:
    if attr == "BodyPart" and value in GROUP_NAMES:
        return to_token("BodyGroup", value)
    if attr == "Equipment" and value in MACHINE_NAMES:
        return to_token("MachineType", value)
    return to_token(attr, value)


df["features"] = df.apply(build_features, axis=1)

tfidf = TfidfVectorizer(token_pattern=r"\S+", lowercase=True)
tfidf_matrix = tfidf.fit_transform(df["features"])

# =====================================================================
# 3. Fungsi Rekomendasi (Bagian 6)
# =====================================================================
VALID = {
    "BodyPart": UI_BODYPART,
    "Level": UI_LEVEL,
    "Equipment": UI_EQUIPMENT,
    "Type": UI_TYPE,
}
_lookup = {a: {v.lower(): v for v in vals} for a, vals in VALID.items()}
_rating_fill = df["Rating"].fillna(-1).values
_order_idx = np.arange(len(df))

MASK = {"BodyPart": {}, "Level": {}, "Equipment": {}, "Type": {}}
for v in UI_BODYPART:
    MASK["BodyPart"][v] = (
        (df["BodyGroup"] == v).values if v in GROUP_NAMES else (df["BodyPart"] == v).values
    )
for v in UI_LEVEL:
    MASK["Level"][v] = (df["Level"] == v).values
for v in UI_EQUIPMENT:
    MASK["Equipment"][v] = (
        (df["MachineType"] == v).values if v in MACHINE_NAMES else (df["Equipment"] == v).values
    )
for v in UI_TYPE:
    MASK["Type"][v] = (df["Type"] == v).values

EQUIPMENT_BY_BODYPART = {
    bp: [
        eq
        for eq in UI_EQUIPMENT
        if bool(np.any(MASK["BodyPart"][bp] & MASK["Equipment"][eq]))
    ]
    for bp in UI_BODYPART
}


def _normalize(attr: str, value: Optional[Union[str, List[str]]]) -> List[str]:
    if value is None:
        return []
    values = [value] if isinstance(value, str) else list(value)
    result: List[str] = []
    for v in values:
        if v is None or str(v).strip() == "":
            continue
        key = str(v).strip().lower()
        if attr == "Equipment" and key in {"all", "semua", "semua peralatan"}:
            continue
        if key not in _lookup[attr]:
            raise ValueError(f"Nilai '{v}' tidak valid untuk {attr}. Pilihan: {VALID[attr]}")
        result.append(_lookup[attr][key])
    return result


def _rank(sim_scores: np.ndarray) -> np.ndarray:
    return np.lexsort((_order_idx, -_rating_fill, -np.round(sim_scores, 6)))


def get_recommendations(
    body_part: Optional[Union[str, List[str]]] = None,
    level: Optional[Union[str, List[str]]] = None,
    equipment: Optional[Union[str, List[str]]] = None,
    exercise_type: Optional[Union[str, List[str]]] = None,
    top_n: int = 10,
    min_score: float = 0.0,
    strict_body_part: bool = True,
    strict_filters: bool = True,
) -> dict:
    selected = {
        "BodyPart": _normalize("BodyPart", body_part),
        "Level": _normalize("Level", level),
        "Equipment": _normalize("Equipment", equipment),
        "Type": _normalize("Type", exercise_type),
    }
    tokens = [query_token(a, v) for a, vals in selected.items() for v in vals]
    if not tokens:
        raise ValueError(
            "Isi minimal satu preferensi (body_part, level, equipment, atau exercise_type)."
        )

    allowed = np.ones(len(df), dtype=bool)
    if strict_filters:
        for attr in ("BodyPart", "Level", "Equipment", "Type"):
            if selected[attr]:
                attr_mask = np.any([MASK[attr][v] for v in selected[attr]], axis=0)
                allowed = allowed & attr_mask
    elif strict_body_part and selected["BodyPart"]:
        allowed = np.any([MASK["BodyPart"][v] for v in selected["BodyPart"]], axis=0)

    query_vec = tfidf.transform([" ".join(tokens)])
    scores = cosine_similarity(query_vec, tfidf_matrix).ravel()
    scores = scores * allowed

    order = _rank(scores)
    order = [i for i in order if allowed[i] and scores[i] > min_score][:top_n]

    result = df.loc[order, ["Title", "BodyPart", "Type", "Equipment", "Level", "Rating"]].copy()
    result.insert(0, "Rank", range(1, len(result) + 1))
    result["Similarity"] = scores[order].round(4)

    recommendations = []
    for _, row in result.iterrows():
        recommendations.append(
            {
                "rank": int(row["Rank"]),
                "exercise": str(row["Title"]),
                "target_muscle": str(row["BodyPart"]),
                "exercise_type": str(row["Type"]),
                "equipment": str(row["Equipment"]),
                "level": str(row["Level"]),
                "rating": None if pd.isna(row["Rating"]) else float(row["Rating"]),
                "similarity": float(row["Similarity"]),
            }
        )

    return {
        "preferences": {k: v for k, v in selected.items() if v},
        "count": len(recommendations),
        "recommendations": recommendations,
    }


# =====================================================================
# 4. FastAPI App & Endpoints
# =====================================================================
app = FastAPI(
    title="Prime Fitness Workout Recommendation API",
    description="Content-Based Filtering (TF-IDF + Cosine Similarity) berdasarkan megaGymDataset.csv",
    version="1.0.0",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


class RecommendRequest(BaseModel):
    body_part: Optional[Union[str, List[str]]] = Field(default=None, examples=["Chest"])
    level: Optional[Union[str, List[str]]] = Field(default=None, examples=["Beginner"])
    equipment: Optional[Union[str, List[str]]] = Field(default=None, examples=["Dumbbell"])
    exercise_type: Optional[Union[str, List[str]]] = Field(default=None, examples=["Strength"])
    top_n: int = Field(default=10, ge=1, le=50)
    strict_body_part: bool = Field(default=True)
    strict_filters: bool = Field(default=True)


@app.get("/health")
def health():
    return {
        "status": "ok",
        "dataset": DATA_PATH.name,
        "exercises_count": int(len(df)),
        "vocab_size": int(len(tfidf.vocabulary_)),
    }


@app.get("/options")
def options():
    return {
        "body_part": UI_BODYPART,
        "level": UI_LEVEL,
        "equipment": UI_EQUIPMENT,
        "exercise_type": UI_TYPE,
        "equipment_by_body_part": EQUIPMENT_BY_BODYPART,
    }


@app.post("/recommend")
def recommend_post(payload: RecommendRequest):
    try:
        return get_recommendations(
            body_part=payload.body_part,
            level=payload.level,
            equipment=payload.equipment,
            exercise_type=payload.exercise_type,
            top_n=payload.top_n,
            strict_body_part=payload.strict_body_part,
            strict_filters=payload.strict_filters,
        )
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc))


@app.get("/recommend")
def recommend_get(
    body_part: Optional[str] = Query(default=None),
    level: Optional[str] = Query(default=None),
    equipment: Optional[str] = Query(default=None),
    exercise_type: Optional[str] = Query(default=None),
    top_n: int = Query(default=10, ge=1, le=50),
    strict_body_part: bool = Query(default=True),
    strict_filters: bool = Query(default=True),
):
    try:
        return get_recommendations(
            body_part=body_part,
            level=level,
            equipment=equipment,
            exercise_type=exercise_type,
            top_n=top_n,
            strict_body_part=strict_body_part,
            strict_filters=strict_filters,
        )
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc))
