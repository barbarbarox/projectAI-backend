#!/bin/bash
# run.sh — Startup script untuk RedSim Local Embedding Service (RAG #2 NVD CVE)
# Jalankan dari direktori backend/: bash embedding_service/run.sh

set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

echo "=========================================="
echo "  RedSim Local Embedding Service (RAG #2)"
echo "=========================================="

if ! command -v python3 &> /dev/null; then
    echo "Python3 tidak ditemukan. Install terlebih dahulu."
    exit 1
fi

if [ ! -d ".venv" ]; then
    echo "Membuat virtual environment..."
    python3 -m venv .venv
fi

source .venv/bin/activate

echo "Menjalankan Embedding Service di http://127.0.0.1:5001"
uvicorn main:app --host 127.0.0.1 --port 5001 --workers 1 --log-level info
