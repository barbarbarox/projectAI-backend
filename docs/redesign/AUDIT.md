# Audit Redesign RedSim — Fase 0

**Tanggal:** 16 November 2026  
**Status:** Fase 0 selesai — belum ada kode yang diubah

---

## 1. Stack & Teknologi

| Aspek | Nilai |
|---|---|
| **Framework backend** | Laravel (PHP) |
| **Templating** | Blade PHP |
| **CSS framework** | Tailwind CSS v4 (via `@tailwindcss/vite`) |
| **Build tool** | Vite 8 + `laravel-vite-plugin` |
| **Font saat ini** | Inter (sans), JetBrains Mono (mono) — via Google Fonts CDN |
| **Font target** | IBM Plex Sans + IBM Plex Mono — via paket lokal / bunny fonts |
| **Ikon** | SVG inline (custom, belum pakai pustaka terpadu) |
| **Grafik** | Belum terdeteksi pustaka grafik terpadu (hanya custom SVG/inline) |
| **JavaScript** | Alpine.js v3 (via CDN), GSAP 3.12.2 (via CDN) |
| **Render Markdown** | marked.js + DOMPurify (via CDN) |
| **Syntax highlight** | highlight.js (via CDN) |
| **State/Auth** | Laravel session auth, `Auth::user()`, middleware `auth`, `cek.admin` |
| **Interaktivitas UI** | Alpine.js (`x-data`, `x-show`, `@click`) |

---

## 2. Inventaris Halaman

### Halaman User (setelah login)

| Halaman | View file | Route name | Status audit |
|---|---|---|---|
| Beranda | `dashboard.blade.php` | `dashboard` | ✅ dicatat |
| Pemindai URL | `analisis/url.blade.php` | `analisis.url` | ✅ dicatat |
| Pemindai URL — Progres | `analisis/status.blade.php` | `analisis.status` | ✅ dicatat |
| Pemindai URL — Hasil | `analisis/hasil-url.blade.php` | `analisis.url.hasil` | ✅ dicatat |
| Verifikasi Domain | `analisis/verifikasi-domain.blade.php` | `analisis.url.verifikasi` | ✅ dicatat |
| Pilih Metode Verifikasi | `analisis/pilih-metode-verifikasi.blade.php` | `analisis.url.pilih-metode-verifikasi` | ✅ dicatat |
| CVE Intelligence (ML) | `analisis/cve-intel.blade.php` | `analisis.cve-intel` | ✅ dicatat |
| Threat Hunt (ASM) | `analisis/threat-hunt/index.blade.php` | `threat-hunt.index` | ✅ dicatat |
| Grup Aset (ASM) — Daftar | `analisis/asset-groups/index.blade.php` | `asset-groups.index` | ✅ dicatat |
| Grup Aset — Buat | `analisis/asset-groups/create.blade.php` | `asset-groups.create` | ✅ dicatat |
| Grup Aset — Detail | `analisis/asset-groups/show.blade.php` | `asset-groups.show` | ✅ dicatat |
| Analisis Kode | `analisis/kode.blade.php` | `analisis.kode` | ✅ dicatat |
| Riwayat Scan | `laporan/index.blade.php` | `laporan.index` | ✅ dicatat |
| Laporan Detail | `laporan/detail.blade.php` | `laporan.detail` | ✅ dicatat |
| Laporan Bandingkan | `laporan/bandingkan.blade.php` | `laporan.bandingkan` | ✅ dicatat |
| Semua Temuan | `laporan/all-findings.blade.php` | — | ✅ dicatat |
| Hub Temuan | `(belum terpisah, merge dengan laporan)` | `temuan.index` | ✅ dicatat |
| Insiden & Respons — Daftar | `insiden/index.blade.php` | `insiden.index` | ✅ dicatat |
| Insiden — Buat | `insiden/create.blade.php` | `insiden.create` | ✅ dicatat |
| Insiden — Detail | `insiden/show.blade.php` | `insiden.show` | ✅ dicatat |
| Red Team Lab | `red-team-lab/index.blade.php` | `red-team-lab` | ✅ dicatat |
| Simulasi Serangan | `simulasi/index.blade.php` | — | ✅ dicatat |
| Simulasi Detail | `simulasi/show.blade.php` | — | ✅ dicatat |
| Monitor Aktif | `monitoring/index.blade.php` | `monitoring.index` | ✅ dicatat |
| Monitor Buat | `monitoring/create.blade.php` | `monitoring.create` | ✅ dicatat |
| Monitor Detail | `monitoring/show.blade.php` | `monitoring.show` | ✅ dicatat |
| Alert Integritas | `monitoring/alerts.blade.php` | `monitoring.alerts` | ✅ dicatat |
| Alert Detail | `monitoring/alert-detail.blade.php` | — | ✅ dicatat |
| Hub Edukasi | `edukasi/index.blade.php` | `edukasi.index` | ✅ dicatat |
| Edukasi Tantangan | `edukasi/tantangan.blade.php` | — | ✅ dicatat |
| Edukasi Tantangan Detail | `edukasi/tantangan-detail.blade.php` | — | ✅ dicatat |
| Ensiklopedia | `edukasi/ensiklopedia.blade.php` | — | ✅ dicatat |
| Leaderboard | `edukasi/leaderboard.blade.php` | — | ✅ dicatat |
| Model AI | `profile/ai-config.blade.php` | `profile.ai-config` | ✅ dicatat |
| Edit Profil | `profile/edit.blade.php` | `profile.edit` | ✅ dicatat |
| Chat AI | `chat-ai.blade.php` | — | ✅ dicatat |

