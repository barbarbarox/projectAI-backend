<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Simulasi Serangan (Teks) — {{ $simulasi->nama_skenario }}</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'DejaVu Sans', sans-serif;
    color: #111827;
    background: #ffffff;
    font-size: 10px;
    line-height: 1.55;
    padding: 20px 24px;
}

/* Header dokumen cetak formal */
.doc-header {
    border-bottom: 2px solid #dc2626;
    padding-bottom: 12px;
    margin-bottom: 14px;
}
.doc-kicker {
    font-size: 8.5px;
    font-weight: bold;
    color: #b91c1c;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    margin-bottom: 3px;
}
.doc-title {
    font-size: 16px;
    font-weight: bold;
    color: #111827;
    margin-bottom: 4px;
}
.doc-meta {
    font-size: 9px;
    color: #4b5563;
}
.doc-meta span {
    margin-right: 14px;
}

/* Kotak peringatan edukatif */
.notice-box {
    background: #fffbeb;
    border: 1px solid #fcd34d;
    border-left: 3px solid #d97706;
    padding: 8px 10px;
    margin-bottom: 14px;
    font-size: 9px;
    color: #78350f;
}

/* Ringkasan Tabel */
.meta-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 16px;
}
.meta-table th, .meta-table td {
    border: 1px solid #d1d5db;
    padding: 6px 8px;
    text-align: left;
    font-size: 9.5px;
    vertical-align: top;
}
.meta-table th {
    background: #f3f4f6;
    color: #374151;
    font-weight: bold;
    width: 22%;
}

/* Judul bagian */
.sec-title {
    font-size: 12px;
    font-weight: bold;
    color: #111827;
    border-left: 3px solid #dc2626;
    padding-left: 8px;
    margin: 16px 0 8px 0;
    text-transform: uppercase;
}

/* Blok tahap berbasis teks */
.stage-block {
    border: 1px solid #d1d5db;
    padding: 10px 12px;
    margin-bottom: 14px;
    page-break-inside: avoid;
    background: #ffffff;
}
.stage-head {
    border-bottom: 1px solid #e5e7eb;
    padding-bottom: 6px;
    margin-bottom: 8px;
}
.stage-name {
    font-size: 11px;
    font-weight: bold;
    color: #111827;
}
.stage-submeta {
    font-size: 8.5px;
    color: #4b5563;
    margin-top: 2px;
}
.badge {
    display: inline-block;
    padding: 1px 6px;
    font-size: 8px;
    font-weight: bold;
    border: 1px solid #d1d5db;
    background: #f9fafb;
    color: #374151;
}
.badge-verified {
    background: #ecfdf5;
    border-color: #6ee7b7;
    color: #065f46;
}
.badge-scenario {
    background: #fffbeb;
    border-color: #fcd34d;
    color: #92400e;
}

.label-sm {
    font-size: 9px;
    font-weight: bold;
    color: #374151;
    margin-top: 7px;
    margin-bottom: 3px;
}
.prose {
    font-size: 9.5px;
    color: #1f2937;
    margin-bottom: 6px;
}

/* Blok teks teknis polos (pengganti UI grafis) */
.plain-code {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    padding: 7px 9px;
    font-family: 'DejaVu Sans Mono', monospace;
    font-size: 8.5px;
    line-height: 1.45;
    color: #0f172a;
    white-space: pre-wrap;
    word-break: break-all;
    margin-bottom: 6px;
}

.finding-box {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-left: 3px solid #16a34a;
    padding: 6px 9px;
    font-size: 9.5px;
    color: #14532d;
    margin-top: 6px;
}

.impact-box {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-left: 3px solid #dc2626;
    padding: 8px 10px;
    font-size: 9.5px;
    color: #7f1d1d;
    margin: 8px 0;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    margin: 6px 0;
}
.data-table th, .data-table td {
    border: 1px solid #d1d5db;
    padding: 4px 6px;
    font-size: 8.5px;
    text-align: left;
    vertical-align: top;
}
.data-table th {
    background: #f3f4f6;
    font-weight: bold;
}

ul.clean-list, ol.clean-list {
    padding-left: 18px;
    font-size: 9.5px;
    margin-top: 4px;
    margin-bottom: 8px;
}
ul.clean-list li, ol.clean-list li {
    margin-bottom: 3px;
}
</style>
</head>
<body>

@php
    $temuan = $simulasi->temuan;
    $executedCount = count($langkahList ?? []);
    $totalPlanned = count($stagePlan ?? []);
