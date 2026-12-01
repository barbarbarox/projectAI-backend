<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EnsiklopediaMateri extends Model
{
    use HasFactory;

    protected $table = 'ensiklopedia_materi';

    protected $fillable = [
        'slug',
        'judul',
        'kategori',
        'tingkat',
        'ringkasan',
        'konten_penjelasan',
        'contoh_kode_rentan',
        'contoh_kode_aman',
        'bahasa_kode',
        'langkah_mitigasi',
        'referensi_standar',
        'poin_kunci',
        'estimasi_baca',
        'rag_sources',
        'is_aktif',
        'created_by',
    ];

    protected $casts = [
        'langkah_mitigasi'  => 'array',
        'referensi_standar' => 'array',
        'poin_kunci'        => 'array',
        'rag_sources'       => 'array',
        'is_aktif'          => 'boolean',
        'estimasi_baca'     => 'integer',
    ];

    public const KATEGORI_LIST = [
        'kerentanan_web'    => 'Kerentanan Web & OWASP',
        'standar_framework' => 'Standar & Taksonomi Keamanan',
        'kriptografi'       => 'Kriptografi & Autentikasi',
        'mitre_redteam'     => 'MITRE ATT&CK & Red Team',
        'jaringan_protokol' => 'Jaringan & Infrastruktur',
        'dfir_soc'          => 'DFIR, SOC & Monitoring',
    ];

    public const TINGKAT_LIST = [
        'dasar'    => 'Dasar',
        'menengah' => 'Menengah',
        'lanjut'   => 'Lanjut',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI_LIST[$this->kategori] ?? ucfirst(str_replace('_', ' ', $this->kategori));
    }

    public function getTingkatLabelAttribute(): string
    {
        return self::TINGKAT_LIST[$this->tingkat] ?? ucfirst($this->tingkat);
    }

    public static function generateUniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug($judul);
        if ($base === '') {
            $base = 'materi-' . Str::lower(Str::random(6));
        }
        $slug = $base;
        $counter = 2;

        while (
            self::where('slug', $slug)
                ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Seed 8 rich initial encyclopedia articles if the table is empty.
     */
    public static function seedDefaultsIfEmpty(): void
    {
        try {
            if (self::count() > 0) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }

        $defaults = [
            [
                'judul'    => 'SQL Injection (SQLi): Mekanisme Injeksi Query & Mitigasi Prepared Statement',
                'kategori' => 'kerentanan_web',
                'tingkat'  => 'dasar',
                'ringkasan' => 'Kerentanan kritis di mana input pengguna yang tidak disanitasi digabungkan langsung ke dalam perintah SQL, memungkinkan penyerang membaca, memodifikasi, atau menghapus seluruh basis data.',
                'konten_penjelasan' => "### Konsep Dasar\n**SQL Injection (SQLi)** terjadi ketika aplikasi web menggabungkan input dari pengguna secara langsung ke dalam string kueri basis data tanpa memisahkan antara struktur perintah (command) dan data (parameter). Akibatnya, interpreter SQL mengeksekusi input pengguna sebagai bagian dari instruksi SQL.\n\n### Mekanisme Teknis Serangan\nPenyerang memanipulasi parameter URL, form login, atau header HTTP menggunakan karakter khusus seperti tanda kutip tunggal (`'`), komentar SQL (`--` atau `#`), serta operator logika (`OR 1=1`) atau penggabungan tabel (`UNION SELECT`).\n\n1. **In-band SQLi (Classic)**: Penyerang mendapatkan hasil ekstraksi data langsung di halaman respons yang sama menggunakan `UNION SELECT` atau pesan error database (*Error-based*).\n2. **Inferential (Blind SQLi)**: Aplikasi tidak menampilkan pesan error database, namun penyerang menyimpulkan isi data karakter demi karakter berdasarkan perbedaan respons halaman (*Boolean-based*) atau jeda waktu eksekusi `SLEEP()` (*Time-based*).\n3. **Out-of-band SQLi**: Eksfiltrasi data melalui permintaan DNS atau HTTP keluar dari server database.\n\n### Dampak terhadap Keamanan Sistem\n- **Bypass Autentikasi**: Masuk ke akun administrator tanpa mengetahui kata sandi.\n- **Kebocoran Data Sensitif**: Pencurian tabel kredensial pengguna, token sesi, atau data pribadi.\n- **Remote Code Execution (RCE)**: Pada konfigurasi tertentu (seperti `xp_cmdshell` di MSSQL atau `INTO OUTFILE` di MySQL), penyerang dapat menulis webshell ke server.",
                'contoh_kode_rentan' => "// RENTAN: Menggabungkan variabel langsung ke dalam string SQL\n\$username = \$_POST['username'];\n\$password = \$_POST['password'];\n\n// Jika attacker memasukkan: admin' --\n\$query = \"SELECT * FROM users WHERE username = '\" . \$username . \"' AND password = '\" . \$password . \"'\";\n\$result = mysqli_query(\$conn, \$query);",
                'contoh_kode_aman' => "// AMAN: Menggunakan Parameterized Query / Prepared Statement (PDO / Eloquent)\n\$stmt = \$pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = :username LIMIT 1');\n\$stmt->execute(['username' => \$request->input('username')]);\n\$user = \$stmt->fetch();\n\nif (\$user && password_verify(\$request->input('password'), \$user['password_hash'])) {\n    // Login berhasil secara aman\n}",
                'bahasa_kode' => 'php',
                'langkah_mitigasi' => [
                    'Gunakan Prepared Statements (Parameterized Queries) di seluruh akses database melalui PDO atau ORM seperti Laravel Eloquent.',
                    'Hindari penggunaan fungsi raw query (seperti DB::raw atau whereRaw) dengan konkatenasi variabel secara langsung.',
                    'Terapkan prinsip Least Privilege pada akun user database aplikasi (jangan gunakan akun root/sa untuk koneksi aplikasi web).',
                    'Matikan tampilan pesan error teknis SQL di lingkungan produksi (APP_DEBUG=false) agar struktur tabel tidak bocor.',
                ],
                'referensi_standar' => ['CWE-89', 'OWASP A03:2021', 'CAPEC-66', 'MITRE T1190'],
                'poin_kunci' => [
                    'SQLi disebabkan oleh pencampuran perintah SQL dengan input data pengguna.',
                    'Escaping string manual tidak selalu aman; Prepared Statements adalah standar mitigasi utama.',
                    'Blind SQLi tetap berbahaya meskipun aplikasi tidak menampilkan pesan error database.',
                ],
                'estimasi_baca' => 6,
                'rag_sources' => ['OWASP Top 10 A03:2021 Injection', 'MITRE CWE-89 Improper Neutralization of Special Elements used in an SQL Command'],
            ],
            [
                'judul'    => 'Cross-Site Scripting (XSS): Stored, Reflected, DOM-Based & Content Security Policy',
                'kategori' => 'kerentanan_web',
                'tingkat'  => 'dasar',
                'ringkasan' => 'Celah keamanan aplikasi web yang memungkinkan penyerang menyisipkan skrip JavaScript berbahaya ke halaman yang dilihat oleh pengguna lain untuk mencuri sesi atau memanipulasi DOM.',
                'konten_penjelasan' => "### Konsep Dasar\n**Cross-Site Scripting (XSS)** adalah kerentanan injeksi di sisi klien (*client-side*) di mana aplikasi menerima input tidak tepercaya lalu menampilkannya kembali ke dalam halaman HTML tanpa encoding atau sanitasi konteks yang tepat. Browser korban tidak dapat membedakan antara skrip resmi milik aplikasi dan skrip yang disisipkan penyerang.\n\n### Klasifikasi Utama XSS\n1. **Stored (Persistent) XSS**: Payload berbahaya disimpan secara permanen di database server (misalnya pada kolom komentar, bio profil, atau nama file) dan dieksekusi setiap kali halaman tersebut dibuka oleh pengguna atau admin.\n2. **Reflected XSS**: Payload berasal dari parameter request saat itu (misalnya query pencarian `?q=<script>...`) dan langsung dipantulkan kembali oleh server dalam respons HTML.\n3. **DOM-Based XSS**: Kerentanan berada di kode JavaScript klien yang membaca sumber data tidak aman (`location.search`, `location.hash`) dan menulisnya ke sink berbahaya (`innerHTML`, `document.write`) tanpa menyentuh server.\n\n### Dampak Nyata Serangan\n- Pencurian cookie sesi (`document.cookie`) jika atribut `HttpOnly` tidak diaktifkan.\n- Pembajakan akun melalui pengiriman request terautentikasi atas nama korban (mengubah email/password).\n- Defacement visual atau penyisipan form phishing palsu di dalam domain asli aplikasi.",
                'contoh_kode_rentan' => "<!-- RENTAN: Menampilkan input pengguna tanpa HTML Entity Encoding -->\n<div class=\"hasil-pencarian\">\n    Hasil pencarian untuk: {!! request('q') !!}\n</div>\n\n<script>\n    // RENTAN DOM XSS: Menggunakan innerHTML dari URL hash\n    const tab = decodeURIComponent(window.location.hash.substring(1));\n    document.getElementById('judul-tab').innerHTML = tab;\n</script>",
                'contoh_kode_aman' => "<!-- AMAN: Blade otomatis melakukan htmlspecialchars() dengan kurung kurawal ganda -->\n<div class=\"hasil-pencarian\">\n    Hasil pencarian untuk: {{ request('q') }}\n</div>\n\n<script>\n    // AMAN DOM: Gunakan textContent alih-alih innerHTML\n    const tab = decodeURIComponent(window.location.hash.substring(1));\n    document.getElementById('judul-tab').textContent = tab;\n</script>",
                'bahasa_kode' => 'html',
                'langkah_mitigasi' => [
                    'Gunakan Context-Aware Output Encoding (seperti sintaks {{ $data }} pada Laravel Blade atau textContent pada DOM JavaScript).',
                    'Jika aplikasi wajib menerima input rich-text HTML, bersihkan menggunakan library whitelist seperti DOMPurify atau HTMLPurifier.',
                    'Terapkan header HTTP Content-Security-Policy (CSP) untuk membatasi eksekusi inline script dan domain sumber skrip eksternal.',
                    'Tambahkan flag HttpOnly, Secure, dan SameSite=Lax/Strict pada seluruh cookie sesi autentikasi.',
                ],
                'referensi_standar' => ['CWE-79', 'OWASP A03:2021', 'CAPEC-86', 'CAPEC-591'],
                'poin_kunci' => [
                    'Selalu lakukan encoding saat output ditampilkan berdasarkan konteksnya (HTML body, atribut, JavaScript, atau CSS).',
                    'Hindari penggunaan innerHTML, outerHTML, dan syntax unescaped {!! !!} untuk data dari pengguna.',
                    'Content Security Policy (CSP) dan flag cookie HttpOnly merupakan pertahanan berlapis (Defense-in-Depth) wajib terhadap XSS.',
                ],
                'estimasi_baca' => 6,
                'rag_sources' => ['MITRE CWE-79 Cross-site Scripting', 'OWASP XSS Prevention Cheat Sheet'],
            ],
            [
                'judul'    => 'MITRE ATT&CK Framework: Pemetaan Taktik, Teknik, dan Prosedur (TTP) Penyerang',
                'kategori' => 'mitre_redteam',
                'tingkat'  => 'menengah',
                'ringkasan' => 'Basis pengetahuan global untuk memetakan perilaku kelompok penyerang siber di dunia nyata ke dalam matriks Taktik (tujuan penyerang) dan Teknik (cara pencapaiannya).',
                'konten_penjelasan' => "### Apa itu MITRE ATT&CK?\n**MITRE ATT&CK** (*Adversarial Tactics, Techniques, and Common Knowledge*) adalah kerangka kerja terstruktur yang mendokumentasikan perilaku penyerang siber berdasarkan observasi insiden nyata di seluruh dunia. Berbeda dengan daftar CVE yang berfokus pada titik celah perangkat lunak, MITRE ATT&CK berfokus pada **bagaimana penyerang bergerak** dari awal masuk hingga mencapai target akhir.\n\n### Struktur Utama Matriks Enterprise\n1. **Tactics (Taktik — \"Mengapa\")**: Merepresentasikan tujuan taktis penyerang pada setiap tahap operasi. Terdapat 14 taktik utama, mulai dari *Reconnaissance* (TA0043), *Initial Access* (TA0001), *Execution* (TA0002), *Persistence* (TA0003), *Privilege Escalation* (TA0004), *Defense Evasion* (TA0005), hingga *Exfiltration* (TA0010) dan *Impact* (TA0040).\n2. **Techniques & Sub-Techniques (Teknik — \"Bagaimana\")**: Metode spesifik yang digunakan penyerang untuk mencapai suatu taktik. Contohnya: di bawah taktik *Initial Access*, terdapat teknik **T1190 — Exploit Public-Facing Application**.\n3. **Procedures (Prosedur)**: Implementasi nyata teknik tersebut oleh grup APT tertentu atau malware spesifik.\n\n### Penggunaan di RedSim\nDalam **Red Team Lab** dan **Pemindai URL RedSim**, setiap temuan kerentanan dihubungkan ke kode teknik MITRE ATT&CK sehingga analis SOC dan pentester dapat memvisualisasikan rantai serangan (*Attack Path*) serta memprioritaskan deteksi di SIEM/EDR.",
                'contoh_kode_rentan' => "# Contoh Pola Serangan T1190 (Initial Access) -> T1059.004 (Unix Shell Execution)\n# Penyerang memanfaatkan endpoint upload file yang tidak memvalidasi ekstensi\nPOST /upload.php HTTP/1.1\nContent-Disposition: form-data; name=\"file\"; filename=\"shell.php\"\n\n<?php system(\$_GET['cmd']); ?>",
                'contoh_kode_aman' => "// Mitigasi T1190 pada upload file: Validasi MIME-type asli, rename file dengan UUID,\n// dan simpan di luar public webroot agar tidak dapat dieksekusi sebagai script.\n\$validated = \$request->validate([\n    'lampiran' => ['required', 'file', 'mimes:pdf,png,jpg', 'max:2048'],\n]);\n\$path = \$request->file('lampiran')->store('private/uploads');",
                'bahasa_kode' => 'php',
                'langkah_mitigasi' => [
                    'Gunakan matriks MITRE ATT&CK untuk memetakan cakupan aturan deteksi (Detection Coverage) pada log server dan WAF.',
                    'Prioritaskan penutupan teknik Initial Access seperti T1190 (Exploit Public-Facing Application) dan T1078 (Valid Accounts).',
                    'Simulasikan rantai serangan menggunakan kalkulator CVSS v3.1 dan Attack Path Simulator pada menu Red Team Lab.',
                ],
                'referensi_standar' => ['MITRE ATT&CK', 'TA0001', 'T1190', 'T1059', 'T1505.003'],
                'poin_kunci' => [
                    'Taktik menjelaskan tujuan tahapan serangan (Why), sedangkan Teknik menjelaskan metode teknisnya (How).',
                    'MITRE ATT&CK menjembatani komunikasi antara Red Team (simulasi serangan) dan Blue Team/SOC (deteksi & respons).',
                ],
                'estimasi_baca' => 5,
                'rag_sources' => ['MITRE ATT&CK Enterprise Matrix', 'RedSim Knowledge Base: Red Team Lab'],
            ],
            [
                'judul'    => 'Taksonomi Kerentanan Siber: Memahami Perbedaan CVE (NVD), CWE, CAPEC & CISA KEV',
                'kategori' => 'standar_framework',
                'tingkat'  => 'dasar',
                'ringkasan' => 'Panduan lengkap memahami bagaimana ekosistem keamanan siber global mengklasifikasikan kelemahan kode (CWE), pola serangan (CAPEC), insiden kerentanan produk (CVE), dan eksploitasi aktif (CISA KEV).',
                'konten_penjelasan' => "### Mengapa Ada Banyak Standar Identifikasi?\nDalam analisis keamanan modern dan sistem RAG RedSim, setiap kerentanan dipetakan menggunakan empat standar internasional yang saling terhubung:\n\n### 1. CWE (Common Weakness Enumeration)\n**CWE** adalah kamus **jenis kelemahan** pada arsitektur, desain, atau kode sumber perangkat lunak (bukan pada satu produk spesifik). Contoh:\n- `CWE-89`: SQL Injection\n- `CWE-79`: Cross-Site Scripting (XSS)\n- `CWE-22`: Path Traversal\n\n### 2. CVE (Common Vulnerabilities and Exposures) & NVD\n**CVE** adalah katalog **kerentanan spesifik yang ditemukan pada suatu versi produk nyata**. Setiap CVE kemudian dianalisis oleh **NVD (National Vulnerability Database)** milik NIST untuk diberikan skor keparahan **CVSS v3.1/v4.0**.\n- Contoh: `CVE-2021-44228` (Log4Shell pada Apache Log4j 2.x, dengan skor CVSS 10.0 Kritis).\n\n### 3. CAPEC (Common Attack Pattern Enumeration and Classification)\n**CAPEC** mendokumentasikan **pola serangan** dari sudut pandang penyerang untuk mengeksploitasi kelemahan CWE tertentu. Misalnya, untuk mengeksploitasi `CWE-287` (Improper Authentication), penyerang menggunakan pola `CAPEC-49` (Password Brute Forcing).\n\n### 4. CISA KEV (Known Exploited Vulnerabilities)\n**CISA KEV** adalah daftar otoritatif berisi CVE yang **terbukti sedang dieksploitasi secara aktif di dunia nyata** (*in the wild*). Meskipun sebuah CVE memiliki skor CVSS 7.5 (Tinggi), jika ia masuk ke dalam katalog CISA KEV, maka prioritas patching-nya harus dinaikkan menjadi **Darurat / Kritis**.",
                'contoh_kode_rentan' => null,
                'contoh_kode_aman' => null,
                'bahasa_kode' => 'json',
                'langkah_mitigasi' => [
                    'Gunakan kode CWE saat melakukan audit kode sumber (Analisis Kode) untuk memperbaiki akar masalah pemrograman.',
                    'Pantau kode CVE pada seluruh dependensi aplikasi (composer.json, package.json, image Docker) melalui menu CVE Intelligence.',
                    'Prioritaskan patching terlebih dahulu pada CVE yang berstatus terdaftar di CISA KEV atau memiliki exploit publik.',
                ],
                'referensi_standar' => ['NVD CVE', 'MITRE CWE', 'MITRE CAPEC', 'CISA KEV', 'CVSS v3.1'],
                'poin_kunci' => [
                    'CWE adalah kategori kelemahan kode, sedangkan CVE adalah insiden kerentanan spesifik pada suatu produk/versi.',
                    'CAPEC menjelaskan pola serangan yang memanfaatkan kelemahan CWE tersebut.',
                    'CISA KEV menandakan kerentanan yang sudah aktif dieksploitasi di lapangan dan wajib segera ditambal.',
                ],
                'estimasi_baca' => 5,
                'rag_sources' => ['NIST NVD CVE Dataset', 'MITRE CWE & CAPEC Taxonomy', 'CISA Known Exploited Vulnerabilities Catalog'],
            ],
            [
                'judul'    => 'OWASP Top 10 & HTTP Security Headers: Fondasi Pertahanan Aplikasi Web Modern',
                'kategori' => 'standar_framework',
                'tingkat'  => 'dasar',
                'ringkasan' => 'Standar kesadaran keamanan aplikasi web dari OWASP beserta konfigurasi header HTTP kritis (CSP, HSTS, X-Frame-Options) untuk mencegah eksploitasi di sisi browser.',
                'konten_penjelasan' => "### Sekilas OWASP Top 10 (Edisi 2021)\n**OWASP Top 10** adalah konsensus global mengenai sepuluh risiko keamanan paling kritis pada aplikasi web:\n- **A01: Broken Access Control** — Kegagalan membatasi hak akses pengguna (seperti IDOR atau akses halaman admin tanpa otorisasi).\n- **A02: Cryptographic Failures** — Penggunaan protokol tanpa enkripsi (HTTP polos), algoritma hash lemah (MD5/SHA1), atau kebocoran kunci rahasia.\n- **A03: Injection** — SQLi, XSS, Command Injection, dan LDAP Injection.\n- **A05: Security Misconfiguration** — Header keamanan yang absen, directory listing aktif, atau halaman debug yang terbuka ke publik.\n\n### Peran Penting HTTP Security Headers\nPada fitur **Pemindai URL RedSim**, salah satu pemeriksaan utama adalah audit konfigurasi HTTP Response Headers. Header ini menginstruksikan browser pengguna untuk mengaktifkan proteksi bawaan:\n1. **Strict-Transport-Security (HSTS)**: Memaksa browser hanya berkomunikasi melalui HTTPS.\n2. **Content-Security-Policy (CSP)**: Membatasi sumber script, style, dan koneksi yang diizinkan berjalan di halaman.\n3. **X-Frame-Options / frame-ancestors**: Mencegah halaman web dibungkus dalam `<iframe>` berbahaya (*Clickjacking*).\n4. **X-Content-Type-Options: nosniff**: Mencegah browser menebak-nebak MIME type file (*MIME Sniffing*).",
                'contoh_kode_rentan' => "# Konfigurasi Nginx tanpa Security Headers dan masih mengekspos versi server\nserver {\n    listen 80;\n    server_name example.com;\n    # server_tokens secara default ON (membocorkan versi Nginx di header Server)\n}",
                'contoh_kode_aman' => "# Konfigurasi Nginx yang diperkeras dengan HTTP Security Headers\nserver {\n    listen 443 ssl http2;\n    server_tokens off;\n\n    add_header Strict-Transport-Security \"max-age=31536000; includeSubDomains\" always;\n    add_header X-Frame-Options \"SAMEORIGIN\" always;\n    add_header X-Content-Type-Options \"nosniff\" always;\n    add_header Referrer-Policy \"strict-origin-when-cross-origin\" always;\n}",
                'bahasa_kode' => 'nginx',
                'langkah_mitigasi' => [
                    'Aktifkan HSTS, X-Frame-Options, X-Content-Type-Options, dan Referrer-Policy di level reverse proxy (Nginx/Cloudflare) atau middleware aplikasi.',
                    'Matikan eksposur versi web server dan runtime (server_tokens off di Nginx dan expose_php = Off di php.ini).',
                    'Uji postur header secara berkala menggunakan Pemindai URL RedSim (Mode Cepat maupun Lengkap).',
                ],
                'referensi_standar' => ['OWASP A01:2021', 'OWASP A05:2021', 'CWE-16', 'CWE-1021'],
                'poin_kunci' => [
                    'Broken Access Control (A01) dan Security Misconfiguration (A05) adalah temuan paling umum pada aplikasi web.',
                    'HTTP Security Headers memberikan perlindungan instan terhadap Clickjacking, MIME sniffing, dan downgrade HTTPS.',
                ],
                'estimasi_baca' => 5,
                'rag_sources' => ['OWASP Top 10:2021', 'OWASP Secure Headers Project'],
            ],
            [
                'judul'    => 'Server-Side Request Forgery (SSRF): Eksploitasi Jaringan Internal & Metadata Cloud',
                'kategori' => 'kerentanan_web',
                'tingkat'  => 'menengah',
                'ringkasan' => 'Kerentanan di mana penyerang memanipulasi server aplikasi untuk mengirimkan permintaan HTTP ke jaringan internal (localhost) atau endpoint metadata cloud seperti AWS/GCP.',
                'konten_penjelasan' => "### Konsep Dasar SSRF\n**Server-Side Request Forgery (SSRF)** terjadi ketika aplikasi web mengambil sumber daya dari URL eksternal berdasarkan input yang diberikan pengguna (misalnya fitur pratinjau tautan, webhook, import gambar dari URL, atau PDF generator) tanpa memvalidasi alamat tujuan secara ketat.\n\n### Mengapa SSRF Sangat Berbahaya?\nServer aplikasi biasanya berada di balik firewall dan memiliki akses kepercayaan langsung ke layanan internal yang tidak terekspos ke internet publik:\n1. **Pemindaian Port & Layanan Internal**: Penyerang memaksa server mengakses `http://127.0.0.1:6379` (Redis), `http://localhost:8080` (panel admin internal), atau database internal.\n2. **Pencurian Kredensial Cloud (IMDS)**: Pada infrastruktur cloud (AWS, GCP, Azure), alamat `http://169.254.169.254/latest/meta-data/` menyediakan token IAM sementara milik instance server. Jika aplikasi rentan SSRF, penyerang dapat membaca token tersebut dan mengambil alih akun cloud.\n3. **Bypass Kualitas Validasi Awal**: Penyerang sering mengakali filter string sederhana menggunakan representasi IP desimal/oktal, IPv6 (`[::1]`), atau teknik **DNS Rebinding**.",
                'contoh_kode_rentan' => "// RENTAN: Mengambil konten langsung dari URL input pengguna tanpa validasi IP tujuan\npublic function fetchAvatar(Request \$request)\n{\n    \$url = \$request->input('avatar_url');\n    // Attacker dapat mengirim: http://169.254.169.254/latest/meta-data/iam/security-credentials/\n    \$imageContent = file_get_contents(\$url);\n    return response(\$imageContent)->header('Content-Type', 'image/png');\n}",
                'contoh_kode_aman' => "// AMAN: Validasi skema HTTPS, resolusi DNS, dan blokir rentang IP Privat / Loopback / Link-Local\npublic function fetchAvatar(Request \$request)\n{\n    \$url = \$request->input('avatar_url');\n    \$parsed = parse_url(\$url);\n    if (!in_array(\$parsed['scheme'] ?? '', ['https'], true) || empty(\$parsed['host'])) {\n        abort(422, 'Skema URL tidak valid.');\n    }\n    \$ip = gethostbyname(\$parsed['host']);\n    if (!filter_var(\$ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {\n        abort(403, 'Akses ke alamat jaringan internal ditolak.');\n    }\n    \$response = Http::timeout(5)->withoutRedirecting()->get(\$url);\n    return response(\$response->body(), 200);\n}",
                'bahasa_kode' => 'php',
                'langkah_mitigasi' => [
                    'Tolak seluruh alamat IP dalam rentang privat (RFC 1918), loopback (127.0.0.0/8, ::1), dan link-local metadata cloud (169.254.169.254) setelah melakukan resolusi DNS.',
                    'Matikan fitur automatic HTTP redirect (withoutRedirecting) agar penyerang tidak melompat dari domain publik ke IP internal melalui HTTP 302.',
                    'Gunakan whitelist domain yang diizinkan jika aplikasi hanya perlu berkomunikasi dengan mitra API tertentu.',
                    'Aktifkan IMDSv2 pada server cloud yang mewajibkan sesi token PUT sebelum membaca metadata instance.',
                ],
                'referensi_standar' => ['CWE-918', 'OWASP A10:2021', 'CAPEC-664', 'MITRE T1190'],
                'poin_kunci' => [
                    'SSRF mengubah server aplikasi menjadi proxy untuk menyerang layanan di dalam jaringan internal.',
                    'Filter berbasis regex URL saja tidak cukup; selalu periksa hasil resolusi IP menggunakan FILTER_FLAG_NO_PRIV_RANGE dan FILTER_FLAG_NO_RES_RANGE.',
                ],
                'estimasi_baca' => 7,
                'rag_sources' => ['OWASP Top 10 A10:2021 Server-Side Request Forgery', 'MITRE CWE-918 SSRF'],
            ],
            [
                'judul'    => 'Keamanan Autentikasi Modern: Hashing Password (Argon2id/Bcrypt) & Kelemahan JWT',
                'kategori' => 'kriptografi',
                'tingkat'  => 'menengah',
                'ringkasan' => 'Praktik terbaik penyimpanan kredensial dengan fungsi hash adaptif serta pencegahan celah fatal pada JSON Web Token (algoritma none, brute-force secret, dan penyalahgunaan penyimpanan token).',
                'konten_penjelasan' => "### Penyimpanan Kata Sandi yang Aman\nAlgoritma hash cepat seperti **MD5**, **SHA-1**, atau bahkan **SHA-256 tanpa key stretching** tidak boleh digunakan untuk menyimpan kata sandi karena GPU modern dapat menghitung miliaran hash per detik. Standar industri mewajibkan algoritma hash adaptif yang lambat secara terukur dan memakai *salt* unik per pengguna:\n- **Argon2id** (Pemenang Password Hashing Competition, tahan terhadap serangan GPU dan side-channel memory).\n- **Bcrypt** (Standar bawaan Laravel dengan cost factor $\\ge 12$).\n\n### Celah Umum pada Implementasi JSON Web Token (JWT)\n1. **Serangan `alg: none`**: Library JWT lama atau yang salah konfigurasi menerima token tanpa tanda tangan jika header diubah menjadi `{\"alg\": \"none\"}`.\n2. **Kunci Rahasia HMAC Lemah**: Jika algoritma `HS256` menggunakan secret pendek, penyerang dapat melakukan *offline brute-force* menggunakan `hashcat` tanpa berinteraksi dengan server.\n3. **Algorithm Confusion (RS256 ke HS256)**: Penyerang menandatangani token menggunakan kunci publik RSA server sebagai secret simetris HMAC.\n4. **Penyimpanan di `localStorage`**: Menyimpan JWT di `localStorage` membuat token dapat dicuri sepenuhnya jika terjadi satu celah XSS.",
                'contoh_kode_rentan' => "// RENTAN: Menggunakan MD5 untuk password dan memverifikasi JWT tanpa mengunci algoritma\n\$hash = md5(\$request->password);\n\n// RENTAN: Dekode payload JWT secara manual dari base64 tanpa verifikasi signature!\n\$parts = explode('.', \$bearerToken);\n\$payload = json_decode(base64_decode(\$parts[1]), true);\nif (\$payload['role'] === 'admin') {\n    // Privilege escalation fatal!\n}",
                'contoh_kode_aman' => "// AMAN: Gunakan Hash::make (Bcrypt/Argon2id) & verifikasi signature dengan waktu konstan\nuse Illuminate\\Support\\Facades\\Hash;\n\n\$passwordHash = Hash::make(\$request->password);\n\nif (Hash::check(\$inputPassword, \$user->password)) {\n    // Autentikasi valid\n}",
                'bahasa_kode' => 'php',
                'langkah_mitigasi' => [
                    'Gunakan Argon2id atau Bcrypt (cost >= 12) untuk seluruh penyimpanan kata sandi pengguna.',
                    'Selalu kunci algoritma verifikasi JWT secara eksplisit di sisi server dan gunakan secret dengan entropi minimal 256-bit.',
                    'Simpan token sesi pada cookie HttpOnly + Secure + SameSite, serta batasi masa berlaku token (short-lived access token).',
                ],
                'referensi_standar' => ['CWE-287', 'CWE-327', 'CWE-916', 'OWASP A02:2021', 'OWASP A07:2021'],
                'poin_kunci' => [
                    'Jangan pernah menggunakan MD5 atau SHA-1 untuk menyimpan password pengguna.',
                    'Payload JWT hanya di-encode Base64URL (bukan dienkripsi); keamanannya bergantung penuh pada verifikasi signature di server.',
                ],
                'estimasi_baca' => 6,
                'rag_sources' => ['OWASP Password Storage Cheat Sheet', 'MITRE CWE-287 Improper Authentication'],
            ],
            [
                'judul'    => 'Web Defacement & Pemantauan Integritas Berkelanjutan (DOM Baseline & Anti-Alert Fatigue)',
                'kategori' => 'dfir_soc',
                'tingkat'  => 'menengah',
                'ringkasan' => 'Metode mendeteksi perusakan tampilan situs web (Web Defacement) secara dini menggunakan perbandingan baseline struktur DOM, tanda tangan kata kunci, dan manajemen alert SOC.',
                'konten_penjelasan' => "### Anatomi Serangan Web Defacement\n**Web Defacement** adalah serangan di mana pihak tidak berwenang mengubah tampilan visual atau konten halaman situs web (sering kali meninggalkan pesan klaim kelompok peretas seperti *\"Hacked by...\"*, *\"Owned by...\"*, atau menyisipkan skrip judi online / *SEO poisoning*).\n\nSerangan ini umumnya berawal dari:\n- Eksploitasi plugin CMS atau framework yang belum ditambal (**MITRE T1190**).\n- Kebocoran kredensial panel admin atau FTP/SSH (**MITRE T1078**).\n- Penyisipan *Web Shell* tersembunyi (**MITRE T1505.003**) yang kemudian memodifikasi file `index.php` atau halaman sub-menu.\n\n### Mengapa Monitoring Hanya di Halaman Utama Tidak Cukup?\nPenyerang modern sering kali menghindari modifikasi pada halaman beranda (`/`) agar tidak langsung disadari oleh pemilik situs, melainkan menyisipkan halaman defacement atau *backlink* tersembunyi pada sub-halaman seperti `/tentang`, `/profil`, atau `/galeri`. Oleh karena itu, sistem **Monitor Aktif RedSim** menggunakan pendekatan **Multi-Page Hybrid Watchlist** (memantau halaman utama sekaligus sub-halaman penting yang ditemukan melalui `sitemap.xml` dan tautan internal).\n\n### Deteksi Berbasis Baseline & Pencegahan Alert Fatigue\n1. **Perbandingan Baseline Statis & Struktur DOM**: Sistem menyimpan snapshot referensi ketika situs dalam kondisi sehat, lalu membandingkan persentase perubahan teks statis dan struktur tag HTML secara berkala.\n2. **State Fingerprint Deduplication**: Dalam operasional SOC, mengirimkan notifikasi WhatsApp berulang-ulang setiap 15 menit untuk kondisi defacement yang sama akan memicu *Alert Fatigue* (kelelahan operator). Sistem yang baik hanya mengirim notifikasi instan saat terjadi **transisi state baru**, sambil tetap melanjutkan pengecekan berkala hingga insiden dipulihkan.",
                'contoh_kode_rentan' => "# Indikator umum file index.php yang telah disusupi skrip defacement / cloaking\n<?php\nif (preg_match('/(googlebot|bingbot)/i', \$_SERVER['HTTP_USER_AGENT'])) {\n    echo file_get_contents('https://malicious-seo-payload.example/inject.html');\n    exit;\n}\n?>",
                'contoh_kode_aman' => "# Pemeriksaan integritas file di server produksi menggunakan sha256sum atau git status\n$ git status --porcelain\n$ find ./public ./resources/views -type f -mtime -1 -ls\n# Pastikan permission direktori webroot bersifat read-only bagi proses php-fpm",
                'bahasa_kode' => 'bash',
                'langkah_mitigasi' => [
                    'Daftarkan hingga 5 halaman krusial (termasuk halaman utama dan sub-halaman profil/login) pada fitur Monitor Aktif RedSim.',
                    'Saat menerima Alert Integritas, periksa halaman yang berubah pada detail alert, isolasi webshell di server, dan kembalikan file dari repositori Git bersih.',
                    'Setelah situs selesai dipulihkan dan diverifikasi aman, lakukan Pembaruan Baseline pada dashboard Monitor Aktif.',
                ],
                'referensi_standar' => ['MITRE T1565.001', 'MITRE T1505.003', 'CWE-434', 'NIST SP 800-61'],
                'poin_kunci' => [
                    'Defacement tidak selalu terjadi di halaman utama (/); memantau sub-halaman utama sangat penting untuk mendeteksi defacement parsial.',
                    'Deduplikasi berbasis sidik jari status (State Fingerprint) memastikan tim SOC mendapat peringatan instan tanpa spam berulang.',
                ],
                'estimasi_baca' => 6,
                'rag_sources' => ['MITRE ATT&CK T1565.001 Stored Data Manipulation', 'RedSim Knowledge Base: Monitor Aktif & Alert Integritas'],
            ],
        ];

        foreach ($defaults as $item) {
            self::create(array_merge($item, [
                'slug'     => self::generateUniqueSlug($item['judul']),
                'is_aktif' => true,
            ]));
        }
    }
}
