<div align="center">

---

## 📑 Daftar Isi

1. [Ringkasan Sistem &amp; Fitur Unggulan](#-ringkasan-sistem--fitur-unggulan)
2. [Arsitektur Sistem &amp; Tech Stack](#-arsitektur-sistem--tech-stack)
3. [Prasyarat &amp; Instalasi Awal](#-prasyarat--instalasi-awal)
4. [Konfigurasi `.env` Lengkap](#-konfigurasi-env-lengkap)
5. [Command Lengkap Menjalankan Sistem (Local Development)](#-command-lengkap-menjalankan-sistem-local-development)
6. [Setup &amp; Menjalankan ML Prediction Service (FastAPI)](#-setup--menjalankan-ml-prediction-service-fastapi)
7. [Setup &amp; Menjalankan WhatsApp Gateway (OpenWA &amp; Fonnte)](#-setup--menjalankan-whatsapp-gateway-openwa--fonnte)
8. [Command Ingestion Triple RAG &amp; Utilitas Artisan](#-command-ingestion-triple-rag--utilitas-artisan)
9. [Deployment &amp; Operasional VPS Production (Docker + Cloudflare)](#-deployment--operasional-vps-production-docker--cloudflare)
10. [Struktur Database &amp; Lapisan Keamanan](#-struktur-database--lapisan-keamanan)
11. [Troubleshooting](#-troubleshooting)

---

## ✨ Ringkasan Sistem & Fitur Unggulan

**RedSim** adalah platform analisis keamanan web berbasis **LLM + Machine Learning + Triple RAG** yang dirancang untuk pelajar keamanan siber, analis, pentester, dan administrator sistem.

### 🛡️ Analisis Keamanan & Threat Intelligence

| Fitur                               | Route                   | Deskripsi                                                                                                                                                                                  |
| :---------------------------------- | :---------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Pemindai URL**              | `/analisis/url`       | Pemindaian URL/domain (mode biasa & intensif), enumerasi subdomain, fingerprinting tech stack, korelasi kerentanan, reputasi VirusTotal & URLScan.io, serta verifikasi kepemilikan domain. |
| **Analisis Kode & ZIP**       | `/analisis/kode`      | Pemindaian source code maupun arsip proyek untuk deteksi kerentanan OWASP Top 10, CWE, dan rekomendasi remediasi berbasis AI.                                                              |
| **CVE Intelligence (ML)**     | `/analisis/cve-intel` | Analisis kerentanan CVE berbasis data NVD dengan validasi severity otomatis dari ML Ensemble Service (Random Forest + XGBoost).                                                            |
| **Threat Hunt by CVE**        | `/threat-hunt`        | Perburuan ancaman (*threat hunting*) berbasis CVE untuk memetakan eksposur target.                                                                                                       |
| **Hub Temuan & AI Remediasi** | `/temuan`             | Sentralisasi seluruh temuan kerentanan, pelacakan status (*open/resolved*), pengumpulan *evidence* (screenshot/URL/upload), dan generator remediasi AI.                                |
| **Riwayat Scan & Ekspor PDF** | `/laporan`            | Perbandingan antar-scan, skor keamanan 0–100, *retry AI*, dan ekspor laporan profesional PDF (`laravel-dompdf`).                                                                      |

### 🎯 Red Team Lab, Simulasi & SOC Operations

| Fitur                                            | Route                | Deskripsi                                                                                                                                                                                                                                            |
| :----------------------------------------------- | :------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Simulasi Serangan**                      | `/simulasi/{scan}` | Simulasi langkah-demi-langkah (*Step Engine*) berbasis MITRE ATT&CK, HTTP Repeater bawaan, Payload Generator, dan ekspor laporan simulasi PDF.                                                                                                     |
| **Red Team Lab**                           | `/red-team-lab`    | Kalkulator skor **CVSS v3.1**, pemetaan *Attack Path*, dan referensi teknik MITRE ATT&CK.                                                                                                                                                    |
| **Insiden & Respons (SOC)**                | `/insiden`         | Manajemen insiden keamanan & remediasi dari temuan scan maupun indikasi *takeover*.                                                                                                                                                                |
| **Website Integrity & Defacement Monitor** | `/monitoring`      | Pemantauan integritas & deteksi defacement multi-halaman (auto-discover via sitemap & crawler), penyimpanan baseline, *quick check*, dan **Alert Integritas** (`/monitoring/alerts/semua`) yang berjalan otomatis lewat Laravel Scheduler. |

### 🤖 Multi-Provider AI, Triple RAG & Machine Learning

| Komponen                                          | Detail                                                                                                                                                                                                                                                                                     |
| :------------------------------------------------ | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **BYOK Multi-Provider AI** (`/profil/ai`) | Mendukung **Google Gemini**, **OpenAI**, **Anthropic Claude**, **Groq**, **NVIDIA NIM**, dan **OpenRouter** (deteksi provider otomatis via `AIProviderService`, ditambah dukungan Google & OpenAI OAuth).                                            |
| **Triple RAG (Pinecone)**                   | 1) **General Security KB** (`redsim-rag`: MITRE ATT&CK, OWASP, CISA KEV, CWE, CAPEC), 2) **NVD CVE Vector Index** (`redsim-nvd-cve`), dan 3) **RedSim Self-Knowledge** (`redsim-self-knowlage`) dengan strategi *hybrid retrieval* (semantik 70% + keyword 30%). |
| **ML Prediction Service v2.0**              | Microservice **FastAPI** (`port 5001`) menggunakan **Soft Voting Ensemble: Random Forest (w=0.40) + XGBoost (w=0.60)** yang dilatih dari **150.444 sampel NVD CVE (2022–2026) + SMOTE** untuk memvalidasi severity hasil LLM.                                         |
| **Chat AI Keamanan Siber**                  | Asisten interaktif di `/chat-ai` yang terhubung dengan konteks RAG RedSim.                                                                                                                                                                                                               |

### 🎓 Edukasi, Gamifikasi, Autentikasi & Panel Admin

- **Edukasi (`/edukasi`):** Ensiklopedia keamanan siber (dengan generator materi AI), tantangan kuis pilihan ganda & CTF-style, sistem poin, dan **Leaderboard** (`/edukasi/leaderboard`).
- **Autentikasi & Akun (`/masuk`, `/daftar`, `/otp`):** Login/verifikasi/reset password via **WhatsApp OTP** (OpenWA / Fonnte), **Google OAuth SSO**, Google **reCAPTCHA v3**, verifikasi persetujuan admin, dan `ThrottleLogin` (blokir bertingkat 2 → 5 → 15 → 30 menit).
- **Panel Admin (`/admin`):** Dashboard Admin, **Benchmark LLM vs ML** (`/admin/benchmark` + ekspor CSV), Manajemen Pengguna (`/admin/pengguna`), Konfigurasi WhatsApp (`/admin/wa-settings`), Manajemen Soal & Ensiklopedia AI, Kesehatan Sistem (`/admin/kesehatan-sistem`), dan Audit Log (`/admin/audit-log`).

---

## 🏗️ Arsitektur Sistem & Tech Stack

### Arsitektur Production (VPS Cloud + Docker + Cloudflare)

```text
Pengunjung Internet (HTTPS :443)
        │
        ▼
Cloudflare Edge (SSL/TLS 1.3 + HSTS Preload + Anti-DDoS + WAF)
        │  Cloudflare Tunnel (cloudflared — outbound terenkripsi)
        ▼
┌──────────────────────────────────────────────────────────────────────┐
│ VPS Ubuntu 24.04 LTS                                                 │
│                                                                      │
│  ┌────────────────────────────────────────────────────────────────┐  │
│  │ Docker Compose — Isolated Bridge Network (172.31.0.0/24)       │  │
│  │                                                                │  │
│  │  [redsim_prod_proxy]            [redsim_prod_app]              │  │
│  │   nginx:alpine (:8181→80) ───▶   php:8.3-fpm-alpine (:9000)    │  │
│  │   • Rate Limit (HTTP 429) FastCGI • Laravel 13 + OPcache       │  │
│  │   • 7 Security Headers           • .env mount Read-Only (:ro)  │  │
│  │   • Blokir .env/.sql/.git (404)  • CSRF (419) & ThrottleLogin  │  │
│  └──────────────────────────────────────┬─────────────────────────┘  │
│                                         │ host.docker.internal       │
│        ┌────────────────────────────────┼────────────────────┐       │
│        ▼                                ▼                    ▼       │
│  [ML Service — systemd]       [OpenWA — Docker]      [Queue & Cron]  │
│   FastAPI + Uvicorn            openwa-api (NestJS)    queue:work &   │
│   127.0.0.1:5001               127.0.0.1:2785         schedule:run   │
└────────┬─────────────────────────────────────────────────────────────┘
         │  TLS / HTTPS
         ▼
Layanan Cloud Eksternal:
• Supabase PostgreSQL (Database Utama)
• Pinecone (Triple Vector DB: General KB, NVD CVE, Self-Knowledge)
• AI Providers (Gemini / OpenAI / Anthropic / Groq / NVIDIA NIM / OpenRouter)
• VirusTotal, URLScan.io, NVD API, Google OAuth, reCAPTCHA v3
```

### Tech Stack Utama

- **Backend Web:** Laravel 13.8+, PHP 8.3+, GuzzleHTTP 7.10, Laravel Socialite 5.27, DomPDF 3.1, Smalot PDFParser 2.14.
- **Frontend:** Tailwind CSS 4.0, Vite 8.0, Blade Templates.
- **ML Microservice:** Python 3.10+, FastAPI 0.111, Uvicorn 0.30, Scikit-Learn 1.6, XGBoost 2.0+, NumPy, Pandas.
- **WhatsApp Gateway:** OpenWA v0.23.7 (NestJS + Baileys / whatsapp-web.js, Docker / Node.js 22.19+) atau Fonnte Cloud API.
- **Database & Vector Store:** PostgreSQL (Supabase) / MySQL 8+ / SQLite (dev), Pinecone Vector Database.

---

## ⚙️ Prasyarat & Instalasi Awal

### Prasyarat Minimum

- **PHP** `>= 8.3` dengan ekstensi: `pdo`, `pdo_pgsql` (atau `pdo_mysql`/`pdo_sqlite`), `mbstring`, `xml`, `gd`, `zip`, `bcmath`, `intl`, `curl`, `opcache`.
- **Composer** `2.x`
- **Node.js** `>= 20.x` (untuk Vite frontend; **Node.js `>= 22.19`** jika menjalankan OpenWA secara native tanpa Docker)
- **Python** `>= 3.10` + `python3-venv` (untuk ML Prediction Service)
- **Docker Engine** + **Docker Compose Plugin v2** (untuk OpenWA Docker & deployment container production)

### Instalasi Pertama Kali (Clone & Setup Dasar)

```bash
# 1. Clone repository
git clone https://github.com/barbarbarox/redsim.git
cd redsim/backend

# 2. Install dependensi PHP & frontend
composer install
npm install

# 3. Salin environment & generate app key
cp .env.example .env
php artisan key:generate

# 4. Jalankan migrasi database (pastikan koneksi DB di .env sudah diisi)
# Jika memakai SQLite untuk dev cepat:
touch database/database.sqlite
php artisan migrate

# 5. Build aset produksi (opsional saat dev, wajib untuk production)
npm run build
```

> **Shortcut satu perintah** dari `composer.json`: `composer run setup` akan menjalankan `composer install`, copy `.env`, `key:generate`, `migrate --force`, `npm install`, dan `npm run build` secara berurutan.

---

## 🔧 Konfigurasi `.env` Lengkap

Letakkan di `backend/.env` dan sesuaikan nilai kredensial Anda:

```env
# ===== APLIKASI =====
APP_NAME="RedSim"
APP_ENV=local                     # Ubah ke 'production' di VPS
APP_KEY=base64:...
APP_DEBUG=true                    # WAJIB 'false' di production!
APP_URL=http://localhost:8000     # Di VPS: https://redsim.my.id
APP_TIMEZONE=Asia/Jakarta

# ===== DATABASE (Pilih: pgsql Supabase / mysql / sqlite) =====
DB_CONNECTION=pgsql
DB_HOST=db.xxxx.supabase.co
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres
DB_PASSWORD=your_strong_password

# ===== SESSION, CACHE & QUEUE =====
SESSION_DRIVER=database
SESSION_LIFETIME=120
QUEUE_CONNECTION=database
CACHE_STORE=database

# ===== GOOGLE OAUTH & reCAPTCHA v3 =====
GOOGLE_CLIENT_ID=your_google_client_id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URI=https://redsim.my.id/oauth/google/callback
GOOGLE_AI_REDIRECT_URI=https://redsim.my.id/profil/ai/oauth/google/callback
OPENAI_OAUTH_CLIENT_ID=
OPENAI_OAUTH_CLIENT_SECRET=
RECAPTCHA_SITE_KEY=your_recaptcha_site_key
RECAPTCHA_SECRET_KEY=your_recaptcha_secret_key

# ===== AI PROVIDERS & PARAMETER =====
AI_MAX_TOKENS=16384
GOOGLE_GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-3.1-flash-lite
HUGGINGFACE_API_TOKEN=your_hf_token
HUGGINGFACE_MODEL=intfloat/multilingual-e5-base
MAX_SCANS_PER_DAY_FREE=10

# ===== ML PREDICTION SERVICE (FastAPI — Port 5001) =====
ML_SERVICE_URL=http://127.0.0.1:5001          # Jika Laravel di dalam Docker: http://host.docker.internal:5001
ML_SERVICE_ENABLED=true
ML_SERVICE_TIMEOUT=5

# ===== PINECONE TRIPLE RAG =====
# RAG #1 — General Security Knowledge Base
PINECONE_API_KEY=your_pinecone_api_key
PINECONE_INDEX=redsim-rag
PINECONE_ENVIRONMENT=us-east-1

# RAG #2 — NVD CVE Vector Index
PINECONE_NVD_API_KEY=your_pinecone_nvd_api_key
PINECONE_NVD_INDEX=redsim-nvd-cve

# RAG #3 — RedSim Self-Knowledge
PINECONE_REDSIM_API_KEY=your_pinecone_redsim_api_key
PINECONE_REDSIM_INDEX=redsim-self-knowlage
PINECONE_REDSIM_HOST=https://your-index-host.svc.pinecone.io
PINECONE_REDSIM_NAMESPACE=default

# Strategi & Threshold RAG
RAG_STRATEGY=hybrid
RAG_HYBRID_SEMANTIC_WEIGHT=0.7
RAG_HYBRID_KEYWORD_WEIGHT=0.3
RAG_THRESHOLD_MINIMUM=0.65
RAG_THRESHOLD_TINGGI=0.78
RAG_THRESHOLD_SEDANG=0.65
NVD_RAG_TOP_K=5
NVD_RAG_THRESHOLD_TECH=0.70
NVD_RAG_THRESHOLD=0.60

# ===== THREAT INTELLIGENCE APIS =====
NVD_API_KEY=your_nvd_api_key
VIRUSTOTAL_API_KEY=your_virustotal_api_key
URLSCAN_API_KEY=your_urlscan_api_key

# ===== WHATSAPP GATEWAY =====
# OpenWA (bisa juga dikonfigurasi langsung via Admin Panel /admin/wa-settings)
OPENWA_BASE_URL=http://127.0.0.1:2785         # Jika Laravel di dalam Docker: http://host.docker.internal:2785
OPENWA_API_KEY=your_openwa_api_key
OPENWA_SESSION_ID=redsim
OPENWA_SENDER_NUMBER=628xxxxxxxxxx

# Alternatif Cloud: Fonnte
FONNTE_TOKEN=your_fonnte_token
```

---

## 💻 Command Lengkap Menjalankan Sistem (Local Development)

Untuk menjalankan seluruh ekosistem RedSim secara penuh di komputer lokal, buka **4 terminal terpisah** (masing-masing untuk satu subsistem):

### Terminal 1 — Laravel Web Server, Queue Worker, Logs & Vite (Wajib)

```bash
cd backend
composer run dev
```

Perintah `composer run dev` otomatis menjalankan 4 proses paralel via `concurrently`:

- `php artisan serve` → Web server di `http://127.0.0.1:8000`
- `php artisan queue:listen --tries=1 --timeout=0` → Memproses job scan AI/URL/Kode/Monitoring secara asinkron
- `php artisan pail --timeout=0` → Live log viewer
- `npm run dev` → Vite HMR untuk Tailwind CSS & JS

*(Jika ingin menjalankan satu per satu secara manual tanpa `composer run dev`)*:

```bash
php artisan serve --host=127.0.0.1 --port=8000
php artisan queue:work --tries=3 --timeout=300
npm run dev
```

### Terminal 2 — Laravel Scheduler (Untuk Website Integrity Monitoring)

```bash
cd backend
php artisan schedule:work
```

Menjalankan jadwal otomatis dari `routes/console.php`:

- `monitor:dispatch` → setiap menit (menjadwalkan cek defacement untuk monitor yang jatuh tempo)
- `monitor:cleanup` → setiap hari pukul `03:00` (membersihkan baseline & screenshot usang)

*(Untuk mengetes dispatch monitoring secara manual satu kali)*:

```bash
php artisan monitor:dispatch
php artisan monitor:cleanup
```

### Terminal 3 — ML Prediction Service (FastAPI Ensemble, Port `5001`)

```bash
cd backend
bash ml_service/run.sh
```

Service akan aktif di `http://127.0.0.1:5001` (Swagger docs: `http://127.0.0.1:5001/docs`).

### Terminal 4 — WhatsApp Gateway OpenWA (Port `2785`)

```bash
# Cara 1 (Direkomendasikan — via Docker Compose)
cd openwa
docker compose up -d

# Cara 2 (Native Node.js >= 22.19 tanpa Docker)
cd openwa
npm install
npm run dev
```

Dashboard & API OpenWA aktif di `http://127.0.0.1:2785`.

### Menjalankan Pengujian Otomatis (PHPUnit)

```bash
cd backend
composer run test
# atau
php artisan test
```

---

## 🧠 Setup & Menjalankan ML Prediction Service (FastAPI)

Microservice ML berada di `backend/ml_service/` menggunakan **Dual-Model Soft Voting Ensemble**:

- **Random Forest** (`models/random_forest_model.pkl`, bobot `0.40`, Macro F1 `0.9320`)
- **XGBoost** (`models/xgboost_model.pkl`, bobot `0.60`, Macro F1 `0.9595`)

### Menjalankan Secara Manual (Virtual Environment)

```bash
cd backend/ml_service

# 1. Buat dan aktifkan virtual environment
python3 -m venv .venv
source .venv/bin/activate

# 2. Install dependensi Python
pip install -r requirements.txt

# 3. Jalankan server FastAPI
# Development (dengan auto-reload):
uvicorn main:app --host 127.0.0.1 --port 5001 --reload

# Production:
uvicorn main:app --host 127.0.0.1 --port 5001 --workers 1 --log-level info
```

### Endpoint & Verifikasi ML Service

```bash
# Cek status kesehatan kedua model (RF & XGBoost)
curl -s http://127.0.0.1:5001/health

# Lihat info detail bobot ensemble & fitur
curl -s http://127.0.0.1:5001/info
curl -s http://127.0.0.1:5001/models

# Uji prediksi contoh via cURL
curl -s -X POST http://127.0.0.1:5001/predict \
  -H "Content-Type: application/json" \
  -d '{
    "tipe": "injeksi",
    "tingkat_keparahan": "tinggi",
    "cwe_id": "CWE-89",
    "cve_id": "CVE-2024-1234",
    "deskripsi": "SQL Injection pada parameter pencarian tanpa prepared statement"
  }'

# Uji unit ensemble & retraining model (jika dataset diperbarui)
source .venv/bin/activate
python test_ensemble.py
python trainer.py
```

### Menjalankan ML Service sebagai `systemd` Service di VPS

File unit sudah tersedia di `backend/ml_service/redsim-ml.service`:

```bash
sudo cp /var/www/redsim/ml_service/redsim-ml.service /etc/systemd/system/redsim-ml.service
sudo systemctl daemon-reload
sudo systemctl enable --now redsim-ml

# Cek status, restart, dan pantau log real-time
sudo systemctl status redsim-ml
sudo systemctl restart redsim-ml
sudo journalctl -u redsim-ml -f
```

---

## 📱 Setup & Menjalankan WhatsApp Gateway (OpenWA & Fonnte)

RedSim menggunakan **OpenWA v0.23.7** (folder `../openwa/`) untuk OTP login, verifikasi akun, reset password, dan notifikasi alert monitoring.

### Opsi 1 — Menjalankan OpenWA via Docker Compose (Direkomendasikan)

`openwa/docker-compose.yml` sudah dilengkapi container hardening (`read_only: true`, `no-new-privileges`, `mem_limit: 2g`, `pids_limit: 2048`, serta `docker-socket-proxy`) dan membundel dashboard SPA langsung pada port `2785`.

```bash
cd openwa

# 1. Jalankan container OpenWA di background
docker compose up -d

# 2. Cek status container & healthcheck
docker ps --filter "name=openwa"
curl -s http://127.0.0.1:2785/api/health/ready

# 3. Ambil API Key yang otomatis digenerate oleh OpenWA
docker exec openwa-api cat /app/data/.api-key

# 4. Pantau log real-time
docker logs -f openwa-api

# 5. Menghentikan / restart OpenWA
docker compose restart
docker compose down
```

### Opsi 2 — Menjalankan OpenWA secara Native (Node.js `>= 22.19`)

```bash
cd openwa
npm install

# Development (API + Dashboard watch mode):
npm run dev

# Production build & start:
npm run build:all
npm run start:prod
```

### Setup Cepat OpenWA ke VPS Otomatis

Dari root direktori proyek (`projectAI/`), jalankan:

```bash
bash setup_vps_openwa.sh
```

Script otomatis menyinkronkan folder `openwa/` ke `/var/www/openwa`, menjalankan `docker compose up -d`, membaca API key dari container `openwa-api`, lalu menyimpannya ke tabel `app_settings` RedSim.

### Pairing QR Code & Sinkronisasi ke RedSim

1. Buka halaman Admin RedSim: `https://redsim.my.id/admin/wa-settings` *(atau dashboard OpenWA langsung di `http://127.0.0.1:2785`, gunakan SSH tunnel `ssh -p 20197 -L 2785:127.0.0.1:2785 root@103.119.237.37` jika dari remote)*.
2. Masukkan **Base URL** (`http://127.0.0.1:2785` atau `http://host.docker.internal:2785` bila Laravel berjalan di dalam Docker), **API Key**, dan **Session ID** (`redsim` atau `default`).
3. Klik **Start Session**, scan **QR Code** dari WhatsApp HP (*Linked Devices → Link a Device*), tunggu status `CONNECTED`.
4. Uji kirim pesan lewat tombol **Test Koneksi** di `/admin/wa-settings` atau via `curl`:
   ```bash
   curl -X POST http://127.0.0.1:2785/api/sessions/redsim/messages/send-text \
     -H "X-Api-Key: API_KEY_ANDA" \
     -H "Content-Type: application/json" \
     -d '{"chatId": "628123456789@c.us", "text": "Tes koneksi dari RedSim"}'
   ```

### Opsi 3 — Alternatif Cloud Gateway: Fonnte

Jika tidak ingin self-host OpenWA, daftar di [fonnte.com](https://fonnte.com), scan QR device, lalu isi `FONNTE_TOKEN` di `backend/.env` dan pilih provider **Fonnte** di `/admin/wa-settings`.

---

## 📚 Command Ingestion Triple RAG & Utilitas Artisan

Seluruh perintah Artisan kustom yang tersedia di `backend/app/Console/Commands/`:

```bash
cd backend

# 1. Ingestion Knowledge Base (RAG #1: General Security KB)
php artisan redsim:ingest                          # Ingest seluruh sumber
php artisan redsim:ingest --source=cisa-kev        # Sumber spesifik: cisa-kev | attck | cwe | capec | owasp-cheatsheet | nvd-cve

# 2. Ingestion NVD CVE ke Pinecone (RAG #2)
php artisan nvd:ingest                             # Ambil langsung dari NVD API
php artisan nvd:ingest-local                       # Ingest dari dataset NVD lokal
# Alternatif pipeline Python (di backend/ml_service/):
# python download_nvd_2026.py && python create_nvd_index.py && python ingest_nvd_to_pinecone.py

# 3. Ingestion Dokumentasi Internal RedSim (RAG #3: Self-Knowledge)
php artisan redsim:ingest-docs

# 4. Ingestion Dataset dari HuggingFace
php artisan ingest:hf <nama_dataset> --limit=100 --batch=10

# 5. Ekspor & Impor Snapshot Database (JSON)
php artisan db:export-json
php artisan db:import-json

# 6. Website Monitoring Manual
php artisan monitor:dispatch
php artisan monitor:cleanup
```

*(Jika Laravel berjalan di dalam container Docker production, tambahkan prefix `docker exec redsim_prod_app` di depan setiap perintah `php artisan ...`.)*

---

## 🚀 Deployment & Operasional VPS Production (Docker + Cloudflare)

### 1. Deploy Kode dari Lokal ke VPS (Otomatis)

Dari root proyek (`projectAI/`), gunakan `deploy.sh` yang otomatis melakukan `npm run build`, `rsync` ke `/var/www/redsim`, `composer install --no-dev`, sinkronisasi `.env`, `php artisan migrate --force`, cache ulang, sinkronisasi OpenWA, fix permission, dan restart worker/ML:

```bash
bash deploy.sh
```

*(Untuk instalasi VPS Ubuntu baru dari nol, tersedia juga `setup-ubuntu-server.sh` dan `setup-ubuntu-supabase.sh` di folder `backend/`.)*

### 2. Mengelola Container Production RedSim (`/root/redsim-docker`)

Produksi `https://redsim.my.id` berjalan di atas **Docker Compose** (port host `8181`) yang menerima trafik dari **Cloudflare Tunnel**:

```bash
cd /root/redsim-docker

# Jalankan / rebuild / restart container
docker compose up -d
docker compose build --no-cache && docker compose up -d
docker compose restart

# Cek status, penggunaan CPU/RAM, dan log real-time
docker ps
docker stats --no-stream
docker logs -f redsim_prod_proxy       # Access & error log Nginx (rate limit 429, blokir 404)
docker logs -f redsim_prod_app         # Log PHP-FPM

# Jalankan perintah Artisan di dalam container PHP
docker exec redsim_prod_app php artisan migrate --force
docker exec redsim_prod_app php artisan optimize:clear
docker exec redsim_prod_app php artisan config:cache
docker exec redsim_prod_app php artisan route:cache
docker exec redsim_prod_app php artisan view:cache

# Bersihkan build cache Docker jika disk mulai penuh
docker system prune -f && docker builder prune -af
```

### 3. Mengelola Cloudflare Tunnel (`cloudflared`)

```bash
# Cek target tunnel (harus mengarah ke http://localhost:8181)
grep -E "(hostname|service):" /etc/cloudflared/config.yml

# Cek status & restart tunnel
systemctl status cloudflared
systemctl restart cloudflared
journalctl -u cloudflared -n 50
```

### 4. Queue Worker & Cron Scheduler di Production

Pastikan **Queue Worker** (Supervisor / systemd) dan **Cron Scheduler** selalu aktif agar scan AI dan monitoring website berjalan otomatis:

```bash
# Cek / restart worker di Supervisor
sudo supervisorctl status
sudo supervisorctl restart all

# Pastikan crontab scheduler terpasang (crontab -e):
# * * * * * docker exec redsim_prod_app php artisan schedule:run >> /dev/null 2>&1
# (atau jika memakai PHP host: * * * * * cd /var/www/redsim && php artisan schedule:run >> /dev/null 2>&1)
```

### 5. Quick Health Check Semua Layanan VPS (Satu Blok)

Salin-tempel di terminal SSH VPS untuk mengecek seluruh subsistem sekaligus:

```bash
echo "=== 1. Docker Containers (RedSim & OpenWA) ==="
docker ps --format "table {{.Names}}\t{{.Image}}\t{{.Status}}\t{{.Ports}}"

echo "=== 2. Resource Container ==="
docker stats --no-stream --format "table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}\t{{.MemPerc}}"

echo "=== 3. Cloudflare Tunnel & ML Service ==="
systemctl is-active cloudflared redsim-ml

echo "=== 4. Endpoint Health Checks ==="
echo -n "Docker Web (:8181)  : "; curl -s -o /dev/null -w "HTTP %{http_code}\n" http://127.0.0.1:8181
echo -n "ML Service (:5001)  : "; curl -s http://127.0.0.1:5001/health; echo ""
echo -n "OpenWA     (:2785)  : "; curl -s -o /dev/null -w "HTTP %{http_code}\n" http://127.0.0.1:2785/api/health/ready
echo -n "Public Web (HTTPS)  : "; curl -s -o /dev/null -w "HTTP %{http_code}\n" https://redsim.my.id

echo "=== 5. Disk & Memory Host ==="
df -h / && free -h
```

---

## 🗄️ Struktur Database & Lapisan Keamanan

### Tabel Utama Database

| Kelompok                           | Tabel                                                                                                                          |
| :--------------------------------- | :----------------------------------------------------------------------------------------------------------------------------- |
| **Autentikasi & Pengaturan** | `users`, `sessions`, `password_resets_wa`, `user_ai_configs`, `app_settings`, `audit_logs`                         |
| **Scan, Temuan & Bukti**     | `scans`, `temuan`, `temuan_evidence`, `domain_verifications`, `asset_subdomains`, `simulasi_serangan`, `insiden` |
| **Website Monitoring**       | `website_monitors`, `website_baselines`, `website_integrity_alerts`                                                      |
| **Edukasi & RAG**            | `tantangan`, `poin_users`, `ensiklopedia_materi`, `knowledge_chunks`, `jobs`, `cache`                              |

### Lapisan Keamanan (*Defense-in-Depth*) yang Aktif

1. **Cloudflare Edge & Tunnel:** TLS 1.3, HSTS Preload (`max-age=31536000; includeSubDomains; preload`), Anti-DDoS, penyembunyian IP origin VPS tanpa membuka port 443 langsung.
2. **Nginx Reverse Proxy (Docker):** Rate limiting (`login_limit` 5 req/mnt & `api_limit` 30 req/mnt → `HTTP 429`), 7 OWASP Security Headers (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, dll.), `server_tokens off`, serta blokir file sensitif (`.env`, `.git`, `.sql`, `.log`, `.sh`, `.bak`, `.conf` → `HTTP 404`).
3. **Isolasi Kontainer Docker:** Bridge network privat (`172.31.0.0/24`), mount `.env` **Read-Only (`:ro`)**, batas memori keras (`mem_limit`), serta `restart: unless-stopped`.
4. **Aplikasi Laravel 13:** Proteksi CSRF (`HTTP 419`), `ThrottleLogin` (blokir bertingkat 2 → 5 → 15 → 30 menit dengan penyimpanan timestamp aman untuk Laravel 13), `SecurityHeaders` (termasuk `Content-Security-Policy-Report-Only`), `SSRFProtectionService` untuk pemindaian URL, `scan.owner` (otorisasi berbasis UUID), Google reCAPTCHA v3, dan cookie sesi berbendera `HttpOnly; Secure; SameSite=Lax`.

---

## ❓ Troubleshooting

### 1. Error `tempnam(): file created in the system's temporary directory` di Docker

Izin tulis folder `storage/` atau `bootstrap/cache/` belum terbuka untuk user PHP-FPM container:

```bash
mkdir -p /var/www/redsim/storage/framework/{cache/data,sessions,views} /var/www/redsim/storage/logs /var/www/redsim/bootstrap/cache
chmod -R 775 /var/www/redsim/storage /var/www/redsim/bootstrap/cache
chmod -R 777 /var/www/redsim/storage/framework/views /var/www/redsim/storage/framework/cache
docker exec redsim_prod_app php artisan optimize:clear
```

### 2. Scan AI stuck di status `pending` / tidak berjalan

Pastikan Queue Worker sedang berjalan:

```bash
php artisan queue:work --tries=3 --timeout=300
php artisan queue:failed       # Cek job gagal
php artisan queue:retry all    # Ulangi semua job gagal
```

### 3. ML Service gagal terhubung dari dalam container Docker

- Pastikan `redsim-ml` aktif di host: `systemctl status redsim-ml` dan `curl http://127.0.0.1:5001/health`.
- Jika Laravel berjalan di dalam Docker, pastikan di `backend/.env` diset:
  ```env
  ML_SERVICE_URL=http://host.docker.internal:5001
  ```

  lalu jalankan `docker exec redsim_prod_app php artisan config:clear`.

### 4. OpenWA disconnect atau QR Code tidak muncul

```bash
# Cek log container OpenWA
docker logs openwa-api --tail 100

# Pastikan API Key cocok antara OpenWA & RedSim
docker exec openwa-api cat /app/data/.api-key
curl -H "X-Api-Key: API_KEY_ANDA" http://127.0.0.1:2785/api/sessions

# Restart container OpenWA jika sesi hang
cd /var/www/openwa && docker compose restart
```

> Jika Laravel berjalan di dalam Docker dan memanggil OpenWA di host, gunakan `http://host.docker.internal:2785` (dan pastikan OpenWA bisa dijangkau dari bridge Docker atau hubungkan ke network Docker bersama).

### 5. Koneksi Pinecone Triple RAG bermasalah

```bash
php artisan tinker --execute='dump(app(\App\Services\PineconeService::class)->testConnection());'
```

### 6. Disk VPS hampir penuh setelah build Docker

```bash
docker system prune -f
docker builder prune -af
df -h /
```

---

## 📝 Lisensi

Proyek ini dilisensikan di bawah [MIT License](https://opensource.org/licenses/MIT).