@endphp

<div class="doc-header">
    <div class="doc-kicker">REDSIM · DOKUMENTASI SIMULASI SERANGAN BERBASIS TEKS</div>
    <div class="doc-title">{{ $simulasi->nama_skenario }}</div>
    <div class="doc-meta">
        <span><strong>Target:</strong> {{ $scan->target ?? $scan->nama_file }}</span>
        <span><strong>Tanggal:</strong> {{ now()->format('d/m/Y H:i') }} WIB</span>
        <span><strong>ID Simulasi:</strong> {{ substr((string) $simulasi->id, 0, 8) }}</span>
    </div>
</div>

<div class="notice-box">
    <strong>Catatan Edukatif:</strong> Dokumen ini disusun dalam format teks murni berdasarkan data hasil pemindaian target pada platform RedSim. Seluruh skenario simulasi dijalankan secara terisolasi untuk tujuan edukasi keamanan dan analisis mitigasi — bukan merupakan bukti serangan langsung terhadap sistem produksi.
</div>

<table class="meta-table">
    <tr>
        <th>Nama Skenario</th>
        <td>{{ $simulasi->nama_skenario }}</td>
        <th>Kemungkinan / Dampak</th>
        <td>{{ $simulasi->skor_kemungkinan }}/10 &nbsp;|&nbsp; {{ $simulasi->skor_dampak }}/10</td>
    </tr>
    <tr>
        <th>Profil Penyerang</th>
        <td>{{ str_replace('_', ' ', ucfirst($simulasi->profil_penyerang ?? 'Penyerang Oportunistik')) }}</td>
        <th>Tahap Dijalankan</th>
        <td>{{ $executedCount }} dari {{ $totalPlanned > 0 ? $totalPlanned : $executedCount }} tahap</td>
    </tr>
    @if($temuan)
    <tr>
        <th>Temuan Terkait</th>
        <td><strong>[{{ strtoupper($temuan->tingkat_keparahan) }}]</strong> {{ $temuan->judul }}</td>
        <th>Referensi &amp; Lokasi</th>
        <td>{{ $temuan->cwe_id ?: '-' }} {{ $temuan->cve_id ? '· ' . $temuan->cve_id : '' }}<br>{{ $temuan->lokasi ?: '-' }}</td>
    </tr>
    @endif
</table>

<div class="sec-title">Narasi Eksekutif Skenario</div>
<p class="prose">{{ $simulasi->narasi_eksekutif ?: '-' }}</p>

<div class="sec-title">Dokumentasi Eksekusi Simulasi Per Tahap (Teks)</div>

@forelse($langkahList as $idx => $langkah)
    @php
        $evType = $langkah['evidence_type'] ?? 'generated_scenario';
        $burp = is_array($langkah['burp_artifacts'] ?? null) ? $langkah['burp_artifacts'] : [];
    @endphp
    <div class="stage-block">
        <div class="stage-head">
            <div class="stage-name">
                Tahap {{ $langkah['nomor'] ?? ($idx + 1) }}: {{ $langkah['judul'] ?? '-' }}
                &nbsp;
                @if($evType === 'verified_raw')
                    <span class="badge badge-verified">Berbasis Data Scan</span>
                @else
                    <span class="badge badge-scenario">Skenario Ilustratif AI</span>
                @endif
            </div>
            <div class="stage-submeta">
                <strong>MITRE ATT&amp;CK:</strong> {{ $langkah['fase_attck'] ?? '-' }} &nbsp;|&nbsp;
                <strong>Tipe Fase:</strong> {{ strtoupper($langkah['tipe'] ?? '-') }}
                @if(!empty($langkah['executed_at']))
                    &nbsp;|&nbsp; <strong>Waktu:</strong> {{ $langkah['executed_at'] }}
                @endif
            </div>
        </div>

        @if(!empty($langkah['komentar_operator']))
            <p class="prose" style="color:#4b5563;font-style:italic;">Catatan Analis: {{ $langkah['komentar_operator'] }}</p>
        @endif

        @if(!empty($langkah['narasi_tahap']))
            <div class="label-sm">Penjelasan Teknis Tahap:</div>
            <p class="prose">{{ $langkah['narasi_tahap'] }}</p>
        @endif

        {{-- Log perintah CLI dalam teks biasa --}}
        @if(!empty($langkah['baris_terminal']) && is_array($langkah['baris_terminal']))
            <div class="label-sm">Log Perintah &amp; Keluaran Pengujian (Teks):</div>
            <div class="plain-code">@foreach($langkah['baris_terminal'] as $baris){{ ($baris['tipe'] ?? '') === 'command' ? '$ ' : '' }}{{ $baris['teks'] ?? '' }}