### Halaman Admin (setelah login, role admin)

| Halaman | View file | Route name | Status audit |
|---|---|---|---|
| Dashboard Admin | `admin/index.blade.php` | `admin.index` | ✅ dicatat |
| Benchmark | `benchmark/index.blade.php` | `admin.benchmark` | ✅ dicatat |
| Manajemen Pengguna | `admin/users/index.blade.php` | `admin.users` | ✅ dicatat |
| Konfigurasi AI | `admin/ai-config.blade.php` | `admin.ai-config` | ✅ dicatat |
| WhatsApp | `admin/wa-settings.blade.php` | `admin.wa-settings` | ✅ dicatat |
| Soal Edukasi | `admin/tantangan/index.blade.php` | `admin.tantangan.index` | ✅ dicatat |
| Soal — Buat | `admin/tantangan/create.blade.php` | — | ✅ dicatat |
| Soal — Edit | `admin/tantangan/edit.blade.php` | — | ✅ dicatat |
| Kesehatan Sistem | `admin/kesehatan.blade.php` | `admin.kesehatan` | ✅ dicatat |
| Audit Log | `admin/audit-log.blade.php` | `admin.audit-log` | ✅ dicatat |
| Chat Test (dev) | `admin/chat-test.blade.php` | — | ✅ dicatat |

### Komponen Bersama (views/components)

| Komponen | File | Masalah |
|---|---|---|
| BranchedMenu (sidebar nav) | `branched-menu.blade.php` | Badge multiwarna (bg-blue, bg-indigo, bg-amber, bg-emerald, bg-red), garis konektor pohon, nama grup tidak sesuai rule baru |
| Finding Card | `finding-card.blade.php` | Perlu audit gaya |
| Severity Badge | `severity-badge.blade.php` | Perlu migrasi ke token baru |
| Security Gauge | `security-gauge.blade.php` | Perlu audit |
| RAG Source Info | `rag-source-info.blade.php` | Perlu audit |
| ML Ensemble Badge | `ml-ensemble-badge.blade.php` | Perlu audit |
| Defacement Alert | `defacement-alert.blade.php` | Perlu audit |
| Attack Timeline | `attack-timeline.blade.php` | Perlu audit |
| Login Portal Audit | `login-portal-audit.blade.php` | Perlu audit |
| Tech Stack Badges | `tech-stack-badges.blade.php` | Perlu audit |
| Subdomain Discovery | `subdomain-discovery.blade.php` | Perlu audit |
| AI Options | `ai-options.blade.php` | Perlu audit |
| Feature Help Modal | `feature-help-modal.blade.php` | Perlu audit |

### Layout Bersama

| File | Masalah |
|---|---|
| `layouts/app.blade.php` | Latar `#0a0a0a` hardcode di `style=""`, warna sidebar `#111111`, topbar `rgba(10,10,10,.9)`, font Inter via CDN, badge AI pakai cyan/emerald, banyak inline style hardcode, tidak pakai token `--rs-*` |
| `resources/css/app.css` | Palet lama: `--color-bg-utama: #020609`, `--color-bg-kartu: #0f172a`, `--color-bg-sidebar: #080c18`, cyan/blue vars, gradien dekoratif di `.btn-security`, `.btn-ai`, uppercase+tracking di `.badge-ai`, `.badge-security` |
| `resources/js/app.js` | Perlu audit |

---

## 3. Inventaris Warna Lama & Anti-Pola

### Warna yang Harus Dihapus

| Warna/Token Lama | Lokasi utama | Jumlah kemunculan |
|---|---|---|
| `#020609` (slate-950) | `app.css` `--color-bg-utama` | 1 definisi, banyak pakai |
| `#0f172a` (slate-900) | `app.css` `--color-bg-kartu` | 1 definisi, banyak pakai |
| `#080c18` (sidebar gelap navy) | `app.css` `--color-bg-sidebar` | 1 definisi, banyak pakai |
| `#1e293b` (slate-800) | `app.css` `--color-border-dim` | 1 definisi, banyak pakai |
| `--color-cyan-aksen: #06b6d4` | `app.css`, 27 file blade | Banyak |
| `--color-cyan-hover: #22d3ee` | `app.css` | Banyak |
| `--color-blue-aksen: #3b82f6` | `app.css`, blade | Banyak |
| `--color-ai-glow: rgba(6,182,212,.28)` | `app.css` | Banyak |
| `font-family: Inter` | `app.css`, `app.blade.php` | Semua halaman |
| `JetBrains Mono` | `app.css`, `app.blade.php` | Semua halaman |

