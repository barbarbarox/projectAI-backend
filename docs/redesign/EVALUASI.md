# Evaluasi Desain UI/UX RedSim (Area Setelah Login — User & Admin)

**Tanggal Evaluasi:** 29 November 2026  
**Ruang Lingkup:** Seluruh halaman setelah login (User & Admin), App Shell (`layouts/app.blade.php`, `branched-menu.blade.php`), komponen bersama (`components/*.blade.php`), dan stylesheet (`resources/css/tokens.css`, `resources/css/app.css`, `public/css/branched-menu.css`).  
**Breakpoint Uji:** `390px` (Ponsel), `768px` (Tablet), `1440px` (Desktop).  
**Status Kode:** Belum ada kode aplikasi yang diubah pada tahap evaluasi ini.

---

## 1. Ringkasan Eksekutif

Dari hasil penelusuran menyeluruh terhadap **81 file Blade post-login** dan **3 file CSS inti**, ditemukan **5 kelompok masalah utama**:

1. **Warna Data Menyesatkan & Tidak Terpusat (P0):**
   - Kondisi sistem yang **baik/aktif/terhubung** ditampilkan dengan warna **merah** di beberapa halaman utama: contohnya pill **"AI aktif"** di `analisis/url.blade.php` (baris 37–42) dan badge **"Terhubung"** di `profile/ai-config.blade.php` (baris 29–36) memakai `--rs-red-tint` dan titik `--rs-red-500`.
   - Kartu metrik dengan nilai **0 (aman/tidak ada masalah)** tetap diwarnai merah-bahaya atau kuning-peringatan hanya karena nama kategorinya:
     - `"0 Kritis & Tinggi"` di `laporan/all-findings.blade.php` (baris 34–45) tampil merah menyala.
     - `"0 Belum Ditangani"` di `laporan/all-findings.blade.php` (baris 48–57) tampil kuning.
     - `"0 Gagal"` di `laporan/index.blade.php` (baris 64) tampil merah `--rs-danger`.
     - `"0 Target Berisiko"` di `analisis/asset-groups/index.blade.php` (baris 54–65) tampil merah dengan border merah.
   - Belum ada **satu sumber kebenaran (single utility)** untuk warna data. Ambang skor keamanan berbeda-beda antar halaman: `dashboard.blade.php` dan `laporan/index.blade.php` memakai 5 pita (`90/75/50/25`), sedangkan `analisis/hasil-url.blade.php` memakai 3 pita (`70/50` di kartu utama dan `70/40` di kartu header & breakdown), serta `analisis/asset-groups/index.blade.php` memakai `70/50` dengan class Tailwind `text-emerald-400` / `text-amber-400` / `text-red-400`.
   - Angka skor di tabel dan kartu KPI (`dashboard.blade.php`, `laporan/index.blade.php`, `analisis/hasil-url.blade.php`, `analisis/asset-groups/index.blade.php`) hanya menampilkan warna pada angka tanpa didampingi **ikon + kata penilaian** (*Sangat baik*, *Baik*, *Perlu perhatian*, *Berisiko*, *Kritis*).

2. **Dominasi Warna Merah yang Berlebihan — 1.146 Kemunculan (P0/P1):**
   - Ditemukan **1.146 pemakaian token/kelas merah** di 81 file post-login (melampaui batas target aksen ≤ 3–5% layar / maksimal 2–3 titik merah per layar).
   - Penyumbang merah terbesar: `insiden/index.blade.php` (92 titik merah, termasuk banner hero bergradien merah penuh dan radar dekoratif merah), `analisis/hasil-url.blade.php` (84), `analisis/url.blade.php` (52), `analisis/threat-hunt/index.blade.php` (47), `profile/edit.blade.php` (41), `profile/ai-config.blade.php` (39), `analisis/cve-intel.blade.php` (38), `red-team-lab/index.blade.php` (35), dan `admin/wa-settings.blade.php` (32).
   - Di level komponen global (`app.css` & `branched-menu.css`), merah dipakai pada latar item navigasi aktif (`background: var(--rs-red-tint)` + ikon merah), latar kartu pilihan aktif (`.rs-choice-card.selected`), chip filter aktif (`.rs-filter-chip.active`), garis bawah tab aktif (`.rs-tab.active`), bullet list markdown, inline code markdown, hingga nomor langkah `01`/`02` dan ikon tanda tanya `?`.

3. **Dropdown, `<select>`, Combobox & Popover Belum Standar di Kedua Tema (P0/P1):**
   - Terdapat **47 elemen `<select>` di 26 file Blade** yang belum memiliki aturan `color-scheme` dinamis dan gaya `<option>` eksplisit (`background: var(--rs-surface-3); color: var(--rs-text)`), serta beberapa `<select>` di `analisis/cve-intel.blade.php` memakai `bg-black text-white` hardcode.
   - Pemilih model AI (`components/ai-options.blade.php`, `analisis/url.blade.php`, `profile/ai-config.blade.php`, `chat-ai.blade.php`, `chat-widget.blade.php`) dapat memuat > 8 model dari berbagai provider namun masih memakai `<select>` biasa tanpa pencarian (combobox), tanpa tanda centang item terpilih, dan tanpa adaptasi bottom-sheet pada ponsel (`< 768px`).
   - Dropdown profil pengguna di footer sidebar (`layouts/app.blade.php`) terkurung di dalam kontainer sidebar dan belum mendukung navigasi keyboard lengkap (`ArrowUp`/`ArrowDown`/`Esc` dengan pengembalian fokus).