@endforeach</div>
        @endif

        {{-- Transaksi HTTP (Proxy / Repeater) dalam teks polos --}}
        @if(!empty($burp['http_items']) && is_array($burp['http_items']))
            <div class="label-sm">Transaksi HTTP Tercatat:</div>
            @foreach(array_slice($burp['http_items'], 0, 2) as $httpItem)
                <p class="prose" style="margin-bottom:2px;">
                    <strong>{{ $httpItem['method'] ?? 'GET' }} {{ $httpItem['url'] ?? '/' }}</strong> (Status {{ $httpItem['status'] ?? 200 }}) — {{ $httpItem['note'] ?? '' }}
                </p>
                @if(!empty($httpItem['request_raw']))
                    <div class="plain-code">[Permintaan HTTP]
{{ $httpItem['request_raw'] }}</div>
                @endif
                @if(!empty($httpItem['response_raw']))
                    <div class="plain-code">[Respons HTTP]
{{ $httpItem['response_raw'] }}</div>
                @endif
            @endforeach
        @endif

        @if(!empty($burp['repeater_item']['request_raw']))
            <div class="label-sm">Simulasi Modifikasi Permintaan HTTP (Repeater):</div>
            <p class="prose" style="margin-bottom:2px;">{{ $burp['repeater_item']['note'] ?? '' }}</p>
            <div class="plain-code">[Permintaan Uji]
{{ $burp['repeater_item']['request_raw'] }}

[Respons Simulasi ({{ $burp['repeater_item']['status_text'] ?? '200 OK' }})]
{{ $burp['repeater_item']['response_raw'] ?? '' }}</div>
        @endif

        {{-- Kasus Fuzzing Payload Intruder --}}
        @if(!empty($burp['intruder_attack']['cases']) && is_array($burp['intruder_attack']['cases']))
            <div class="label-sm">Matriks Pengujian Payload ({{ $burp['intruder_attack']['attack_name'] ?? 'Intruder' }}):</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Payload / Sampel</th>
                        <th>Status</th>
                        <th>Panjang</th>
                        <th>Observasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($burp['intruder_attack']['cases'] as $c)
                    <tr>
                        <td>{{ $c['idx'] ?? '-' }}</td>
                        <td style="font-family:'DejaVu Sans Mono',monospace;">{{ $c['payload'] ?? '-' }}</td>
                        <td>{{ $c['status'] ?? '-' }}</td>
                        <td>{{ $c['length'] ?? '-' }} B</td>
                        <td>{{ $c['observation'] ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- Decoder / Comparer / Browser dalam format teks --}}
        @if(!empty($burp['decoder_sample']['input']))
            <div class="label-sm">Analisis Encoding / Parameter:</div>
            <div class="plain-code">Input ({{ $burp['decoder_sample']['encoding_hint'] ?? 'PLAIN' }}): {{ $burp['decoder_sample']['input'] }}
Hasil Decode: {{ $burp['decoder_sample']['decoded_preview'] ?? '-' }}
Keterangan: {{ $burp['decoder_sample']['note'] ?? '' }}</div>
        @endif

        @if(!empty($burp['comparer_pair']['raw_a']) || !empty($burp['comparer_pair']['raw_b']))
            <div class="label-sm">Perbandingan Baseline vs Hasil Uji:</div>
            <p class="prose">{{ $burp['comparer_pair']['summary'] ?? '' }}</p>
            <div class="plain-code">[A: {{ $burp['comparer_pair']['label_a'] ?? 'Baseline' }}]
{{ $burp['comparer_pair']['raw_a'] ?? '' }}