### Anti-Pola yang Ditemukan

| Anti-pola | Jumlah file terkena | Prioritas |
|---|---|---|
| Warna hardcode navy/biru di blade | 17 file | 🔴 Tinggi |
| Inline `style=""` dengan hex | 37 file (703 baris) | 🔴 Tinggi |
| Gradien dekoratif (`linear-gradient`) | 34 file | 🔴 Tinggi |
| `uppercase tracking-` (ALL-CAPS) | 24 file | 🟡 Sedang |
| Badge multiwarna di sidebar | 1 file (branched-menu) | 🟡 Sedang |
| Font CDN (Google Fonts) | Layout utama | 🟡 Sedang |
| Cyan/biru sebagai aksen AI | 27 file | 🔴 Tinggi |
| Hover-lift di kartu (`translateY(-2px)`) | `app.css` | 🟡 Sedang |
| Bayangan glow di banyak elemen | `app.css`, blade | 🟡 Sedang |
| Tagline "AI Security Platform" di sidebar | `branched-menu.blade.php` | 🟢 Rendah |
| Tombol Edit Profil & Keluar selalu terlihat di sidebar | `app.blade.php` | 🟡 Sedang |
| Judul halaman diulang di topbar | `app.blade.php` | 🟡 Sedang |
| `AI Aktif` indikator emerald (bukan token) | `app.blade.php` | 🟡 Sedang |
| Nama pengguna ALL-CAPS potensi | `app.blade.php` (`strtoupper`) | 🟡 Sedang |

---

## 4. Risiko

| Risiko | Tingkat | Mitigasi |
|---|---|---|
| Inline `style=""` masif → susah diuji | Tinggi | Migrasi bertahap per file, test tiap halaman |
| Alpine.js dipakai di banyak tempat → jangan rusak interaksi | Tinggi | Jaga `x-data`, `x-show`, `@click` tidak berubah |
| Font ganti (Inter → IBM Plex Sans) → perlu test layout | Sedang | Tambah font lokal, pertahankan fallback |
| CDN dependency (Alpine, GSAP, hljs) → tetap fungsional | Sedang | Tidak ubah CDN dulu, fokus gaya saja |
| Komponen `branched-menu.blade.php` kompleks | Sedang | Refaktor badge dan gaya, jangan ubah logika PHP/JS |
| `app.css` pakai Tailwind v4 `@theme` | Rendah | Token baru harus compatible dengan v4 syntax |

---

## 5. Urutan Pengerjaan (Prioritas)

### Fase 1 — Token & Fondasi
1. Buat `resources/css/tokens.css` dengan semua `--rs-*` token
2. Update `app.css`: hapus palet lama `@theme`, impor token, update font ke IBM Plex
3. Update `app.blade.php`: hilangkan inline style hardcode, pakai token
4. Update `branched-menu.blade.php`: hapus badge multiwarna, pakai token

### Fase 2 — Komponen Primitif
Prioritas: `severity-badge`, `finding-card`, `rag-source-info`, `security-gauge`, semua komponen lain

### Fase 3 — App Shell
Layout utama, sidebar, topbar, header halaman

### Fase 4 — Halaman User (urutan dari workflow)
1. Beranda (`dashboard.blade.php`)
2. Pemindai URL + Status + Hasil
3. Riwayat Scan, Hub Temuan
4. Analisis Kode, CVE Intelligence
5. Model AI, Monitor Aktif, Alert Integritas
6. Threat Hunt, Grup Aset, Insiden & Respons
7. Red Team Lab, Hub Edukasi, Leaderboard, Edit Profil

### Fase 5 — Area Admin
Semua halaman `admin/`, `benchmark/`

### Fase 6 — QA & Pembersihan
Scan sisa warna hardcode, lint, uji responsif, uji aksesibilitas

---

## 6. Catatan Teknis

- **Tailwind v4** memakai `@theme { }` bukan `tailwind.config.js`. Token CSS harus compatible.
- **Alpine.js** dipakai untuk sidebar toggle, menu nav, flash message, dan interaksi halaman. Jaga semua `x-data` dan `x-ref`.
- **Tidak ada perubahan backend**: semua endpoint, nama field, logika bisnis, dan route tetap.
- **Landing page & auth** tidak termasuk scope (kecuali `layouts/app.blade.php` yang dipakai semua halaman protected).
- **Komponen `chat-widget`** sudah dipanggil di layout; gaya chat perlu dimigrasi ke token.