4. **Belum Ada Toggle Mode Gelap / Terang & Kesiapan Palet Terang (P0):**
   - `layouts/app.blade.php` mengunci `<html lang="id" class="dark">` tanpa skrip pencegah kedipan (*anti-FOUC*) di `<head>`, tanpa penyimpanan `localStorage('rs-theme')`, dan tanpa menu toggle 3 opsi (*Terang*, *Gelap*, *Ikuti sistem*) di topbar maupun drawer mobile.
   - `tokens.css` belum memiliki blok token `[data-theme="light"]`.
   - Ratusan elemen di halaman menggunakan class `text-white`, `bg-black`, `bg-slate-900`, `rgba(15,23,42,0.6)` (sisa navy lama di `monitoring/index.blade.php` dan `benchmark/index.blade.php`), serta variabel yatim `var(--rs-text-4)` yang tidak terdefinisi di `tokens.css`, sehingga akan gagal kontras (teks putih di atas latar putih) saat mode terang diaktifkan.

5. **Kerusakan Atribut HTML & Ketahanan Responsif (P0/P1):**
   - Di `profile/ai-config.blade.php` (baris 108–115), `.two-col-row` dan `.api-key-card` menggunakan `flex: 0 0 808px` kaku yang menyebabkan scroll horizontal parah pada layar `390px` dan `768px`.
   - Ditemukan **55 atribut/class HTML rusak** akibat penggabungan string tanpa spasi pada skrip migrasi lama di 12 file (mis. `font-mediummb-1.5`, `text-xsmb-1`, `rounded-2xloverflow-hidden`, `text-xs uppercase/50`, dan duplikasi `style="..." style="..."` pada satu elemen).

---

## 2. Skor 10 Heuristik Kegunaan per Halaman (Skala 1–5)

**Keterangan Heuristik (Nielsen):**
- **H1:** Status sistem terlihat (*Visibility of system status*)
- **H2:** Bahasa sesuai pengguna (*Match between system and the real world*)
- **H3:** Kontrol & kebebasan pengguna (*User control and freedom*)
- **H4:** Konsistensi & standar (*Consistency and standards*)
- **H5:** Pencegahan error (*Error prevention*)
- **H6:** Kenali bukan ingat (*Recognition rather than recall*)
- **H7:** Fleksibilitas & efisiensi (*Flexibility and efficiency of use*)
- **H8:** Estetika & desain minimalis (*Aesthetic and minimalist design*)
- **H9:** Pemulihan error (*Help users recognize, diagnose, and recover from errors*)
- **H10:** Bantuan & dokumentasi (*Help and documentation*)

### A. App Shell & Halaman Pengguna (User)

