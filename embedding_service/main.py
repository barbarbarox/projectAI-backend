"""
main.py — RedSim Local Embedding Service (RAG #2 — NVD CVE 768-dim)

Layanan ringan FastAPI khusus untuk menghasilkan dense vector embedding
(intfloat/multilingual-e5-base, 768 dimensi) bagi indeks Pinecone `redsim-nvd-cve`.

Endpoint:
  GET  /health  -> status kesiapan model embedding
  POST /embed   -> generate dense vector 768-dim ter-normalisasi

Jalankan:
  bash embedding_service/run.sh
"""

import logging
from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s — %(message)s",
)
logger = logging.getLogger("redsim.embedding_service")

MODEL_NAME = "intfloat/multilingual-e5-base"

app = FastAPI(
    title="RedSim Local Embedding Service",
    description="Dense vector embedding microservice (intfloat/multilingual-e5-base, 768-dim) untuk RAG #2 NVD CVE.",
    version="1.0.0",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost:8000", "http://127.0.0.1:8000"],
    allow_methods=["GET", "POST"],
    allow_headers=["*"],
)

_embed_model = None


def _get_embed_model():
    """Lazy-load intfloat/multilingual-e5-base dari cache lokal."""
    global _embed_model
    if _embed_model is not None:
        return _embed_model
    try:
        from sentence_transformers import SentenceTransformer

        logger.info(f"[Embed] Memuat model {MODEL_NAME}...")
        _embed_model = SentenceTransformer(MODEL_NAME)
        dim = _get_dim(_embed_model)
        logger.info(f"[Embed] Model siap (dim={dim})")
    except ImportError:
        logger.warning("[Embed] sentence-transformers belum terinstall.")
        return None
    except Exception as e:
        logger.error(f"[Embed] Gagal memuat model: {e}")
        return None
    return _embed_model


def _get_dim(model) -> int:
    if hasattr(model, "get_embedding_dimension"):
        return int(model.get_embedding_dimension())
    return int(model.get_sentence_embedding_dimension())


class EmbedRequest(BaseModel):
    text: str
    prefix: str = "query"  # "query" atau "passage"


class EmbedResponse(BaseModel):
    embedding: list[float]
    dim: int
    model: str


@app.get("/health", tags=["System"])
def health_check():
    """Periksa kesiapan layanan embedding lokal."""
    result = {
        "status": "ok",
        "service": "RedSim Local Embedding Service",
        "embedding_model": MODEL_NAME,
        "embedding_dim": 768,
    }
    try:
        model = _get_embed_model()
        if model is not None:
            result["embedding_ready"] = True
            result["embedding_dim"] = _get_dim(model)
        else:
            result["status"] = "degraded"
            result["embedding_ready"] = False
            result["embedding_error"] = "sentence-transformers belum terinstall"
    except Exception as e:
        result["status"] = "degraded"
        result["embedding_ready"] = False
        result["embedding_error"] = str(e)
    return result


@app.post("/embed", response_model=EmbedResponse, tags=["RAG Embedding"])
def embed_text(req: EmbedRequest):
    """Hasilkan dense vector embedding 768-dim untuk pencarian RAG #2 NVD CVE."""
    model = _get_embed_model()
    if model is None:
        raise HTTPException(
            status_code=503,
            detail="Model embedding belum siap. Jalankan: pip install sentence-transformers",
        )

    prefixed = f"{req.prefix}: {req.text}"
    try:
        vec = model.encode(prefixed, normalize_embeddings=True)
        return EmbedResponse(embedding=vec.tolist(), dim=len(vec), model=MODEL_NAME)
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Embedding error: {str(e)}")