[B: {{ $burp['comparer_pair']['label_b'] ?? 'Uji' }}]
{{ $burp['comparer_pair']['raw_b'] ?? '' }}</div>
        @endif

        @if(!empty($langkah['browser_preview']['injected_payload']) || !empty($langkah['browser_preview']['alert_triggered']))
            <div class="label-sm">Observasi Perilaku Sisi Klien / Browser (Teks):</div>
            <div class="prose">
                URL Uji: <span style="font-family:'DejaVu Sans Mono',monospace;">{{ $langkah['browser_preview']['url'] ?? '-' }}</span><br>
                @if(!empty($langkah['browser_preview']['injected_payload']))
                    Payload Input: <span style="font-family:'DejaVu Sans Mono',monospace;">{{ $langkah['browser_preview']['injected_payload'] }}</span><br>
                @endif
                Hasil Observasi: {{ $langkah['browser_preview']['response_note'] ?? '-' }}
            </div>
        @endif

        @if(!empty($langkah['kode_poc']['code']))
            <div class="label-sm">Cuplikan Skrip / PoC ({{ $langkah['kode_poc']['filename'] ?? 'poc' }}):</div>
            <div class="plain-code">{{ $langkah['kode_poc']['code'] }}</div>
        @endif

        @if(!empty($langkah['temuan_kunci']))
            <div class="finding-box">
                <strong>Temuan Kunci Tahap:</strong> {{ $langkah['temuan_kunci'] }}
                @if(!empty($langkah['mitigasi_tahap']))
                    <br><strong>Saran Pencegahan Tahap:</strong> {{ $langkah['mitigasi_tahap'] }}
                @endif
            </div>
        @endif
    </div>
@empty
    <p class="prose">Belum ada tahap simulasi yang dijalankan.</p>
@endforelse

@if($executedCount < $totalPlanned)
    <div class="notice-box" style="background:#f9fafb;border-color:#d1d5db;border-left-color:#6b7280;color:#374151;">
        <strong>Catatan Kelengkapan:</strong> Pengguna menghentikan simulasi pada Tahap {{ $executedCount }}. Tahap lanjutan yang belum dijalankan:
        @php
            $executedNums = collect($langkahList)->pluck('nomor')->filter()->map(fn($n) => (int) $n)->all();
            $remaining = collect($stagePlan)->filter(fn($s) => !in_array((int) $s['nomor'], $executedNums, true));
        @endphp
        {{ $remaining->map(fn($s) => 'Tahap ' . $s['nomor'] . ' (' . $s['judul'] . ')')->implode(', ') }}.
    </div>
@endif

<div class="sec-title">Analisis Dampak &amp; Rekomendasi Mitigasi</div>

<p class="prose"><strong>Ringkasan Hasil Simulasi:</strong><br>{{ $summary['ringkasan_simulasi'] ?? '-' }}</p>

<div class="impact-box">
    <strong>Analisis Dampak Potensial:</strong><br>{{ $summary['analisis_dampak'] ?? '-' }}
</div>

<p class="prose">
    <strong>Vektor Serangan Utama:</strong> {{ $summary['vektor_serangan_utama'] ?? '-' }}<br>
    <strong>Tingkat Kesulitan Eksploitasi:</strong> {{ ucfirst(str_replace('_', ' ', $summary['tingkat_kesulitan'] ?? 'Sedang')) }}
</p>

<div class="label-sm">Rekomendasi Mitigasi Prioritas:</div>
<ul class="clean-list">
    @if(!empty($summary['rekomendasi_mitigasi']) && is_array($summary['rekomendasi_mitigasi']))
        @foreach($summary['rekomendasi_mitigasi'] as $mitigasi)
            <li>{{ $mitigasi }}</li>
        @endforeach
    @else
        <li>Lakukan hardening konfigurasi sesuai panduan temuan utama.</li>
    @endif
</ul>

<div class="sec-title">Narasi Teknis &amp; Pemetaan Standar</div>
@if($simulasi->narasi_teknis)
    <p class="prose">{{ $simulasi->narasi_teknis }}</p>
@endif

<table class="meta-table" style="margin-top:8px;">
    <tr>
        <th style="width:50%;">Pemetaan MITRE ATT&amp;CK</th>
        <th style="width:50%;">Rencana Rantai Serangan</th>
    </tr>
    <tr>
        <td>
            @if(is_array($simulasi->fase_attck) && count($simulasi->fase_attck) > 0)
                <ul class="clean-list" style="margin:0;">
                    @foreach($simulasi->fase_attck as $fase)
                        <li>{{ $fase }}</li>
                    @endforeach
                </ul>
            @else
                <span>-</span>
            @endif
        </td>
        <td>
            @if(is_array($simulasi->rantai_serangan) && count($simulasi->rantai_serangan) > 0)
                <ol class="clean-list" style="margin:0;">
                    @foreach($simulasi->rantai_serangan as $r)
                        <li>{{ $r }}</li>
                    @endforeach
                </ol>
            @else
                <span>-</span>
            @endif
        </td>
    </tr>
</table>

</body>
</html>