| Halaman / File | H1 | H2 | H3 | H4 | H5 | H6 | H7 | H8 | H9 | H10 | Rata-rata | Catatan Utama |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|
| **App Shell** (`layouts/app.blade.php`, `branched-menu.blade.php`) | 4 | 4 | 3 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | **3.9** | Belum ada toggle tema Gelap/Terang; item aktif sidebar masih memakai latar tint merah; belum ada bar tab bawah di ponsel. |
| **Beranda** (`dashboard.blade.php`) | 4 | 5 | 4 | 4 | 4 | 4 | 4 | 4 | 3 | 4 | **4.0** | Skor di tabel belum disertai ikon + kata penilaian; ikon modul memakai warna-warni (`--rs-red-400`, `--rs-sev-high`, `--rs-sev-medium`). |
| **Pemindai URL** (`analisis/url.blade.php`) | 2 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 5 | **3.7** | **P0:** Pill "AI aktif" berwarna merah; 52 titik merah (nomor 01/02, ikon, kartu); `<select>` model AI belum combobox. |
| **Progres Scan URL** (`analisis/status.blade.php`) | 4 | 4 | 3 | 3 | 4 | 4 | 3 | 3 | 3 | 4 | **3.5** | 23 titik merah; indikator status dan log masih memakai warna hardcode yang tidak ramah tema terang. |
| **Hasil Scan URL** (`analisis/hasil-url.blade.php`) | 3 | 4 | 4 | 2 | 4 | 4 | 4 | 3 | 3 | 4 | **3.5** | **P0:** Ambang skor `70/50` dan `70/40` tidak konsisten dengan standar 5 pita; 84 titik merah; pakai `--rs-text-4` (tidak ada di token) & `text-green-400` hardcode. |
| **Verifikasi Domain** (`analisis/verifikasi-domain.blade.php`, `pilih-metode-verifikasi.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 3 | 3 | 4 | 4 | **3.7** | Atribut `style` rusak (`background:var(--rs-surface-2)"`); merah dekoratif pada kartu metode. |
| **CVE Intelligence (ML)** (`analisis/cve-intel.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 5 | **3.9** | **P0:** Input & `<select>` memakai `bg-black text-white`; 14 logika warna kustom; 38 titik merah. |
| **Threat Hunt (ASM)** (`analisis/threat-hunt/index.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 2 | 4 | 4 | **3.7** | **P0/P1:** 47 titik merah; glow merah blur-3xl dekoratif; tombol gradien `from-red-600 to-rose-600`; `text-white` hardcode. |
| **Grup Aset (ASM)** (`analisis/asset-groups/index.blade.php`, `create`, `show`) | 3 | 4 | 4 | 2 | 4 | 4 | 4 | 3 | 3 | 4 | **3.5** | **P0:** Kartu "Target Berisiko" tetap merah walau nilai `0`; tombol utama memakai gradien lama `from-indigo-600 to-cyan-600`; badge `PRODUCTION` merah. |
| **Analisis Kode** (`analisis/kode.blade.php`) | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | **4.0** | `<select>` bahasa & komponen `ai-options` perlu adaptasi tema terang dan combobox model AI. |
| **Riwayat Scan** (`laporan/index.blade.php`, `detail`, `bandingkan`) | 3 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 3 | 4 | **3.8** | **P0:** Kartu metrik "Gagal" tetap berwarna merah (`--rs-danger`) saat nilai `0`; skor belum memakai util tunggal + kata penilaian. |
| **Hub Temuan** (`laporan/all-findings.blade.php`) | 2 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 3 | 4 | **3.5** | **P0:** Kartu "Kritis & Tinggi" merah dan "Belum Ditangani" kuning walau nilainya `0`; kartu "Dalam Proses" memakai warna indigo `rgba(99,102,241)`. |
| **Insiden & Respons (SOC)** (`insiden/index.blade.php`, `create`, `show`) | 3 | 4 | 4 | 2 | 4 | 4 | 4 | 2 | 3 | 4 | **3.4** | **P0/P1:** 92 titik merah! Hero banner merah penuh + lingkaran radar dekoratif + pill tab merah menyala + `text-white` hardcode. |
| **Red Team Lab (LAB)** (`red-team-lab/index.blade.php`, `simulasi/*`) | 4 | 4 | 4 | 2 | 4 | 4 | 4 | 2 | 3 | 4 | **3.5** | **P1:** Tombol metrik CVSS memakai 8 warna pelangi (`red`, `orange`, `amber`, `yellow`, `emerald`, `purple`, `violet`, `green`); 35 titik merah. |
| **Monitor Aktif** (`monitoring/index.blade.php`, `create`, `show`) | 4 | 4 | 4 | 2 | 4 | 4 | 4 | 3 | 4 | 4 | **3.7** | **P0/P1:** Latar kartu masih memakai navy lama `rgba(15,23,42,0.6)`; tombol utama memakai gradien `linear-gradient(135deg,var(--rs-red-500),var(--rs-text-2))`; atribut `style` ganda. |
| **Alert Integritas** (`monitoring/alerts.blade.php`, `alert-detail.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 4 | **3.8** | Warna status alert dan diff perlu disatukan ke util warna semantik dan disesuaikan untuk tema terang. |
| **Hub Edukasi & Tantangan** (`edukasi/index.blade.php`, `tantangan*.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 4 | **3.8** | `edukasi/index.blade.php` memakai kotak ikon cyan/kuning/merah dan hover glow kuning; `tantangan-detail.blade.php` memiliki 9 atribut `style` rusak. |
| **Ensiklopedia Keamanan** (`edukasi/ensiklopedia.blade.php`) | 4 | 5 | 5 | 4 | 4 | 5 | 5 | 4 | 4 | 5 | **4.5** | Kurangi aksen merah pada chip filter/indikator level agar sesuai batas ≤ 3–5% merah. |
| **Leaderboard** (`edukasi/leaderboard.blade.php`, `_leaderboard_content.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 4 | **3.8** | Pastikan kontras podium/baris pengguna saat ini di tema terang maupun gelap. |
| **Model AI** (`profile/ai-config.blade.php`) | 2 | 4 | 4 | 2 | 4 | 4 | 3 | 3 | 3 | 4 | **3.3** | **P0:** Badge "Terhubung" berwarna merah; lebar kaku `flex: 0 0 808px` merusak layout mobile/tablet; font hardcode `'Inter'` & `'Roboto Mono'`; 39 titik merah. |
| **Edit Profil** (`profile/edit.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 3 | **3.7** | 41 titik merah pada dekorasi profil, border, dan tombol sekunder. |
| **Chat AI & Widget** (`chat-ai.blade.php`, `chat-widget.blade.php`) | 4 | 5 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | **4.1** | `<select>` model AI perlu mendukung tema terang & combobox; kurangi warna merah pada bullet/inline-code markdown. |

### B. Halaman Area Admin

| Halaman / File | H1 | H2 | H3 | H4 | H5 | H6 | H7 | H8 | H9 | H10 | Rata-rata | Catatan Utama |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|
| **Dashboard Admin** (`admin/index.blade.php`) | 4 | 4 | 3 | 3 | 4 | 4 | 3 | 3 | 3 | 3 | **3.4** | Class rusak (`text-xsmb-1`, `rounded-2xloverflow-hidden`, `text-centertext-sm`); `text-white` hardcode; kartu quick link belum lengkap. |
| **Benchmark Riset** (`benchmark/index.blade.php`) | 4 | 4 | 4 | 2 | 4 | 4 | 4 | 3 | 4 | 4 | **3.7** | **P0/P1:** Masih memakai `from-slate-900 to-slate-950` (navy lama), `text-purple-400`, `bg-purple-500`, dan `--rs-text-4`. |
| **Manajemen Pengguna** (`admin/users/index.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 4 | 3 | 3 | **3.7** | Class rusak `uppercase/50` pada `<thead>`; warna badge verifikasi perlu token semantik yang lolos kontras tema terang. |
| **Konfigurasi AI** (`admin/ai-config.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 3 | **3.7** | Tombol memakai `linear-gradient(135deg,var(--rs-red-400),var(--rs-text-2))`; provider Groq diberi latar merah `bg-red-500/10` (seolah error). |
| **WhatsApp Gateway** (`admin/wa-settings.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 4 | **3.8** | 32 titik merah; status sesi OpenWA perlu menggunakan util status tunggal. |
| **Soal Edukasi (CTF)** (`admin/tantangan/index.blade.php`, `create`, `edit`) | 3 | 4 | 4 | 2 | 4 | 4 | 4 | 3 | 3 | 3 | **3.4** | **P0:** 35 atribut/class HTML rusak (`font-mediummb-1.5`, `style="..." style="..."`, `background:var(--rs-surface-1)"`) yang merusak tampilan form dan tabel. |
| **Manajemen Ensiklopedia** (`admin/ensiklopedia/index.blade.php`, `create`, `edit`) | 4 | 5 | 4 | 4 | 4 | 4 | 5 | 4 | 4 | 4 | **4.2** | Kurangi aksen merah pada border panel generator AI dan titik level kesulitan. |
| **Kesehatan Sistem** (`admin/kesehatan.blade.php`) | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 3 | 4 | 3 | **3.7** | Class rusak (`text-smmb-1`, `rounded-fullflex`, `font-semiboldmb-5`, `bg-[var(--rs-red-400)]/10border`); badge status ALL-CAPS hardcode. |
| **Audit Log** (`admin/audit-log.blade.php`) | 4 | 4 | 3 | 3 | 4 | 4 | 3 | 4 | 3 | 3 | **3.5** | Atribut rusak di `<thead>` dan `<tr>` (`background:var(--rs-surface-2)"`); `<select>` filter aksi perlu gaya tema terang/gelap. |

---

## 3. Evaluasi Mendalam Area 1: Warna Data Harus Sesuai Makna (P0)

### 3.1 Pelanggaran Makna Warna Data yang Ditemukan
1. **Status Baik/Aktif Ditampilkan Merah (P0 — Salah Makna Fatal):**
   - `analisis/url.blade.php:37-42`: Indikator **"AI aktif"** ketika layanan AI terhubung menggunakan latar `var(--rs-red-tint)`, border merah, titik `var(--rs-red-500)`, dan teks `var(--rs-red-400)`. Padahal di topbar (`layouts/app.blade.php:248`) indikator AI menggunakan titik hijau `var(--rs-success)`.
   - `profile/ai-config.blade.php:29-36`: Badge **"Terhubung"** pada kartu model AI aktif menggunakan `background-color: var(--rs-red-tint); color: var(--rs-red-300)` dan titik `var(--rs-red-500)`.
   - `admin/ai-config.blade.php:107`: Kartu konfigurasi AI dengan provider `groq` yang aktif diberi latar `bg-red-500/10` dan ikon `text-red-400`, sehingga tampak seperti provider yang mengalami kegagalan/error.
2. **Angka 0 (Kondisi Aman) Ditampilkan Merah-Bahaya / Kuning-Peringatan (P0):**
   - `laporan/all-findings.blade.php:34-45`: Kartu **"Kritis & Tinggi"** selalu memiliki latar merah, border merah, dan angka merah `var(--rs-sev-critical)` meskipun jumlah temuannya **`0`**.
   - `laporan/all-findings.blade.php:48-57`: Kartu **"Belum Ditangani"** selalu kuning `var(--rs-warning)` meskipun jumlahnya **`0`**.
   - `laporan/index.blade.php:64`: Angka **"Gagal"** selalu berwarna `var(--rs-danger)` meskipun nilainya **`0`**.
   - `analisis/asset-groups/index.blade.php:54-65`: Kartu **"Target Berisiko (Skor < 50)"** selalu berlatar `bg-red-500/10 border-red-500/30 text-red-400` meskipun nilainya **`0`**.
3. **Inkonsistensi Ambang Pita Skor (0–100) & Absennya Kata Penilaian + Ikon (P0):**
   - `dashboard.blade.php`, `laporan/index.blade.php`, dan `components/security-gauge.blade.php` menggunakan 5 pita: `90–100` (Sangat baik / hijau), `75–89` (Baik / teal-hijau), `50–74` (Perlu perhatian / kuning-amber), `25–49` (Berisiko / oranye), `0–24` (Kritis / merah-bahaya).
   - Namun `analisis/hasil-url.blade.php` menggunakan `>= 70` (hijau), `>= 50` (kuning), `< 50` (merah) pada skor utama, serta `>= 70`, `>= 40`, `< 40` pada skor HTTP Headers dan Breakdown!
   - `analisis/asset-groups/index.blade.php` dan `show.blade.php` menggunakan `>= 70`, `>= 50`, `< 50`.
   - Di hampir semua tabel dan kartu ringkasan, skor hanya berupa angka berwarna tanpa **kata penilaian + ikon** pendamping.
4. **Merah Brand Dipakai untuk Status Sistem (P1):**
   - `components/rs-status-chip.blade.php:5,12`: Status `berjalan` / `running` memakai `var(--rs-red-500)` (merah brand), dan `--rs-danger` di `tokens.css` disamakan dengan `--rs-red-400`. Token `--rs-danger` harus dipisahkan dari merah brand agar status bahaya/gagal tidak bercampur dengan identitas brand.

### 3.2 Rencana Perbaikan Satu Sumber Kebenaran (`App\Support\RsUi` + Blade/JS Helper)
Membuat kelas utilitas tunggal `App\Support\RsUi` (serta helper global `window.RsUi` di JavaScript untuk halaman berbasis Alpine.js seperti CVE Intel, Threat Hunt, Red Team Lab, Kesehatan Sistem) yang menyediakan:
- `RsUi::getScoreTone(?Numeric $score)`: Mengembalikan `['token', 'bg', 'border', 'label', 'icon', 'band']` untuk skor 0–100 (`90–100` Sangat baik / `--rs-success`; `75–89` Baik / `--rs-success`; `50–74` Perlu perhatian / `--rs-warning`; `25–49` Berisiko / `--rs-sev-high`; `0–24` Kritis / `--rs-danger`; `null` Belum ada data / `--rs-text-3`).
- `RsUi::getStatusTone(string $status)`: Mengembalikan token warna + ikon + label Bahasa Indonesia untuk semua status (`selesai`/`aman`/`valid`/`active`/`ok`/`available`/`terhubung` → Hijau `success`; `sebagian`/`mencurigakan`/`self_signed`/`warning`/`menunggu` → Kuning-Amber `warning`; `berjalan`/`memproses`/`running`/`checking` → Biru `info`; `gagal`/`berbahaya`/`expired`/`error`/`failed`/`offline` → Merah-bahaya `danger`; `antrean`/`dibatalkan`/`inactive`/`unknown` → Netral `neutral`).
- `RsUi::getSeverityTone(string $severity)`: Mengembalikan token warna + ikon + label untuk `kritis`, `tinggi`, `sedang`, `rendah`, `info`.
- `RsUi::getCountTone(int $count, string $ badDirection = 'high', string $severity = 'danger')`: Mengikuti **nilai**, bukan nama kategori! Jika `$count === 0` pada kategori negatif ("0 temuan kritis", "0 gagal", "0 target berisiko", "0 belum ditangani"), kembalikan warna hijau/netral (`--rs-text-2` / `--rs-success` dengan label `"Aman / Tidak ada"`), dan hanya berwarna merah/oranye/kuning ketika `$count > 0`.
- `RsUi::getTrendTone(float $delta, bool $higherIsBetter = true)`: Tren mengikuti dampak (temuan turun = hijau `success`, temuan naik = merah `danger`; skor naik = hijau `success`, skor turun = merah `danger`).

---

## 4. Evaluasi Mendalam Area 2: Dropdown, Menu, Select, Popover (P0 & P1)

| Komponen / Lokasi | Masalah Saat Ini | Prioritas | Solusi Perbaikan |
|---|---|---|---|
| **47 `<select>` Native di 26 File Blade** | Tidak ada aturan CSS untuk `<select>` & `<option>` di tema terang/gelap; beberapa memakai `bg-black text-white` (`analisis/cve-intel.blade.php:113,125`); ikon panah bawaan browser tidak konsisten. | **P0** | Tambahkan styling `.rs-select` & `select.rs-input` dengan permukaan opaque `var(--rs-surface-3)`, border jelas `var(--rs-border)`, panah SVG kustom yang kontras di kedua tema, tinggi 38–40px (44px pada `pointer: coarse`), dan `option { background: var(--rs-surface-3); color: var(--rs-text); }`. |
| **Pemilih Model AI (> 8 item)** (`components/ai-options.blade.php`, `analisis/url.blade.php`, `profile/ai-config.blade.php`, `chat-ai.blade.php`, `chat-widget.blade.php`) | Daftar model dari berbagai provider ditampilkan dalam `<select>` panjang tanpa fitur pencarian, tanpa pengelompokan yang jelas, dan tanpa ikon centang. | **P1** | Sediakan komponen combobox/dropdown kustom yang opaque (`--rs-surface-3`, border `--rs-border`, bayangan `--rs-shadow-overlay`, `z-index` tertinggi), dengan input pencarian otomatis bila opsi > 8, navigasi keyboard (`ArrowUp`, `ArrowDown`, `Enter`, `Escape`), ikon centang pada item terpilih, auto-flip posisi, dan tampilan bottom-sheet pada layar `< 768px`. |
| **Dropdown Menu Pengguna & Menu Tema di Topbar/Sidebar** (`layouts/app.blade.php`) | Menu pengguna di footer sidebar belum memiliki dukungan tombol `Escape` dengan pengembalian fokus dan belum menampilkan kontrol tema di layar ponsel. | **P1** | Buat menu overlay opaque dengan `z-index: var(--rs-z-dropdown)`, dukungan `Escape` & klik luar, item setinggi 36px (44px sentuh), ikon centang pada tema aktif, dan tidak terpotong kontainer. |
| **Grup Navigasi Sidebar (`branched-menu.blade.php`)** | Chevron hanya `12px` dengan `opacity: 0.5`; item aktif masih berlatar tint merah. | **P1** | Perjelas kontras dan putaran ikon chevron (`14px`), ganti latar item aktif menjadi permukaan netral `var(--rs-surface-2)` + garis indikator kiri `2px var(--rs-red-500)`. |

---

## 5. Evaluasi Mendalam Area 3: Audit Pemakaian Token Merah & Keputusan Pengurangan (P0 & P1)

Target: **Merah hanya aksen (≤ 3–5% luas layar, maksimal 2–3 titik merah terlihat sekaligus)**.

### Daftar Pemakaian Merah (`--rs-red-*`, `text-red-*`, `bg-red-*`, `border-red-*`) & Keputusan

| Lokasi File | Jumlah Saat Ini | Pemakaian Saat Ini | Keputusan (Pertahankan / Ganti) & Alasan |
|---|---:|---|---|
| `resources/css/tokens.css` & `app.css` | 28 | `.btn-primary`, `.nav-item.active` (latar `--rs-red-tint` + ikon merah), `.rs-choice-card.selected` (latar `--rs-red-tint` + border merah), `.rs-filter-chip.active`, `.rs-tab.active`, `.chat-md-content` (bullet, link, inline code, code lang), `:focus-visible`. | **PERTAHANKAN:** `.btn-primary` (1 tombol utama/layar), bar kiri 2px `.nav-item.active::before`, `:focus-visible` ring. **GANTI:** Latar `.nav-item.active` → `var(--rs-surface-2)` & ikon → `var(--rs-text)`; `.rs-choice-card.selected` & `.rs-scan-mode-card.selected` → border `var(--rs-border-strong)` + latar `var(--rs-surface-3)` + ikon centang; `.rs-tab.active` → garis bawah `var(--rs-text)`; `.chat-md-content` inline code/bullet/lang → netral `var(--rs-text-2)`. |
| `public/css/branched-menu.css` | 5 | `.branched-menu__marker` (2px bar), `.branched-menu__item[data-active]` (`background: var(--rs-red-tint)` + ikon merah), `:focus-visible`. | **PERTAHANKAN:** Bar kiri 2px (`--rs-red-500`) & `:focus-visible`. **GANTI:** Latar item aktif → `var(--rs-surface-2)` dan warna ikon aktif → `var(--rs-text)`. |
| `layouts/app.blade.php` | 12 | Teks logo "RedSim", avatar fallback bulat merah, tombol "Keluar" merah, badge unread alert merah, tombol FAB AI chat. | **PERTAHANKAN:** Logo & badge angka notifikasi unread (> 0). **GANTI:** Avatar fallback → permukaan netral `var(--rs-surface-3)` dengan border `var(--rs-border-strong)`; tombol "Keluar" → teks netral `var(--rs-text-2)` (merah hanya saat konfirmasi/destruktif); tombol FAB AI → permukaan terangkat netral kontras `var(--rs-surface-3)`. |
| `dashboard.blade.php` | 4 | Tombol "Pindai URL baru" (`.btn-primary`), bar kuota harian (`--rs-red-500`), ikon modul Pemindai URL & Analisis Kode (`--rs-red-400`), link "Lihat semua" (`--rs-red-400`). | **PERTAHANKAN:** Tombol utama "Pindai URL baru". **GANTI:** Ikon modul → semua netral `var(--rs-text-2)`; bar kuota harian → warna semantik sesuai persentase pemakaian (`success`/`warning`/`danger`); link "Lihat semua" → `var(--rs-text-2)` dengan underline saat hover. |
| `analisis/url.blade.php` | 52 | Pill "AI aktif" merah, nomor langkah `01`/`02` merah, ikon `?` merah, ikon globe input merah, kartu mode scan terpilih bertint merah, chip filter merah, panel ringkasan kanan bertint merah, tombol utama "Mulai pemindaian". | **PERTAHANKAN:** Tombol utama "Mulai pemindaian". **GANTI (50 titik):** Pill "AI aktif" → hijau `--rs-success`; nomor `01`/`02`, ikon `?`, ikon globe → netral `--rs-text-2`; kartu mode scan terpilih → border kontras `--rs-text` + latar `--rs-surface-3` + ikon centang; panel ringkasan kanan → netral bersih tanpa tint merah. |
| `analisis/status.blade.php` | 23 | Animasi radar merah, kartu status scan bertint merah, teks tahap berjalan merah. | **PERTAHANKAN:** Indikator bar tipis progres scan aktif. **GANTI:** Kartu container & ikon tahap → netral/info; tahap selesai → hijau `--rs-success`. |
| `analisis/hasil-url.blade.php` | 84 | Skor rendah, badge penalti, header section, ikon kartu, tab aktif, tombol aksi sekunder merah. | **PERTAHANKAN:** Hanya untuk data berstatus **Kritis/Gagal/Berbahaya** lewat token `--rs-danger` / `--rs-sev-critical`. **GANTI:** Semua ikon section, header panel, tab aktif, dan tombol sekunder → netral `--rs-text-2` / `--rs-surface-3`. |
| `analisis/cve-intel.blade.php` | 38 | Ikon kaca pembesar judul form, focus border, tombol Cari, distribusi CVSS, kartu hasil ML. | **PERTAHANKAN:** Tombol utama "Analisis CVE" & chip severity `Kritis` (data). **GANTI:** Ikon judul form & dekorasi panel → netral `--rs-text-2`. |
| `analisis/threat-hunt/index.blade.php` | 47 | 2 lingkaran blur-3xl merah dekoratif, kotak ikon merah, badge "ASM Intelligence" merah, tombol gradien merah-rose dengan shadow glow merah, chip preset merah. | **PERTAHANKAN:** Tombol utama "Mulai Hunt" (`.btn-primary` datar tanpa glow). **GANTI (45 titik):** Hapus lingkaran blur-3xl dekoratif; kotak ikon & badge "ASM Intelligence" → netral `.rs-tag`; chip preset → netral `.rs-filter-chip`. |
| `analisis/asset-groups/*` | 33 | Angka "Target Dipantau" berwarna merah (`--rs-red-400`), kartu "Target Berisiko" merah saat `0`, badge `PRODUCTION` merah, judul grup hover merah. | **PERTAHANKAN:** Tombol utama "Buat Grup Aset Baru" (ganti dari gradien indigo-cyan ke `.btn-primary`). **GANTI:** Angka "Target Dipantau" → `var(--rs-text)`; kartu "Target Berisiko" saat `0` → netral/hijau; badge `PRODUCTION` → tag netral kontras. |
| `laporan/index.blade.php` & `detail.blade.php` | 5 | Angka "Gagal" merah saat `0`, tombol hapus bulk (`--rs-danger`). | **PERTAHANKAN:** Tombol destruktif "Hapus" saat item dipilih. **GANTI:** Angka "Gagal" saat `0` → netral `var(--rs-text-2)`. |
| `laporan/all-findings.blade.php` | 7 | Kartu "Kritis & Tinggi" merah permanen (walau `0`), titik ping merah. | **PERTAHANKAN:** Hanya jika `$stats['kritis_tinggi'] > 0` (memakai `--rs-danger`). **GANTI:** Saat `0` → netral `rs-panel` dengan angka `var(--rs-text-2)`. |
| `insiden/index.blade.php`, `create`, `show` | 109 | Tab pill "Insiden" merah menyala dengan glow, tombol "Panduan Fitur" merah, Hero Command Center berlatar gradien merah penuh + lingkaran radar merah + badge "PUSAT KOMANDO INSIDEN" merah + speedometer arc merah menyala, ikon kartu merah. | **PERTAHANKAN:** 1 tombol utama "Buat Insiden Baru" (`.btn-primary`) & chip severity `Kritis` pada data insiden. **GANTI (105+ titik):** Ubah Hero Command Center menjadi panel netral hangat (`--rs-surface-1`), hapus radar dekoratif merah, tab aktif memakai garis bawah `--rs-text`, tombol "Panduan Fitur" memakai `.btn-ghost` netral, dan gauge risiko memakai warna semantik sesuai nilai skor risiko. |
| `red-team-lab/index.blade.php` & `simulasi/*` | 68 | Tab pill merah dengan glow, tombol "Panduan Fitur" merah, kotak ikon kalkulator merah, metrik Attack Vector merah, dekorasi matriks MITRE merah. | **PERTAHANKAN:** 1 tombol aksi utama & warna skor CVSS Kritis (`9.0–10.0`). **GANTI:** Tab aktif → garis bawah `--rs-text`; tombol pilihan metrik CVSS → permukaan netral (`--rs-surface-2` normal, `--rs-surface-3` + border `--rs-text` saat terpilih) tanpa 8 warna pelangi. |
| `monitoring/index.blade.php`, `create`, `show`, `alerts` | 35 | Tombol "Tambah Monitor" bergradien merah-abu, dekorasi kartu merah, tombol aksi sekunder merah. | **PERTAHANKAN:** 1 tombol utama "Tambah Monitor" (`.btn-primary` datar) & status alert defacement terdeteksi (`--rs-danger`). **GANTI:** Hapus gradien pada tombol; ganti warna navy lama `rgba(15,23,42,0.6)` ke `var(--rs-surface-1)`. |
| `edukasi/*` (Hub, Tantangan, Ensiklopedia, Leaderboard) | 38 | Kotak ikon merah di Hub Edukasi, titik-titik tingkat kesulitan merah, chip filter aktif bertint merah, tautan merah. | **PERTAHANKAN:** 1 tombol utama per layar. **GANTI:** Kotak ikon Hub Edukasi → ikon netral tanpa kotak warna; titik tingkat kesulitan → gunakan warna teks/semantik (`dasar` = 1 titik, `menengah` = 2 titik, `lanjut` = 3 titik dengan `var(--rs-text)`); chip filter aktif → border kontras netral. |
| `profile/ai-config.blade.php` & `profile/edit.blade.php` | 80 | Badge "Terhubung" merah, kotak ikon Gemini merah, tombol "Tes Koneksi" & "Refresh" teks merah, garis aksen kartu merah, dekorasi profil merah. | **PERTAHANKAN:** 1 tombol utama "Simpan" (`.btn-primary`). **GANTI (75+ titik):** Badge "Terhubung" → hijau `--rs-success`; kotak ikon Gemini, tombol "Tes Koneksi", tombol "Refresh" → netral `.btn-secondary`; tombol "Hapus Konfigurasi" → outline destruktif hanya saat hover/konfirmasi. |
| `admin/*` & `benchmark/index.blade.php` | 87 | Tombol "Refresh Status" merah di Kesehatan Sistem, badge "Default" merah di Dashboard Admin, provider Groq merah di Konfigurasi AI, kotak ikon generator AI bertint merah di Tantangan & Ensiklopedia. | **PERTAHANKAN:** 1 tombol utama per halaman admin. **GANTI:** Badge "Default" → tag netral/hijau; tombol "Refresh Status" → `.btn-secondary` netral; kotak ikon generator AI → permukaan netral `var(--rs-surface-3)`. |

---

## 6. Evaluasi Mendalam Area 4: Toggle Mode Gelap / Terang & Validasi Kontras (P0)

### 6.1 Temuan Kesiapan Tema
1. **Belum Ada Mekanisme Tema:** `layouts/app.blade.php` belum memiliki inisialisasi tema di `<head>` maupun komponen pemilih tema (*Terang*, *Gelap*, *Ikuti sistem*).
2. **Validasi Kontras Palet Terang (WCAG AA ≥ 4.5:1 untuk Teks, ≥ 3:1 untuk Kontrol):**
   - `--rs-canvas: #F6F3F3`, `--rs-surface-1: #FFFFFF`, `--rs-surface-2: #FAF7F7`, `--rs-surface-3: #F1ECEC`
   - `--rs-text: #1C1718` di atas `#FFFFFF` → **rasio kontras 17.8:1** (Lolos AAA).
   - `--rs-text-2: #5B5053` di atas `#FFFFFF` → **rasio kontras 7.6:1** (Lolos AAA).
   - `--rs-text-3: #6E6265` (disesuaikan sedikit lebih gelap dari `#756A6D` agar di atas `--rs-surface-3: #F1ECEC` mencapai **rasio kontras 5.1:1**, lolos kuat WCAG AA ≥ 4.5:1!).
   - Merah brand `--rs-red-500: #C62A2F` (teks putih `#FFFFFF` di atasnya = **5.6:1**, lolos AA); teks merah di atas putih `--rs-red-400: #B3242A` (**6.7:1**, lolos AA).
   - Token semantik tema terang:
     - `--rs-success: #18794E` (kontras di atas putih **5.4:1**)
     - `--rs-warning: #945F00` (kontras di atas putih **5.1:1**)
     - `--rs-danger: #C62A2F` (kontras di atas putih **5.6:1**)
     - `--rs-info: #235FA4` (kontras di atas putih **6.3:1**)
     - Severity: `--rs-sev-critical: #C81E4A` (5.4:1), `--rs-sev-high: #B85407` (5.0:1), `--rs-sev-medium: #8F6200` (5.4:1), `--rs-sev-low: #17786D` (5.3:1), `--rs-sev-info: #235FA4` (6.3:1).
3. **Kelas Hardcode yang Merusak Tema Terang:**
   - Pemakaian `text-white` pada judul/angka di Blade views akan menjadi **tidak terbaca (putih di atas putih)** saat `data-theme="light"`. Solusi: memetakan ulang atau mengganti `text-white` pada kontainer permukaan (`rs-panel`, `rs-card`, tabel, header) ke `var(--rs-text)` (kecuali teks di dalam tombol `.btn-primary` yang tetap putih `var(--rs-on-red)`), serta mendefinisikan alias `--rs-text-4: var(--rs-text-3)` di `tokens.css` agar tidak ada variabel CSS yang kosong.

---

## 7. Daftar Prioritas Perbaikan (P0, P1, P2)

### Prioritas P0 (Salah Makna Data / Tidak Terbaca / Merusak Layout)
- **[P0-1]** Buat utilitas warna semantik tunggal `App\Support\RsUi` (+ helper JS `window.RsUi`) untuk `getScoreTone`, `getStatusTone`, `getSeverityTone`, `getCountTone`, `getTrendTone`, dan terapkan di seluruh halaman.
- **[P0-2]** Perbaiki semua indikator status baik yang berwarna merah: pill **"AI aktif"** di `analisis/url.blade.php` dan badge **"Terhubung"** di `profile/ai-config.blade.php` harus berwarna **Hijau (`--rs-success`)** + ikon/titik + teks jelas.
- **[P0-3]** Perbaiki semua kartu statistik yang menampilkan warna merah/kuning saat nilainya `0` (`laporan/all-findings.blade.php`, `laporan/index.blade.php`, `analisis/asset-groups/index.blade.php`, `insiden/index.blade.php`).
- **[P0-4]** Satukan ambang skor keamanan (0–100) di `analisis/hasil-url.blade.php`, `analisis/asset-groups/*`, `dashboard.blade.php`, dan `laporan/index.blade.php` menggunakan `RsUi::getScoreTone()` lengkap dengan **ikon + kata penilaian** (*Sangat baik*, *Baik*, *Perlu perhatian*, *Berisiko*, *Kritis*).
- **[P0-5]** Implementasikan **Toggle Mode Gelap / Terang / Ikuti Sistem** (`localStorage['rs-theme']`, `data-theme="light|dark"`, skrip anti-kedipan di `<head>`, palet `[data-theme="light"]` tervalidasi WCAG AA di `tokens.css`, tombol toggle di topbar & menu mobile).
- **[P0-6]** Bersihkan semua `bg-black`, `from-slate-900`, `rgba(15,23,42,0.6)`, dan `text-white` di atas permukaan kartu/panel agar seluruh halaman user & admin terbaca sempurna di tema terang maupun gelap.
- **[P0-7]** Perbaiki seluruh `<select>` dan dropdown agar opaque (`--rs-surface-3`), `<option>` kontras di kedua tema, dan ganti lebar kaku `flex: 0 0 808px` di `profile/ai-config.blade.php` menjadi grid responsif cair.
- **[P0-8]** Perbaiki seluruh **55 atribut/class HTML rusak** di 12 file Blade (`admin/tantangan/*`, `admin/kesehatan.blade.php`, `admin/index.blade.php`, `admin/audit-log.blade.php`, `edukasi/tantangan-detail.blade.php`, `monitoring/index.blade.php`, dll.).

### Prioritas P1 (Mengganggu Kenyamanan & Kelebihan Warna Merah)
- **[P1-1]** Pangkas pemakaian warna merah di seluruh aplikasi hingga ≤ 3–5% layar: ganti latar item sidebar aktif, kartu pilihan aktif (`.rs-choice-card.selected`), chip filter aktif, tab aktif, kotak ikon judul, dan hero banner `insiden/index.blade.php` & `threat-hunt/index.blade.php` menjadi permukaan netral hangat yang tenang.
- **[P1-2]** Buat komponen combobox/dropdown pencarian model AI yang mendukung > 8 item, navigasi keyboard, tanda centang pada item terpilih, dan bottom-sheet pada ponsel (`< 768px`).
- **[P1-3]** Sederhanakan warna tombol metrik CVSS di `red-team-lab/index.blade.php` dari 8 warna pelangi menjadi kontrol netral yang rapi, sehingga warna severity hanya muncul pada hasil skor CVSS.

### Prioritas P2 (Penyempurnaan & Konsistensi)
- **[P2-1]** Tambahkan unit test PHPUnit (`tests/Unit/RsUiTest.php`) untuk memverifikasi `RsUi::getScoreTone`, `getStatusTone`, `getSeverityTone`, `getCountTone`, dan `getTrendTone` pada data uji (skor `95, 72, 45, 20`; status `Selesai/Berjalan/Gagal/Sebagian`; temuan `0` dan `12`).
- **[P2-2]** Perbarui file rule `.agents/rules/00-core.md`, `01-design-tokens.md`, `03-components.md`, dan `04-security-data-ui.md` agar selaras dengan spesifikasi tema ganda (Gelap/Terang), anggaran merah ≤ 3–5%, dan utilitas warna data tunggal.
