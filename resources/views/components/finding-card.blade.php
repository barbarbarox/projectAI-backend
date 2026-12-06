@props(['temuan'])

@php
    // Severity border color helper using CSS custom properties
    $sevBorder = fn($s) => match(strtolower($s ?? '')) {
        'kritis','critical' => 'var(--rs-sev-critical)',
        'tinggi','high'     => 'var(--rs-sev-high)',
        'sedang','medium'   => 'var(--rs-sev-medium)',
        'rendah','low'      => 'var(--rs-sev-low)',
        default             => 'var(--rs-sev-info)',
    };

    $agreement = $temuan->ml_predicted_severity
        ? strtolower($temuan->ml_predicted_severity) === match(strtolower($temuan->tingkat_keparahan ?? '')) {
            'kritis' => 'critical', 'tinggi' => 'high',
            'sedang' => 'medium',  'rendah' => 'low',
            default  => strtolower($temuan->tingkat_keparahan ?? '')
          }
        : false;

    $llmLabel = match(strtolower($temuan->tingkat_keparahan ?? '')) {
        'kritis' => 'Critical', 'tinggi' => 'High',
        'sedang' => 'Medium',  'rendah' => 'Low', 'info' => 'Info',
        default  => $temuan->tingkat_keparahan ?? '-'
    };

    $cvss     = $temuan->cvss_detail;
    $cvssTone = $cvss['tone'];
    $cvssPct  = min(100, max(0, ((float) $cvss['score'] / 10) * 100));
    $showSummarySeparately = trim((string) $cvss['penjelasan']) !== trim((string) $cvss['summary_id']);
@endphp

<div style="border-radius:var(--rs-r-lg);background:var(--rs-surface-1);border:1px solid var(--rs-border);border-left:3px solid {{ $cvssTone['color'] }};overflow:hidden;" x-data="{ buka: false }">
    <button @click="buka = !buka" class="w-full text-left" style="padding:0.875rem 1rem;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.5rem;transition:background 0.15s;" onmouseover="this.style.background='color-mix(in srgb, var(--rs-surface-2) 60%, transparent)'" onmouseout="this.style.background='transparent'">
        <div style="display:flex;align-items:center;gap:0.625rem;flex:1 1 200px;min-width:0;">
            <x-rs-severity-chip :severity="$temuan->tingkat_keparahan" />
            <div style="min-width:0;flex:1;">
                <p style="font-size:0.875rem;font-weight:500;color:var(--rs-text);overflow-wrap:anywhere;word-break:break-word;" class="line-clamp-2 sm:truncate">{{ $temuan->judul }}</p>
                <p style="font-size:0.75rem;color:var(--rs-text-3);margin-top:0.125rem;display:flex;flex-wrap:wrap;gap:0.375rem;align-items:center;">
                    @if($temuan->cwe_id) <span class="font-mono">{{ $temuan->cwe_id }}</span> @endif
                    @if($temuan->cve_id)
                        <a href="{{ route('analisis.cve-intel') }}?cve={{ urlencode($temuan->cve_id) }}"
                           target="_blank"
                           @click.stop
                           style="color:var(--rs-red-400);font-family:var(--rs-font-mono);font-weight:500;display:inline-flex;align-items:center;gap:0.125rem;transition:color 0.15s;text-decoration:none;"
                           onmouseover="this.style.textDecoration='underline'"
                           onmouseout="this.style.textDecoration='none'"
                           title="Buka di CVE Intelligence Dashboard">
                           {{ $temuan->cve_id }}
                           <svg style="width:0.625rem;height:0.625rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                         </a>
                    @endif
                    <span class="hidden md:inline-block font-mono" style="font-size:0.6875rem;color:var(--rs-text-3);padding:0.0625rem 0.375rem;border-radius:var(--rs-r-xs);background:var(--rs-surface-2);border:1px solid var(--rs-border-subtle);max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $cvss['vector_string'] }}</span>
                </p>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:0.5rem;flex-shrink:0;margin-left:auto;justify-content:flex-end;">
            {{-- Badge Skor CVSS v3.1 Terpisah (langsung terlihat pada header temuan) --}}
            <span class="rs-cvss-pill rs-tabular"
                  style="background:{{ $cvssTone['bg'] }};color:{{ $cvssTone['text'] }};border:1px solid {{ $cvssTone['border'] }};"
                  title="Skor CVSS v3.1: {{ $cvss['score_formatted'] }}/10.0 ({{ $cvss['severity_id'] }}) — {{ $cvss['vector_string'] }}">
                {!! \App\Support\RsUi::renderIcon($cvssTone['icon'], 12) !!}
                <span>CVSS {{ $cvss['score_formatted'] }}</span>
            </span>
            {{-- ML Badge kecil di header (hanya jika ML ada) --}}
            @if($temuan->ml_predicted_severity)
                <x-ml-ensemble-badge :prediction="$temuan->ml_result ?? null" />
                @if($agreement)
                    <span class="hidden sm:flex" style="align-items:center;gap:0.25rem;font-size:0.625rem;color:var(--rs-success);font-weight:500;">
                        <svg style="width:0.75rem;height:0.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        Sepakat
                    </span>
                @else
                    <span class="hidden sm:flex" style="align-items:center;gap:0.25rem;font-size:0.625rem;color:var(--rs-warning);font-weight:500;">
                        <svg style="width:0.75rem;height:0.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        Berbeda
                    </span>
                @endif
            @endif
            <svg class="w-4 h-4 shrink-0 transition-transform duration-200" width="16" height="16" style="color:var(--rs-text-3);" :class="buka ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 9l-7 7-7-7"/></svg>
        </div>
    </button>

    <div x-show="buka" x-collapse style="padding:0 1.25rem 1.25rem;border-top:1px solid var(--rs-border);">
        <div style="display:flex;flex-direction:column;gap:1rem;">

        @if($temuan->deskripsi)
        <div style="padding-top:1rem;">
            <h4 style="font-size:0.75rem;font-weight:600;color:var(--rs-text-2);margin-bottom:0.5rem;">Deskripsi</h4>
            <p style="font-size:0.875rem;color:var(--rs-text-2);overflow-wrap:anywhere;word-break:break-word;line-height:1.6;">{{ $temuan->deskripsi }}</p>
        </div>
        @endif

        {{-- Lokasi Rentan — ditampilkan sebagai link jika berformat URL --}}
        @if($temuan->lokasi)
        <div style="padding-top:0.75rem;">
            <h4 style="font-size:0.75rem;font-weight:600;color:var(--rs-text-2);margin-bottom:0.375rem;display:flex;align-items:center;gap:0.375rem;">
                <svg style="width:0.875rem;height:0.875rem;color:var(--rs-warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Lokasi Rentan
            </h4>
            @php
                $lokasiVal = $temuan->lokasi;
                $isUrl = preg_match('/^https?:\/\//i', $lokasiVal);
            @endphp
            @if($isUrl)
                <a href="{{ $lokasiVal }}" target="_blank" rel="noopener noreferrer"
                   style="font-size:0.8125rem;color:var(--rs-red-400);font-family:var(--rs-font-mono);word-break:break-all;display:inline-flex;align-items:center;gap:0.25rem;text-decoration:none;"
                   onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
                    {{ $lokasiVal }}
                    <svg style="width:0.625rem;height:0.625rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            @else
                <code style="font-size:0.8125rem;color:var(--rs-warning);background:color-mix(in srgb,var(--rs-warning) 8%,transparent);padding:0.25rem 0.5rem;border-radius:var(--rs-r-sm);border:1px solid color-mix(in srgb,var(--rs-warning) 20%,transparent);display:inline-block;word-break:break-all;">{{ $lokasiVal }}</code>
            @endif
        </div>
        @endif

        {{-- ══════════════════════════════════════════════════════
             PENILAIAN CVSS v3.1 TERPISAH — Skor, Vector String,
             Keterangan Penjelasan, & Rincian 8 Metrik FIRST v3.1
             ══════════════════════════════════════════════════════ --}}
        <div class="rs-cvss-panel"
             style="border-left:3px solid {{ $cvssTone['color'] }};"
             x-data="{
                 copied: false,
                 copyVector(text) {
                     if (navigator.clipboard && window.isSecureContext) {
                         navigator.clipboard.writeText(text).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); });
                     } else {
                         const ta = document.createElement('textarea');
                         ta.value = text;
                         ta.style.position = 'fixed';
                         ta.style.opacity = '0';
                         document.body.appendChild(ta);
                         ta.select();
                         try { document.execCommand('copy'); this.copied = true; setTimeout(() => this.copied = false, 2000); } catch (e) {}
                         document.body.removeChild(ta);
                     }
                 }
             }">
            {{-- Header Panel CVSS --}}
            <div class="rs-cvss-head">
                <div style="display:flex;align-items:center;gap:0.5rem;min-width:0;">
                    <svg style="width:1rem;height:1rem;flex-shrink:0;color:{{ $cvssTone['color'] }};" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <h4 style="font-size:0.8125rem;font-weight:600;color:var(--rs-text);margin:0;">Skor CVSS v3.1 &amp; Analisis Vektor</h4>
                </div>
                <span style="font-size:0.6875rem;color:var(--rs-text-3);">{{ $cvss['source_label'] }}</span>
            </div>

            {{-- Strip Utama: Skor Numerik + Vector String --}}
            <div class="rs-cvss-hero">
                {{-- Kiri: Angka Skor + Skala Visual + Sub-Skor --}}
                <div class="rs-cvss-score-box">
                    <div style="display:flex;align-items:baseline;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">
                        <div style="display:flex;align-items:baseline;gap:0.25rem;">
                            <span class="rs-tabular" style="font-size:2rem;line-height:1.1;font-weight:700;letter-spacing:-0.01em;color:{{ $cvssTone['color'] }};">{{ $cvss['score_formatted'] }}</span>
                            <span class="rs-tabular" style="font-size:0.8125rem;color:var(--rs-text-3);">/ 10.0</span>
                        </div>
                        <span class="rs-cvss-pill"
                              style="background:{{ $cvssTone['bg'] }};color:{{ $cvssTone['text'] }};border:1px solid {{ $cvssTone['border'] }};">
                            {!! \App\Support\RsUi::renderIcon($cvssTone['icon'], 12) !!}
                            <span>{{ $cvss['severity_id'] }} ({{ $cvss['severity'] }})</span>
                        </span>
                    </div>

                    {{-- Bar Skala 0–10 FIRST v3.1 --}}
                    <div style="margin-top:0.75rem;" aria-label="Posisi skor CVSS {{ $cvss['score_formatted'] }} dari 10">
                        <div class="rs-cvss-scale-track">
                            <span style="width:39%;background:color-mix(in srgb,var(--rs-sev-low) 45%,transparent);"></span>
                            <span style="width:30%;background:color-mix(in srgb,var(--rs-sev-medium) 45%,transparent);"></span>
                            <span style="width:20%;background:color-mix(in srgb,var(--rs-sev-high) 45%,transparent);"></span>
                            <span style="width:11%;background:color-mix(in srgb,var(--rs-sev-critical) 55%,transparent);"></span>
                            <i class="rs-cvss-scale-marker" style="left:calc({{ number_format($cvssPct, 1, '.', '') }}% - 5px);background:{{ $cvssTone['color'] }};"></i>
                        </div>
                        <div class="rs-cvss-scale-labels rs-tabular">
                            <span>0.0</span>
                            <span>4.0</span>
                            <span>7.0</span>
                            <span>9.0</span>
                            <span>10.0</span>
                        </div>
                    </div>

                    {{-- Sub-Skor FIRST v3.1 --}}
                    <div class="rs-cvss-subscores">
                        <div>
                            <span style="color:var(--rs-text-3);">Exploitability (ESC)</span>
                            <strong class="rs-tabular" style="color:var(--rs-text);">{{ number_format($cvss['esc'], 2) }}</strong>
                        </div>
                        <div>
                            <span style="color:var(--rs-text-3);">Impact (ISS)</span>
                            <strong class="rs-tabular" style="color:var(--rs-text);">{{ number_format($cvss['iss'], 3) }}</strong>
                        </div>
                        <div>
                            <span style="color:var(--rs-text-3);">Impact Score</span>
                            <strong class="rs-tabular" style="color:var(--rs-text);">{{ number_format($cvss['impact_score'], 2) }}</strong>
                        </div>
                    </div>
                </div>

                {{-- Kanan: Vector String & Tombol Aksi --}}
                <div class="rs-cvss-vector-box">
                    <div style="font-size:0.75rem;font-weight:600;color:var(--rs-text-2);margin-bottom:0.375rem;">
                        Vector String (CVSS v3.1)
                    </div>
                    <div class="rs-cvss-vector-code">{{ $cvss['vector_string'] }}</div>

                    <div class="rs-cvss-actions">
                        <button type="button"
                                @click="copyVector({{ json_encode($cvss['vector_string']) }})"
                                class="rs-cvss-btn">
                            <svg x-show="!copied" style="width:0.875rem;height:0.875rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <svg x-show="copied" style="width:0.875rem;height:0.875rem;flex-shrink:0;color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span x-text="copied ? 'Vector Tersalin' : 'Salin Vector'">Salin Vector</span>
                        </button>
                        <a href="{{ route('red-team-lab') }}?vector={{ urlencode($cvss['vector_string']) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rs-cvss-btn">
                            <svg style="width:0.875rem;height:0.875rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span>Buka di Kalkulator CVSS</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Keterangan Penjelasan Skor & Vektor --}}
            <div class="rs-cvss-explain">
                <div style="font-size:0.75rem;font-weight:600;color:var(--rs-text);margin-bottom:0.25rem;">
                    Keterangan Penjelasan Skor &amp; Vektor
                </div>
                <p style="font-size:0.8125rem;line-height:1.6;color:var(--rs-text-2);margin:0;overflow-wrap:anywhere;">
                    {{ $cvss['penjelasan'] }}
                </p>
                @if($showSummarySeparately)
                <p style="font-size:0.75rem;line-height:1.55;color:var(--rs-text-3);margin:0.5rem 0 0 0;padding-top:0.5rem;border-top:1px solid var(--rs-border-subtle);overflow-wrap:anywhere;">
                    <strong style="color:var(--rs-text-2);">Pembacaan 8 metrik vektor:</strong> {{ $cvss['summary_id'] }}
                </p>
                @endif
            </div>

            {{-- Rincian 8 Metrik Vector String --}}
            <div>
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.375rem;margin-bottom:0.5rem;">
                    <span style="font-size:0.75rem;font-weight:600;color:var(--rs-text-2);">Rincian 8 Metrik Vector String</span>
                    <span style="font-size:0.6875rem;color:var(--rs-text-3);">Eksploitabilitas (AV, AC, PR, UI) · Cakupan (S) · Dampak (C, I, A)</span>
                </div>
                <div class="rs-cvss-metrics-grid">
                    @foreach($cvss['components'] as $code => $comp)
                    @php
                        $lvlColor = match ($comp['level'] ?? 'low') {
                            'high'   => 'var(--rs-sev-high)',
                            'medium' => 'var(--rs-sev-medium)',
                            'low'    => 'var(--rs-sev-low)',
                            default  => 'var(--rs-text-3)',
                        };
                    @endphp
                    <div class="rs-cvss-metric-card">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.375rem;margin-bottom:0.25rem;">
                            <span style="font-size:0.75rem;font-weight:600;color:var(--rs-text-2);min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $comp['name'] }} ({{ $comp['name_id'] }})">{{ $comp['name_id'] }}</span>
                            <span class="font-mono rs-cvss-code-tag" style="color:{{ $lvlColor }};border-color:color-mix(in srgb,{{ $lvlColor }} 38%,transparent);background:color-mix(in srgb,{{ $lvlColor }} 10%,transparent);">{{ $code }}:{{ $comp['key'] }}</span>
                        </div>
                        <div style="font-size:0.8125rem;font-weight:600;color:var(--rs-text);line-height:1.35;">
                            {{ $comp['label'] }}
                            <span style="font-weight:400;font-size:0.75rem;color:var(--rs-text-3);">({{ $comp['label_id'] }})</span>
                        </div>
                        <p style="font-size:0.75rem;line-height:1.45;color:var(--rs-text-3);margin:0.25rem 0 0 0;overflow-wrap:anywhere;">
                            {{ $comp['desc'] }}
                        </p>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Legenda Skala Singkat FIRST CVSS v3.1 --}}
            <div class="rs-cvss-legend">
                <span>Panduan skala CVSS v3.1:</span>
                <span><b style="color:var(--rs-sev-info);">0.0</b> Info</span>
                <span><b style="color:var(--rs-sev-low);">0.1–3.9</b> Rendah</span>
                <span><b style="color:var(--rs-sev-medium);">4.0–6.9</b> Sedang</span>
                <span><b style="color:var(--rs-sev-high);">7.0–8.9</b> Tinggi</span>
                <span><b style="color:var(--rs-sev-critical);">9.0–10.0</b> Kritis</span>
            </div>
        </div>
        {{-- ══════════════════════════════ END PENILAIAN CVSS v3.1 ══════════════════════════════ --}}

        {{-- ══════════════════════════════════════════════════════
             ML VERDICT CARD — Pilar 1: LLM vs Ensemble ML
             Hanya muncul jika ML service sudah mengembalikan hasil
             ══════════════════════════════════════════════════════ --}}
        @if($temuan->ml_predicted_severity)
        <div style="border-radius:var(--rs-r-lg);border:1px solid var(--rs-border);background:var(--rs-surface-2);padding:1rem;display:flex;flex-direction:column;gap:0.75rem;">

            {{-- Header ML Card --}}
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.375rem;">
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    <div style="width:1.5rem;height:1.5rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-red-400) 12%,transparent);border:1px solid color-mix(in srgb,var(--rs-red-400) 25%,transparent);display:flex;align-items:center;justify-content:center;">
                        <svg style="width:0.875rem;height:0.875rem;color:var(--rs-red-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
                    </div>
                    <span style="font-size:0.75rem;font-weight:600;color:var(--rs-text-2);">Hybrid AI Verdict</span>
                </div>
                <span style="font-size:0.625rem;color:var(--rs-text-3);">Ensemble ML (RF+XGB) · 150K NVD CVE</span>
            </div>

            {{-- LLM vs ML columns --}}
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:0.75rem;">
                {{-- LLM --}}
                <div style="border-radius:var(--rs-r-md);padding:0.75rem;background:var(--rs-surface-3);border:1px solid var(--rs-border);">
                    <div style="display:flex;align-items:center;gap:0.375rem;margin-bottom:0.375rem;">
                        <svg style="width:0.75rem;height:0.75rem;color:var(--rs-text-3);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-3 3-3-3z"/></svg>
                        <span style="font-size:0.625rem;font-weight:600;color:var(--rs-text-3);">LLM Assessment</span>
                    </div>
                    <div style="font-size:1rem;font-weight:bold;color:{{ $sevBorder($temuan->tingkat_keparahan) }};">{{ $llmLabel }}</div>
                    <div style="font-size:0.625rem;color:var(--rs-text-3);margin-top:0.125rem;">Gemini / Groq</div>
                </div>

                {{-- ML Model --}}
                <div style="border-radius:var(--rs-r-md);padding:0.75rem;background:var(--rs-surface-3);border:1px solid var(--rs-border);">
                    <div style="display:flex;align-items:center;gap:0.375rem;margin-bottom:0.375rem;">
                        <svg style="width:0.75rem;height:0.75rem;color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3l14 9-14 9V3z"/></svg>
                        <span style="font-size:0.625rem;font-weight:600;color:var(--rs-text-3);">ML Model (RF)</span>
                    </div>
                    <div style="font-size:1rem;font-weight:bold;color:{{ $sevBorder($temuan->ml_predicted_severity) }};">{{ $temuan->ml_predicted_severity }}</div>
                    <div style="font-size:0.625rem;color:var(--rs-text-3);margin-top:0.125rem;">
                        Confidence: {{ number_format(($temuan->ml_confidence ?? 0) * 100, 1) }}%
                    </div>
                </div>
            </div>

            {{-- Confidence Bar --}}
            @if($temuan->ml_confidence)
            <div style="display:flex;flex-direction:column;gap:0.25rem;">
                <div style="display:flex;justify-content:space-between;font-size:0.625rem;color:var(--rs-text-3);">
                    <span>Model Confidence</span>
                    <span style="font-weight:600;color:{{ $temuan->ml_confidence >= 0.8 ? 'var(--rs-success)' : ($temuan->ml_confidence >= 0.6 ? 'var(--rs-warning)' : 'var(--rs-danger)') }};">
                        {{ number_format($temuan->ml_confidence * 100, 1) }}%
                    </span>
                </div>
                <div style="height:0.375rem;width:100%;background:var(--rs-surface-3);border-radius:9999px;overflow:hidden;">
                    <div style="height:100%;border-radius:9999px;transition:width 0.7s;width:{{ number_format($temuan->ml_confidence * 100, 1) }}%;background:{{ $temuan->ml_confidence >= 0.8 ? 'var(--rs-success)' : ($temuan->ml_confidence >= 0.6 ? 'var(--rs-warning)' : 'var(--rs-danger)') }};"></div>
                </div>
            </div>
            @endif

            {{-- Probability distribution (mini bar chart) --}}
            @if($temuan->ml_class_probabilities && is_array($temuan->ml_class_probabilities))
            <div style="display:flex;flex-direction:column;gap:0.375rem;">
                <span style="font-size:0.625rem;color:var(--rs-text-3);font-weight:600;">Distribusi Probabilitas</span>
                @php
                    $probSevColors = [
                        'CRITICAL' => 'var(--rs-sev-critical)',
                        'HIGH'     => 'var(--rs-sev-high)',
                        'MEDIUM'   => 'var(--rs-sev-medium)',
                        'LOW'      => 'var(--rs-sev-low)',
                        'NONE'     => 'var(--rs-text-disabled)',
                    ];
                    $probs = $temuan->ml_class_probabilities;
                    arsort($probs);
                @endphp
                @foreach($probs as $kelas => $prob)
                @php $pct = round($prob * 100, 1); @endphp
                @if($pct > 0.5)
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    <span style="font-size:0.625rem;color:var(--rs-text-3);width:4rem;flex-shrink:0;">{{ $kelas }}</span>
                    <div style="flex:1;height:0.25rem;background:var(--rs-surface-3);border-radius:9999px;overflow:hidden;">
                        <div style="height:100%;border-radius:9999px;background:{{ $probSevColors[$kelas] ?? 'var(--rs-text-disabled)' }};width:{{ $pct }}%;opacity:{{ $kelas === $temuan->ml_predicted_severity ? '1' : '0.45' }};"></div>
                    </div>
                    <span style="font-size:0.625rem;width:2.25rem;text-align:right;flex-shrink:0;{{ $kelas === $temuan->ml_predicted_severity ? 'color:var(--rs-text);font-weight:600;' : 'color:var(--rs-text-3);' }}">
                        {{ $pct }}%
                    </span>
                </div>
                @endif
                @endforeach
            </div>
            @endif

            {{-- Konsensus footer --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding-top:0.5rem;border-top:1px solid var(--rs-border);">
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    @if($agreement)
                        <div style="display:flex;align-items:center;gap:0.375rem;color:var(--rs-success);font-size:0.75rem;font-weight:500;">
                            <svg style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            LLM &amp; ML Sepakat
                        </div>
                    @else
                        <div style="display:flex;align-items:center;gap:0.375rem;color:var(--rs-warning);font-size:0.75rem;font-weight:500;">
                            <svg style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                            Prediksi Berbeda
                        </div>
                    @endif
                </div>
                @if($temuan->konsensus_severity)
                <div style="display:flex;align-items:center;gap:0.375rem;">
                    <span style="font-size:0.625rem;color:var(--rs-text-3);">Konsensus:</span>
                    <x-rs-severity-chip :severity="$temuan->konsensus_severity" />
                </div>
                @endif
            </div>
        </div>
        @endif
        {{-- ══════════════════════════════ END ML VERDICT CARD ══════════════════════════════ --}}

        @if($temuan->kode_rentan || $temuan->kode_aman)
        <div style="display:grid;gap:0.75rem;" class="md:grid-cols-2">
            @if($temuan->kode_rentan)
            <div>
                <h4 style="font-size:0.75rem;font-weight:600;color:var(--rs-sev-high);margin-bottom:0.5rem;display:flex;align-items:center;gap:0.375rem;">
                    <svg style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    Kode Rentan
                </h4>
                <pre style="padding:0.75rem;border-radius:var(--rs-r-md);background:color-mix(in srgb,var(--rs-sev-high) 5%,transparent);border:1px solid color-mix(in srgb,var(--rs-sev-high) 20%,transparent);font-size:0.75rem;color:var(--rs-sev-high);overflow-x:auto;"><code>{{ $temuan->kode_rentan }}</code></pre>
            </div>
            @endif
            @if($temuan->kode_aman)
            <div>
                <h4 style="font-size:0.75rem;font-weight:600;color:var(--rs-success);margin-bottom:0.5rem;display:flex;align-items:center;gap:0.375rem;">
                    <svg style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Kode Aman
                </h4>
                <pre style="padding:0.75rem;border-radius:var(--rs-r-md);background:color-mix(in srgb,var(--rs-success) 5%,transparent);border:1px solid color-mix(in srgb,var(--rs-success) 20%,transparent);font-size:0.75rem;color:var(--rs-success);overflow-x:auto;"><code>{{ $temuan->kode_aman }}</code></pre>
            </div>
            @endif
        </div>
        @endif

        @if($temuan->remediasi)
        <div>
            <h4 style="font-size:0.75rem;font-weight:600;color:var(--rs-red-400);margin-bottom:0.5rem;display:flex;align-items:center;gap:0.375rem;">
                <svg style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Remediasi
            </h4>
            <p style="font-size:0.875rem;color:var(--rs-text-2);">{{ $temuan->remediasi }}</p>
        </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════
             AI PANDUAN PERBAIKAN — Generate on-demand, cache ke DB
        ══════════════════════════════════════════════════════════ --}}
        @php
            $aiRemediasi    = $temuan->ai_remediasi;
            $isQuotaError   = is_array($aiRemediasi) && ($aiRemediasi['_error'] ?? '') === 'quota';
            $hasValidAiFix  = is_array($aiRemediasi) && !empty($aiRemediasi['langkah_perbaikan']);
        @endphp

        {{-- Quota error state untuk auto-generated AI Fix --}}
        @if($isQuotaError)
        <div style="display:flex;align-items:flex-start;gap:0.625rem;padding:0.625rem 0.75rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-warning) 7%,transparent);border:1px solid color-mix(in srgb,var(--rs-warning) 30%,transparent);">
            <svg style="width:0.875rem;height:0.875rem;flex-shrink:0;margin-top:0.125rem;color:var(--rs-warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div style="flex:1;">
                <div style="font-size:0.6875rem;font-weight:600;color:var(--rs-warning);margin-bottom:0.1875rem;">
                    Panduan Perbaikan AI Belum Tersedia
                </div>
                <p style="font-size:0.6875rem;color:var(--rs-text-2);line-height:1.5;">
                    {{ $aiRemediasi['_message'] ?? 'Kuota AI habis saat generate panduan perbaikan.' }}
                    Klik <strong>Generate AI Fix</strong> di bawah saat kuota tersedia.
                </p>
            </div>
        </div>
        @endif

        <div x-data="aiRemediasi('{{ $temuan->id }}', {{ ($hasValidAiFix && !$isQuotaError) ? 'true' : 'false' }})"
             x-init="init()">

            {{-- Header & Tombol --}}
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
                <h4 style="font-size:0.75rem;font-weight:600;display:flex;align-items:center;gap:0.375rem;color:var(--rs-red-400);">
                    <svg style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.347.346A3.5 3.5 0 0014.5 20h-5a3.5 3.5 0 00-2.5-1.054l-.347-.346z"/>
                    </svg>
                    AI Panduan Perbaikan
                    <span x-show="hasCache" style="margin-left:0.25rem;padding:0.125rem 0.375rem;border-radius:var(--rs-r-xs);font-size:0.5625rem;font-weight:bold;background:color-mix(in srgb,var(--rs-success) 15%,transparent);color:var(--rs-success);border:1px solid color-mix(in srgb,var(--rs-success) 30%,transparent);">
                        Tersimpan ✓
                    </span>
                </h4>
                <div style="display:flex;align-items:center;gap:0.375rem;">
                    <button x-show="!loading && !hasCache"
                            @click="generate(false)"
                            class="btn-primary"
                            style="display:flex;align-items:center;gap:0.25rem;padding:0.25rem 0.625rem;border-radius:var(--rs-r-sm);font-size:0.6875rem;font-weight:600;">
                        <svg style="width:0.75rem;height:0.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        Generate AI Fix
                    </button>
                    <button x-show="!loading && hasCache"
                            @click="generate(true)"
                            class="btn-ghost"
                            style="display:flex;align-items:center;gap:0.25rem;padding:0.25rem 0.5rem;border-radius:var(--rs-r-sm);font-size:0.625rem;"
                            title="Generate ulang (hapus cache)">
                        <svg style="width:0.75rem;height:0.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Generate Ulang
                    </button>
                    {{-- Loading spinner --}}
                    <div x-show="loading" style="display:flex;align-items:center;gap:0.375rem;color:var(--rs-text-3);">
                        <svg style="width:0.875rem;height:0.875rem;" class="animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span style="font-size:0.6875rem;">AI sedang menganalisis panduan perbaikan...</span>
                    </div>
                </div>
            </div>

            {{-- Error state: quota (amber) vs error biasa (merah) --}}
            <div x-show="errorMsg" style="margin-bottom:0.5rem;">
                <div :style="errorMsg && errorMsg.includes('Kuota') ?
                    'display:flex;align-items:flex-start;gap:0.5rem;padding:0.625rem 0.75rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-warning) 7%,transparent);border:1px solid color-mix(in srgb,var(--rs-warning) 30%,transparent);' :
                    'display:flex;align-items:flex-start;gap:0.5rem;padding:0.625rem 0.75rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-danger) 8%,transparent);border:1px solid color-mix(in srgb,var(--rs-danger) 20%,transparent);'">
                    <svg class="w-3.5 h-3.5 shrink-0 mt-0.5"
                         width="14" height="14"
                         :style="errorMsg && errorMsg.includes('Kuota') ? 'color:var(--rs-warning);' : 'color:var(--rs-danger);'"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div style="flex:1;">
                        <p class="text-[11px] leading-relaxed mt-0 mb-1.5"
                           :style="errorMsg && errorMsg.includes('Kuota') ? 'color:var(--rs-warning);' : 'color:var(--rs-danger);'"
                           x-text="errorMsg.replace('⚠ ', '')"></p>
                        <button x-show="!errorMsg.includes('Kuota')"
                                @click="errorMsg=''; generate(false)"
                                style="font-size:0.625rem;padding:0.1875rem 0.5rem;border-radius:var(--rs-r-xs);background:color-mix(in srgb,var(--rs-danger) 15%,transparent);border:1px solid color-mix(in srgb,var(--rs-danger) 30%,transparent);color:var(--rs-danger);cursor:pointer;">
                            Coba Lagi
                        </button>
                    </div>
                </div>
            </div>

            {{-- ═══ PETUNJUK EMPTY STATE — tampil saat AI Fix belum di-generate ═══ --}}
            <div x-show="!hasCache && !loading && !errorMsg"
                 style="border-radius:var(--rs-r-md);border:1px dashed color-mix(in srgb,var(--rs-border) 80%,transparent);padding:1rem;background:color-mix(in srgb,var(--rs-surface-2) 60%,transparent);">
                <div style="display:flex;gap:0.75rem;align-items:flex-start;">
                    {{-- Ikon lightbulb --}}
                    <div style="flex-shrink:0;width:2rem;height:2rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-red-400) 10%,transparent);border:1px solid color-mix(in srgb,var(--rs-red-400) 20%,transparent);display:flex;align-items:center;justify-content:center;">
                        <svg style="width:1rem;height:1rem;color:var(--rs-red-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.347.346A3.5 3.5 0 0014.5 20h-5a3.5 3.5 0 00-2.5-1.054l-.347-.346z"/>
                        </svg>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:0.75rem;font-weight:600;color:var(--rs-text);margin-bottom:0.25rem;">Panduan perbaikan AI belum di-generate</div>
                        <p style="font-size:0.6875rem;color:var(--rs-text-2);line-height:1.6;margin-bottom:0.75rem;">
                            Klik <strong style="color:var(--rs-red-400);">Generate AI Fix</strong> untuk membuat panduan perbaikan bertahap yang dianalisis AI secara khusus untuk temuan ini. Hasil akan tersimpan otomatis dan dapat digunakan di laporan PDF tanpa perlu generate ulang.
                        </p>
                        {{-- Daftar manfaat --}}
                        <div style="display:flex;flex-direction:column;gap:0.375rem;margin-bottom:0.875rem;">
                            <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.6875rem;color:var(--rs-text-3);">
                                <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Langkah perbaikan teknis step-by-step dengan contoh kode
                            </div>
                            <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.6875rem;color:var(--rs-text-3);">
                                <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Estimasi waktu perbaikan &amp; tingkat kesulitan
                            </div>
                            <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.6875rem;color:var(--rs-text-3);">
                                <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Cara memverifikasi bahwa perbaikan berhasil diterapkan
                            </div>
                            <div style="display:flex;align-items:center;gap:0.5rem;font-size:0.6875rem;color:var(--rs-text-3);">
                                <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Tersimpan ke database — laporan PDF akan memuat panduan lengkap
                            </div>
                        </div>
                        {{-- Tombol aksi di dalam hint --}}
                        <button @click="generate(false)"
                                style="display:inline-flex;align-items:center;gap:0.375rem;padding:0.375rem 0.875rem;border-radius:var(--rs-r-sm);font-size:0.6875rem;font-weight:600;background:var(--rs-red-400);color:#fff;border:none;cursor:pointer;">
                            <svg style="width:0.75rem;height:0.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            Generate AI Fix Sekarang
                        </button>
                        <span style="font-size:0.625rem;color:var(--rs-text-disabled);margin-left:0.5rem;">Gratis · Sekali generate, tersimpan permanen</span>
                    </div>
                </div>
                {{-- Catatan PDF --}}
                <div style="margin-top:0.75rem;padding:0.5rem 0.625rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-warning) 6%,transparent);border:1px solid color-mix(in srgb,var(--rs-warning) 20%,transparent);display:flex;align-items:flex-start;gap:0.375rem;">
                    <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;margin-top:0.125rem;color:var(--rs-warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p style="font-size:0.625rem;color:var(--rs-text-2);line-height:1.5;margin:0;">
                        <strong style="color:var(--rs-warning);">Laporan PDF:</strong> Tanpa AI Fix, PDF hanya memuat mitigasi dasar dari scanner. Generate AI Fix terlebih dahulu untuk mendapatkan panduan perbaikan lengkap di laporan cetak.
                    </p>
                </div>
            </div>

            {{-- Panel Hasil AI --}}
            <div x-show="hasCache && data" x-collapse
                 style="border-radius:var(--rs-r-lg);overflow:hidden;border:1px solid var(--rs-border);background:var(--rs-surface-2);">

                {{-- Ringkasan & Dampak --}}
                <div style="padding:1rem;display:flex;flex-direction:column;gap:0.75rem;border-bottom:1px solid var(--rs-border);">
                    <div x-show="data?.ringkasan">
                        <div style="font-size:0.5625rem;font-weight:bold;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.25rem;color:var(--rs-text-3);font-family:var(--rs-font-mono);">Ringkasan</div>
                        <p style="font-size:0.75rem;line-height:1.6;color:var(--rs-text-2);" x-text="data?.ringkasan"></p>
                    </div>
                    <div x-show="data?.dampak_jika_tidak_diperbaiki"
                         style="display:flex;gap:0.5rem;padding:0.625rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-danger) 6%,transparent);border:1px solid color-mix(in srgb,var(--rs-danger) 20%,transparent);">
                        <span style="flex-shrink:0;width:1rem;height:1rem;border-radius:9999px;display:flex;align-items:center;justify-content:center;font-size:0.5625rem;font-weight:bold;margin-top:0.125rem;border:1.5px solid var(--rs-danger);color:var(--rs-danger);">!</span>
                        <div>
                            <div style="font-size:0.5625rem;font-weight:bold;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.125rem;color:var(--rs-danger);font-family:var(--rs-font-mono);">Dampak Jika Dibiarkan</div>
                            <p style="font-size:0.75rem;color:var(--rs-text-3);" x-text="data?.dampak_jika_tidak_diperbaiki"></p>
                        </div>
                    </div>
                </div>

                {{-- Langkah Perbaikan --}}
                <div style="padding:1rem;">
                    <div style="font-size:0.5625rem;font-weight:bold;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.75rem;color:var(--rs-text-3);font-family:var(--rs-font-mono);">Langkah Perbaikan</div>
                    <div style="display:flex;flex-direction:column;gap:0.75rem;">
                        <template x-for="(step, idx) in (data?.langkah_perbaikan || [])" :key="idx">
                            <div style="border-radius:var(--rs-r-md);padding:0.75rem;background:var(--rs-surface-3);border:1px solid var(--rs-border);">
                                <div style="display:flex;align-items:flex-start;gap:0.5rem;margin-bottom:0.375rem;">
                                    <span style="flex-shrink:0;width:1.25rem;height:1.25rem;border-radius:9999px;display:flex;align-items:center;justify-content:center;font-size:0.625rem;font-weight:bold;background:color-mix(in srgb,var(--rs-red-400) 15%,transparent);color:var(--rs-red-400);border:1px solid color-mix(in srgb,var(--rs-red-400) 30%,transparent);"
                                          x-text="step.urutan"></span>
                                    <div>
                                        <div style="font-size:0.75rem;font-weight:600;color:var(--rs-text);" x-text="step.judul"></div>
                                        <div style="font-size:0.75rem;margin-top:0.25rem;line-height:1.6;color:var(--rs-text-3);" x-text="step.detail"></div>
                                    </div>
                                </div>
                                <template x-if="step.kode_contoh">
                                    <pre style="margin-top:0.5rem;padding:0.625rem;border-radius:var(--rs-r-sm);overflow-x:auto;font-size:0.625rem;line-height:1.6;background:var(--rs-canvas);border:1px solid var(--rs-border);color:var(--rs-success);font-family:var(--rs-font-mono);"
                                         x-text="step.kode_contoh"></pre>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- Verifikasi Perbaikan --}}
                    <template x-if="data?.verifikasi_perbaikan">
                        <div style="margin-top:0.75rem;display:flex;gap:0.5rem;padding:0.625rem 0.75rem;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-success) 6%,transparent);border:1px solid color-mix(in srgb,var(--rs-success) 20%,transparent);">
                            <svg style="width:0.875rem;height:0.875rem;flex-shrink:0;margin-top:0.125rem;color:var(--rs-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div style="font-size:0.5625rem;font-weight:bold;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.25rem;color:var(--rs-success);font-family:var(--rs-font-mono);">Cara Verifikasi Perbaikan</div>
                                <p style="font-size:0.75rem;color:var(--rs-text-3);line-height:1.6;" x-text="data.verifikasi_perbaikan"></p>
                            </div>
                        </div>
                    </template>

                    {{-- Footer: referensi, estimasi, tools --}}
                    <div style="margin-top:0.75rem;padding-top:0.75rem;display:flex;flex-wrap:wrap;align-items:center;gap:0.5rem 1rem;border-top:1px solid var(--rs-border);">
                        <template x-if="data?.estimasi_waktu">
                            <span style="display:inline-flex;align-items:center;gap:0.25rem;font-size:0.625rem;color:var(--rs-text-3);">
                                <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="data.estimasi_waktu"></span>
                                <template x-if="data?.tingkat_kesulitan">
                                    <span>· <span style="text-transform:capitalize;" x-text="data.tingkat_kesulitan"></span></span>
                                </template>
                            </span>
                        </template>
                        <template x-if="data?.tools_disarankan?.length">
                            <span style="display:inline-flex;align-items:center;gap:0.25rem;font-size:0.625rem;color:var(--rs-text-3);">
                                <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span x-text="(data.tools_disarankan || []).join(', ')"></span>
                            </span>
                        </template>
                        <template x-if="data?.referensi?.length">
                            <span style="display:inline-flex;align-items:center;gap:0.25rem;font-size:0.625rem;color:var(--rs-text-3);">
                                <svg style="width:0.75rem;height:0.75rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span x-text="(data.referensi || []).join(' · ')"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <script>
        function aiRemediasi(temuanId, hasExistingCache) {
            return {
                temuanId: temuanId,
                hasCache: hasExistingCache,
                data: null,
                loading: false,
                errorMsg: '',

                init() {
                    // Jika sudah ada cache di DB, fetch langsung tanpa generate
                    if (this.hasCache) {
                        this.generate(false);
                    }
                },

                async generate(regenerate = false) {
                    this.loading  = true;
                    this.errorMsg = '';

                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const url = `/temuan/${this.temuanId}/ai-remediasi${regenerate ? '?regenerate=1' : ''}`;

                        const res  = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept':       'application/json',
                                'Content-Type': 'application/json',
                            },
                        });

                        const json = await res.json();

                        if (!res.ok) {
                            // Deteksi quota error khusus (HTTP 429)
                            if (res.status === 429 || json.is_quota) {
                                this.errorMsg = '⚠ Kuota AI habis. Panduan perbaikan tidak dapat di-generate saat ini. Coba lagi setelah kuota tersedia.';
                            } else {
                                this.errorMsg = json.error || 'Terjadi kesalahan. Silakan coba lagi.';
                            }
                            return;
                        }

                        this.data     = json.data;
                        this.hasCache = true;

                    } catch (err) {
                        this.errorMsg = 'Gagal terhubung ke server. Periksa koneksi Anda.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }
        </script>

        {{-- ══════════════════════════════════════════════════════════
             EVIDENCE / BUKTI — Panel Koleksi Bukti per Temuan
        ══════════════════════════════════════════════════════════ --}}
        <div x-data="evidencePanel('{{ $temuan->id }}', {{ $temuan->evidence->count() }})" class="evidence-panel">

            {{-- Header --}}
            <div class="ev-panel-header" @click="open = !open; if(open && !loaded) load()">
                <div style="display:flex;align-items:center;gap:8px;">
                    <div class="ev-icon-wrap">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <span class="ev-panel-title">Bukti / Evidence</span>
                    <span class="ev-count-badge" x-text="count + ' item'"></span>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <span x-show="count === 0" class="ev-empty-hint">Belum ada bukti</span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" width="16" height="16" style="color:var(--rs-text-3);" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
            </div>

            {{-- Panel Body --}}
            <div x-show="open" x-collapse class="ev-panel-body">

                {{-- Loading --}}
                <div x-show="loading" class="ev-loading">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <span>Memuat bukti...</span>
                </div>

                {{-- Evidence List --}}
                <template x-if="!loading">
                    <div class="space-y-3">

                        {{-- Grid Evidence Items --}}
                        <template x-if="items.length > 0">
                            <div class="ev-grid">
                                <template x-for="ev in items" :key="ev.id">
                                    <div class="ev-item" :class="ev.is_verified && 'ev-item--verified'">

                                        {{-- Screenshot / Image --}}
                                        <template x-if="ev.tipe === 'screenshot' || ev.tipe === 'url_capture' || ev.tipe === 'manual'">
                                            <div class="ev-img-wrap">
                                                <img :src="ev.display_url"
                                                     :alt="ev.label"
                                                     class="ev-img"
                                                     loading="lazy"
                                                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                                <div class="ev-img-error" style="display:none;">
                                                    <svg class="w-6 h-6" style="color:var(--rs-border-strong);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                                                    <span style="font-size:10px;color:var(--rs-text-3);">Gagal muat gambar</span>
                                                </div>
                                                <a :href="ev.display_url" target="_blank" class="ev-img-fullscreen" title="Buka fullscreen">↗</a>
                                            </div>
                                        </template>

                                        {{-- Text Evidence --}}
                                        <template x-if="ev.tipe === 'http_response' || ev.tipe === 'file_content'">
                                            <div class="ev-text-wrap">
                                                <pre class="ev-text-content" x-text="ev.meta?.content?.slice(0, 500) + (ev.meta?.content?.length > 500 ? '\n...' : '')"></pre>
                                            </div>
                                        </template>

                                        {{-- Item Footer --}}
                                        <div class="ev-item-footer">
                                            <div style="flex:1;min-width:0;">
                                                <div class="ev-item-label" x-text="ev.label || ev.tipe_label"></div>
                                                <div class="ev-item-meta">
                                                    <span class="ev-type-badge" x-text="ev.tipe_label"></span>
                                                    <template x-if="ev.is_verified">
                                                        <span class="ev-verified-badge">✓ Verified</span>
                                                    </template>
                                                    <span x-text="ev.created_at" style="color:var(--rs-text-disabled);"></span>
                                                </div>
                                            </div>
                                            <div style="display:flex;gap:4px;flex-shrink:0;">
                                                {{-- Verify Toggle --}}
                                                <button @click="toggleVerify(ev)"
                                                        :title="ev.is_verified ? 'Unverify' : 'Tandai Verified'"
                                                        class="ev-action-btn" :class="ev.is_verified ? 'ev-action-btn--active' : ''">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                </button>
                                                {{-- Delete --}}
                                                <button @click="deleteEvidence(ev.id)" title="Hapus" class="ev-action-btn ev-action-btn--danger">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Empty State --}}
                        <template x-if="items.length === 0">
                            <div class="ev-empty">
                                <svg class="w-8 h-8 mx-auto mb-2" style="color:var(--rs-border-strong);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/></svg>
                                <p>Belum ada bukti untuk temuan ini.</p>
                                <p style="color:var(--rs-text-disabled);">Klik tombol di bawah untuk menambahkan bukti.</p>
                            </div>
                        </template>

                        {{-- Action Toolbar --}}
                        <div class="ev-toolbar">
                            {{-- Auto Screenshot --}}
                            <button @click="captureScreenshot()"
                                    :disabled="capturing"
                                    class="ev-btn ev-btn--primary">
                                <template x-if="!capturing">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/></svg>
                                </template>
                                <template x-if="capturing">
                                    <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                </template>
                                <span x-text="capturing ? 'Capturing...' : 'Auto Screenshot'"></span>
                            </button>

                            {{-- Custom URL --}}
                            <button @click="showUrlInput = !showUrlInput" class="ev-btn ev-btn--secondary">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9"/></svg>
                                URL
                            </button>

                            {{-- Upload --}}
                            <button @click="$refs.fileInput.click()" class="ev-btn ev-btn--secondary">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                Upload
                            </button>
                            <input type="file" x-ref="fileInput" accept="image/*" class="hidden" @change="uploadFile($event)">

                            {{-- Teks/Kode --}}
                            <button @click="showTextInput = !showTextInput" class="ev-btn ev-btn--secondary">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Teks
                            </button>
                        </div>

                        {{-- URL Input (expandable) --}}
                        <div x-show="showUrlInput" x-collapse class="ev-input-wrap">
                            <input x-model="customUrl" type="url" placeholder="https://contoh.com/path-rentan"
                                   class="ev-input" @keydown.enter="captureCustomUrl()">
                            <input x-model="urlLabel" type="text" placeholder="Label (opsional)"
                                   class="ev-input">
                            <button @click="captureCustomUrl()" :disabled="!customUrl || capturing"
                                    class="ev-btn ev-btn--primary w-full">Capture URL</button>
                        </div>

                        {{-- Text Input (expandable) --}}
                        <div x-show="showTextInput" x-collapse class="ev-input-wrap">
                            <select x-model="textTipe" class="ev-input">
                                <option value="http_response">HTTP Response</option>
                                <option value="file_content">File / Path Content</option>
                                <option value="manual">Catatan Manual</option>
                            </select>
                            <input x-model="textLabel" type="text" placeholder="Label/Judul bukti" class="ev-input">
                            <textarea x-model="textContent" placeholder="Tempel isi HTTP response, konten file, atau catatan di sini..." rows="4"
                                      class="ev-input" style="font-family:monospace;font-size:11px;"></textarea>
                            <button @click="addText()" :disabled="!textLabel || !textContent || capturing"
                                    class="ev-btn ev-btn--primary w-full">Simpan Bukti Teks</button>
                        </div>

                        {{-- Error Msg --}}
                        <div x-show="errorMsg" class="ev-error" x-text="errorMsg"></div>

                    </div>
                </template>
            </div>
        </div>
        {{-- ═══════════════════════ END EVIDENCE PANEL ═══════════════════════ --}}

        {{-- Exploit Payload Generator (Red Team) --}}
        <div x-data="{
            loadingPayload: false,
            payloadData: null,
            errorPayload: null,
            generatePayload() {
                this.loadingPayload = true;
                this.errorPayload = null;
                fetch('{{ route('payload.generate', $temuan->id) }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    this.loadingPayload = false;
                    if(data.error) throw new Error(data.error);
                    this.payloadData = data;
                })
                .catch(err => {
                    this.loadingPayload = false;
                    this.errorPayload = err.message;
                });
            }
        }" style="padding-top:1rem;border-top:1px solid var(--rs-border);">

            <button x-show="!payloadData && !loadingPayload" @click="generatePayload()"
                    style="padding:0.5rem 1rem;background:color-mix(in srgb,var(--rs-sev-high) 15%,transparent);color:var(--rs-sev-high);font-size:0.75rem;font-weight:500;border-radius:var(--rs-r-md);border:1px solid color-mix(in srgb,var(--rs-sev-high) 30%,transparent);display:flex;align-items:center;gap:0.5rem;cursor:pointer;transition:background 0.15s;"
                    onmouseover="this.style.background='var(--rs-sev-high)';this.style.color='#fff'"
                    onmouseout="this.style.background='color-mix(in srgb,var(--rs-sev-high) 15%,transparent)';this.style.color='var(--rs-sev-high)'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Generate Weaponized Payload
            </button>

            <div x-show="loadingPayload" style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;color:var(--rs-sev-high);" class="animate-pulse">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                Meracik payload spesifik target...
            </div>

            <div x-show="errorPayload" style="font-size:0.75rem;color:var(--rs-sev-high);" x-text="errorPayload"></div>

            <div x-show="payloadData" style="display:none;flex-direction:column;gap:0.75rem;background:color-mix(in srgb,var(--rs-canvas) 50%,transparent);padding:1rem;border-radius:var(--rs-r-lg);border:1px solid color-mix(in srgb,var(--rs-sev-high) 30%,transparent);">
                <div style="display:flex;align-items:center;justify-content:space-between;">
                    <h4 style="font-size:0.75rem;font-weight:bold;color:var(--rs-sev-high);display:flex;align-items:center;gap:0.375rem;">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        EXPLOIT PAYLOAD (<span x-text="payloadData?.tipe_payload"></span>)
                    </h4>
                </div>

                <div>
                    <span style="font-size:0.625rem;color:var(--rs-text-3);font-weight:bold;">Perintah Eksekusi</span>
                    <div style="position:relative;margin-top:0.25rem;">
                        <pre style="padding:0.75rem;background:var(--rs-canvas);border-radius:var(--rs-r-md);border:1px solid var(--rs-border);font-size:0.75rem;color:var(--rs-success);overflow-x:auto;"><code x-text="payloadData?.perintah_eksekusi"></code></pre>
                    </div>
                </div>

                <div x-show="payloadData?.kode_script">
                    <span style="font-size:0.625rem;color:var(--rs-text-3);font-weight:bold;">Script (Opsional)</span>
                    <pre style="margin-top:0.25rem;padding:0.75rem;background:var(--rs-canvas);border-radius:var(--rs-r-md);border:1px solid var(--rs-border);font-size:0.75rem;color:var(--rs-red-400);overflow-x:auto;"><code x-text="payloadData?.kode_script"></code></pre>
                </div>

                <div>
                    <span style="font-size:0.625rem;color:var(--rs-text-3);font-weight:bold;">Cara Kerja</span>
                    <p style="margin-top:0.25rem;font-size:0.75rem;color:var(--rs-text-2);line-height:1.6;" x-text="payloadData?.penjelasan_cara_kerja"></p>
                </div>

                <div style="padding:0.5rem;background:color-mix(in srgb,var(--rs-sev-high) 10%,transparent);border-radius:var(--rs-r-sm);border:1px solid color-mix(in srgb,var(--rs-sev-high) 20%,transparent);display:flex;gap:0.5rem;">
                    <svg class="w-4 h-4" style="color:var(--rs-sev-high);flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <p style="font-size:0.6875rem;color:var(--rs-sev-high);" x-text="payloadData?.peringatan"></p>
                </div>
            </div>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;font-size:0.75rem;color:var(--rs-text-3);padding-top:0.5rem;border-top:1px solid var(--rs-border);flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:1rem;">
                @if($temuan->estimasi_usaha)<span>Usaha: <b style="color:var(--rs-text-2);">{{ ucfirst($temuan->estimasi_usaha) }}</b></span>@endif
                @if($temuan->tingkat_kepercayaan)<span>Kepercayaan: <b style="color:var(--rs-text-2);">{{ ucfirst($temuan->tingkat_kepercayaan) }}</b></span>@endif
                @if($temuan->status && $temuan->status !== 'baru')
                    <span style="padding:0.125rem 0.5rem;border-radius:var(--rs-r-xs);font-size:0.625rem;font-weight:600;{{ $temuan->status === 'selesai' ? 'background:color-mix(in srgb,var(--rs-success) 10%,transparent);color:var(--rs-success);border:1px solid color-mix(in srgb,var(--rs-success) 30%,transparent);' : 'background:color-mix(in srgb,var(--rs-red-400) 10%,transparent);color:var(--rs-red-400);border:1px solid color-mix(in srgb,var(--rs-red-400) 30%,transparent);' }}">
                        {{ str_replace('_', ' ', $temuan->status) }}
                    </span>
                @endif
            </div>

            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                @if($temuan->simulasiSerangan)
                    <a href="{{ route('simulasi.show', [$temuan->scan_id, $temuan->simulasiSerangan->id]) }}"
                       style="padding:0.25rem 0.625rem;border-radius:var(--rs-r-md);background:var(--rs-surface-2);color:var(--rs-text);border:1px solid var(--rs-border);font-size:0.6875rem;font-weight:600;display:inline-flex;align-items:center;gap:0.375rem;text-decoration:none;transition:border-color 0.15s;"
                       onmouseover="this.style.borderColor='var(--rs-red-400)'"
                       onmouseout="this.style.borderColor='var(--rs-border)'"
                       title="Jalankan Simulasi Serangan Khusus Temuan Ini">
                        <svg style="width:0.875rem;height:0.875rem;color:var(--rs-red-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Simulasi Serangan</span>
                    </a>
                @elseif($temuan->scan_id)
                    <a href="{{ route('simulasi.index', $temuan->scan_id) }}"
                       style="padding:0.25rem 0.625rem;border-radius:var(--rs-r-md);background:var(--rs-surface-2);color:var(--rs-text-2);border:1px solid var(--rs-border);font-size:0.6875rem;font-weight:500;display:inline-flex;align-items:center;gap:0.375rem;text-decoration:none;"
                       title="Buka Ruang Simulasi">
                        <svg style="width:0.875rem;height:0.875rem;color:var(--rs-red-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/></svg>
                        <span>Ruang Simulasi</span>
                    </a>
                @endif
                @if($temuan->insiden)
                    <a href="{{ route('insiden.show', $temuan->insiden->id) }}"
                       style="padding:0.25rem 0.625rem;border-radius:var(--rs-r-md);background:color-mix(in srgb,var(--rs-warning) 10%,transparent);color:var(--rs-warning);border:1px solid color-mix(in srgb,var(--rs-warning) 30%,transparent);font-size:0.6875rem;font-family:var(--rs-font-mono);display:flex;align-items:center;gap:0.375rem;text-decoration:none;transition:background 0.15s;"
                       onmouseover="this.style.background='color-mix(in srgb,var(--rs-warning) 20%,transparent)'"
                       onmouseout="this.style.background='color-mix(in srgb,var(--rs-warning) 10%,transparent)'"
                       title="Lihat Tiket Insiden">
                        <svg style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>{{ $temuan->insiden->nomor_insiden }} ({{ ucfirst($temuan->insiden->status) }})</span>
                    </a>
                @else
                    <form method="POST" action="{{ route('insiden.store-from-temuan', $temuan->id) }}">
                        @csrf
                        <button type="submit"
                                style="padding:0.25rem 0.625rem;border-radius:var(--rs-r-md);background:color-mix(in srgb,var(--rs-red-500) 20%,transparent);color:var(--rs-warning);border:1px solid color-mix(in srgb,var(--rs-warning) 30%,transparent);font-size:0.6875rem;font-weight:600;display:flex;align-items:center;gap:0.375rem;cursor:pointer;transition:all 0.15s;"
                                onmouseover="this.style.background='var(--rs-red-500)';this.style.color='#fff'"
                                onmouseout="this.style.background='color-mix(in srgb,var(--rs-red-500) 20%,transparent)';this.style.color='var(--rs-warning)'">
                            <svg style="width:0.875rem;height:0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Eskalasi ke Insiden</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        </div>{{-- end flex column --}}
    </div>

</div>

{{-- ═══ Evidence Panel CSS (loaded once, safe to repeat) ═══ --}}
@once
<style>
/* ── Evidence Panel Container ── */
.evidence-panel {
    border: 1px solid var(--rs-border);
    border-radius: var(--rs-r-md);
    overflow: hidden;
}
.ev-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 14px;
    background: color-mix(in srgb, var(--rs-canvas) 80%, transparent);
    cursor: pointer;
    user-select: none;
    transition: background 0.2s;
}
.ev-panel-header:hover { background: color-mix(in srgb, var(--rs-surface-2) 50%, transparent); }
.ev-icon-wrap {
    width: 22px; height: 22px;
    border-radius: var(--rs-r-sm);
    background: color-mix(in srgb, var(--rs-red-400) 8%, transparent);
    border: 1px solid color-mix(in srgb, var(--rs-red-400) 18%, transparent);
    display: flex; align-items: center; justify-content: center;
    color: var(--rs-red-400);
}
.ev-panel-title { font-size: 11px; font-weight: 600; color: var(--rs-text-2); }
.ev-count-badge {
    font-size: 10px; color: var(--rs-text-3);
    background: var(--rs-surface-3); padding: 1px 7px;
    border-radius: 999px; border: 1px solid var(--rs-border);
}
.ev-empty-hint { font-size: 10px; color: var(--rs-text-disabled); font-style: italic; }

/* ── Panel Body ── */
.ev-panel-body {
    padding: 12px;
    border-top: 1px solid var(--rs-border);
    background: var(--rs-canvas);
}
.ev-loading {
    display: flex; align-items: center; gap: 8px;
    font-size: 11px; color: var(--rs-text-3); padding: 8px 0;
}

/* ── Grid ── */
.ev-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 10px;
}
.ev-item {
    border: 1px solid var(--rs-border);
    border-radius: var(--rs-r-sm);
    overflow: hidden;
    background: var(--rs-surface-1);
    transition: border-color 0.2s;
}
.ev-item--verified { border-color: color-mix(in srgb, var(--rs-success) 35%, transparent); }
.ev-item:hover { border-color: var(--rs-border-strong); }

/* ── Image evidence ── */
.ev-img-wrap { position: relative; height: 110px; overflow: hidden; background: var(--rs-surface-2); }
.ev-img { width: 100%; height: 100%; object-fit: cover; object-position: top; display: block; transition: filter 0.3s; }
.ev-img-wrap:hover .ev-img { filter: brightness(1.1); }
.ev-img-error {
    height: 100%; display: flex; flex-direction: column;
    align-items: center; justify-content: center; gap: 4px;
}
.ev-img-fullscreen {
    position: absolute; top: 6px; right: 6px;
    background: rgba(0,0,0,0.6); color: var(--rs-text-2);
    font-size: 11px; padding: 1px 6px; border-radius: 5px;
    text-decoration: none; backdrop-filter: blur(4px);
    border: 1px solid color-mix(in srgb, var(--rs-text) 8%, transparent);
    opacity: 0; transition: opacity 0.2s;
}
.ev-img-wrap:hover .ev-img-fullscreen { opacity: 1; }

/* ── Text evidence ── */
.ev-text-wrap { padding: 8px; background: var(--rs-surface-2); max-height: 90px; overflow: hidden; }
.ev-text-content { font-size: 10px; color: var(--rs-text-3); font-family: 'JetBrains Mono', monospace; white-space: pre-wrap; word-break: break-all; margin: 0; line-height: 1.5; }

/* ── Item Footer ── */
.ev-item-footer {
    display: flex; align-items: center; justify-content: space-between;
    padding: 6px 8px;
    border-top: 1px solid var(--rs-border-subtle);
    gap: 4px;
}
.ev-item-label { font-size: 10px; font-weight: 600; color: var(--rs-text-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ev-item-meta { display: flex; align-items: center; gap: 4px; margin-top: 2px; flex-wrap: wrap; }
.ev-type-badge {
    font-size: 9px; padding: 0 5px;
    background: var(--rs-surface-3); color: var(--rs-text-3);
    border-radius: 3px; border: 1px solid var(--rs-border);
}
.ev-verified-badge {
    font-size: 9px; color: var(--rs-success); font-weight: 600;
}

/* ── Action Buttons ── */
.ev-action-btn {
    width: 22px; height: 22px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 5px; border: 1px solid var(--rs-border);
    background: transparent; cursor: pointer; color: var(--rs-text-3);
    transition: all 0.15s;
}
.ev-action-btn:hover { background: var(--rs-surface-3); color: var(--rs-text-2); }
.ev-action-btn--active { border-color: color-mix(in srgb, var(--rs-success) 40%, transparent); color: var(--rs-success) !important; background: color-mix(in srgb, var(--rs-success) 8%, transparent); }
.ev-action-btn--danger:hover { border-color: color-mix(in srgb, var(--rs-danger) 40%, transparent); color: var(--rs-danger); background: color-mix(in srgb, var(--rs-danger) 8%, transparent); }

/* ── Empty State ── */
.ev-empty { text-align: center; padding: 20px 10px; font-size: 11px; color: var(--rs-text-3); line-height: 1.7; }

/* ── Toolbar ── */
.ev-toolbar { display: flex; flex-wrap: wrap; gap: 6px; }
.ev-btn {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 10px; border-radius: 7px; font-size: 11px; font-weight: 500;
    cursor: pointer; border: 1px solid; transition: all 0.15s;
}
.ev-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.ev-btn--primary {
    background: color-mix(in srgb, var(--rs-red-400) 7%, transparent);
    border-color: color-mix(in srgb, var(--rs-red-400) 25%, transparent);
    color: var(--rs-red-400);
}
.ev-btn--primary:hover:not(:disabled) { background: color-mix(in srgb, var(--rs-red-400) 15%, transparent); }
.ev-btn--secondary {
    background: var(--rs-surface-2); border-color: var(--rs-border); color: var(--rs-text-3);
}
.ev-btn--secondary:hover { background: var(--rs-surface-3); color: var(--rs-text-2); }
.w-full { width: 100%; justify-content: center; }

/* ── Inputs ── */
.ev-input-wrap { display: flex; flex-direction: column; gap: 6px; padding-top: 4px; }
.ev-input {
    width: 100%; box-sizing: border-box;
    background: var(--rs-surface-1); border: 1px solid var(--rs-border); border-radius: 7px;
    padding: 6px 10px; font-size: 11px; color: var(--rs-text);
    transition: border-color 0.2s; outline: none;
}
.ev-input:focus { border-color: color-mix(in srgb, var(--rs-red-400) 40%, transparent); }
.ev-input select, textarea.ev-input { resize: vertical; }

/* ── CVSS v3.1 Dedicated Panel (Theme-aware & Responsive) ── */
.rs-cvss-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.3125rem;
    padding: 0.1875rem 0.5rem;
    border-radius: var(--rs-r-xs, 4px);
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1.25;
    white-space: nowrap;
}
.rs-cvss-panel {
    border-radius: var(--rs-r-md, 10px);
    border: 1px solid var(--rs-border);
    background: var(--rs-surface-2);
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.875rem;
    min-width: 0;
}
.rs-cvss-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.375rem;
}
.rs-cvss-hero {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0.75rem;
    min-width: 0;
}
@media (min-width: 768px) {
    .rs-cvss-hero {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr);
    }
}
.rs-cvss-score-box,
.rs-cvss-vector-box {
    border-radius: var(--rs-r-sm, 6px);
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border);
    padding: 0.875rem;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.rs-cvss-scale-track {
    position: relative;
    display: flex;
    height: 6px;
    border-radius: 9999px;
    overflow: visible;
    background: var(--rs-surface-3);
    gap: 2px;
}
.rs-cvss-scale-track > span {
    display: block;
    height: 100%;
    border-radius: 9999px;
}
.rs-cvss-scale-marker {
    position: absolute;
    top: -3px;
    width: 12px;
    height: 12px;
    border-radius: 9999px;
    border: 2px solid var(--rs-surface-1);
    box-shadow: 0 0 0 1px var(--rs-border-strong);
    pointer-events: none;
}
.rs-cvss-scale-labels {
    display: flex;
    justify-content: space-between;
    font-size: 0.6875rem;
    color: var(--rs-text-3);
    margin-top: 0.375rem;
}
.rs-cvss-subscores {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.5rem;
    margin-top: 0.75rem;
    padding-top: 0.625rem;
    border-top: 1px solid var(--rs-border-subtle);
}
.rs-cvss-subscores > div {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
    font-size: 0.6875rem;
    min-width: 0;
}
.rs-cvss-subscores strong {
    font-size: 0.8125rem;
    font-weight: 600;
}
.rs-cvss-vector-code {
    font-family: var(--rs-font-mono, ui-monospace, monospace);
    font-size: 0.8125rem;
    line-height: 1.5;
    color: var(--rs-text);
    background: var(--rs-surface-3);
    border: 1px solid var(--rs-border);
    border-radius: var(--rs-r-sm, 6px);
    padding: 0.625rem 0.75rem;
    overflow-wrap: anywhere;
    word-break: break-all;
}
.rs-cvss-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 0.625rem;
}
.rs-cvss-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.375rem;
    min-height: 36px;
    padding: 0.375rem 0.75rem;
    border-radius: var(--rs-r-sm, 6px);
    border: 1px solid var(--rs-border);
    background: var(--rs-surface-2);
    color: var(--rs-text-2);
    font-size: 0.75rem;
    font-weight: 500;
    text-decoration: none;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.rs-cvss-btn:hover {
    background: var(--rs-surface-3);
    border-color: var(--rs-border-strong);
    color: var(--rs-text);
}
@media (pointer: coarse) {
    .rs-cvss-btn { min-height: 44px; padding: 0.5rem 0.875rem; }
}
.rs-cvss-explain {
    border-radius: var(--rs-r-sm, 6px);
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border);
    padding: 0.75rem 0.875rem;
    min-width: 0;
}
.rs-cvss-metrics-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0.5rem;
    min-width: 0;
}
@media (min-width: 560px) {
    .rs-cvss-metrics-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (min-width: 1024px) {
    .rs-cvss-metrics-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}
.rs-cvss-metric-card {
    border-radius: var(--rs-r-sm, 6px);
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border-subtle);
    padding: 0.625rem 0.75rem;
    min-width: 0;
}
.rs-cvss-code-tag {
    flex-shrink: 0;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.0625rem 0.375rem;
    border-radius: var(--rs-r-xs, 4px);
    border: 1px solid;
    line-height: 1.3;
}
.rs-cvss-legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.375rem 0.875rem;
    padding-top: 0.625rem;
    border-top: 1px solid var(--rs-border-subtle);
    font-size: 0.75rem;
    color: var(--rs-text-3);
}

/* ── Error ── */
.ev-error { font-size: 11px; color: var(--rs-danger); background: color-mix(in srgb, var(--rs-danger) 8%, transparent); padding: 6px 10px; border-radius: 6px; border: 1px solid color-mix(in srgb, var(--rs-danger) 20%, transparent); }
</style>

<script>
function evidencePanel(temuanId, initialCount) {
    return {
        temuanId,
        open: false,
        loaded: false,
        loading: false,
        capturing: false,
        items: [],
        count: initialCount,
        errorMsg: '',
        showUrlInput: false,
        showTextInput: false,
        customUrl: '',
        urlLabel: '',
        textTipe: 'http_response',
        textLabel: '',
        textContent: '',

        csrf() {
            return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        },

        async load() {
            this.loading = true;
            this.loaded = true;
            try {
                const r = await fetch(`/evidence/${this.temuanId}`, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
                });
                const d = await r.json();
                this.items = d.evidence ?? [];
                this.count = this.items.length;
            } catch (e) {
                this.errorMsg = 'Gagal memuat bukti.';
            }
            this.loading = false;
        },

        async captureScreenshot() {
            this.capturing = true;
            this.errorMsg = '';
            try {
                const r = await fetch(`/evidence/${this.temuanId}/capture-screenshot`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
                });
                const d = await r.json();
                if (d.success) {
                    const idx = this.items.findIndex(i => i.id === d.evidence.id);
                    if (idx >= 0) this.items[idx] = d.evidence;
                    else this.items.push(d.evidence);
                    this.count = this.items.length;
                } else {
                    this.errorMsg = d.error ?? 'Gagal capture screenshot.';
                }
            } catch (e) { this.errorMsg = 'Gagal menghubungi server.'; }
            this.capturing = false;
        },

        async captureCustomUrl() {
            if (!this.customUrl) return;
            this.capturing = true;
            this.errorMsg = '';
            try {
                const r = await fetch(`/evidence/${this.temuanId}/capture-url`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                    body: JSON.stringify({ url: this.customUrl, label: this.urlLabel || null })
                });
                const d = await r.json();
                if (d.success) {
                    this.items.push(d.evidence);
                    this.count = this.items.length;
                    this.customUrl = ''; this.urlLabel = ''; this.showUrlInput = false;
                } else { this.errorMsg = d.error ?? 'Gagal capture URL.'; }
            } catch (e) { this.errorMsg = 'Gagal menghubungi server.'; }
            this.capturing = false;
        },

        async uploadFile(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.capturing = true;
            this.errorMsg = '';
            const fd = new FormData();
            fd.append('file', file);
            fd.append('label', file.name);
            fd.append('_token', this.csrf());
            try {
                const r = await fetch(`/evidence/${this.temuanId}/upload`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                    body: fd
                });
                const d = await r.json();
                if (d.success) {
                    this.items.push(d.evidence);
                    this.count = this.items.length;
                } else { this.errorMsg = d.error ?? 'Gagal upload.'; }
            } catch (e) { this.errorMsg = 'Gagal upload file.'; }
            this.capturing = false;
            event.target.value = '';
        },

        async addText() {
            if (!this.textLabel || !this.textContent) return;
            this.capturing = true;
            this.errorMsg = '';
            try {
                const r = await fetch(`/evidence/${this.temuanId}/add-text`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                    body: JSON.stringify({ tipe: this.textTipe, label: this.textLabel, content: this.textContent })
                });
                const d = await r.json();
                if (d.success) {
                    this.items.push(d.evidence);
                    this.count = this.items.length;
                    this.textLabel = ''; this.textContent = ''; this.showTextInput = false;
                } else { this.errorMsg = d.error ?? 'Gagal menyimpan teks.'; }
            } catch (e) { this.errorMsg = 'Gagal menghubungi server.'; }
            this.capturing = false;
        },

        async toggleVerify(ev) {
            try {
                const r = await fetch(`/evidence-item/${ev.id}/verify`, {
                    method: 'PATCH',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
                });
                const d = await r.json();
                if (d.success) {
                    const idx = this.items.findIndex(i => i.id === ev.id);
                    if (idx >= 0) this.items[idx].is_verified = d.is_verified;
                }
            } catch (e) { this.errorMsg = 'Gagal toggle verify.'; }
        },

        deleteEvidence(evId) {
            rsConfirm({
                title: 'Hapus Bukti',
                message: 'Bukti ini akan dihapus secara permanen dari temuan.',
                type: 'danger',
                confirmText: 'Ya, hapus bukti',
                onConfirm: () => this._doDeleteEvidence(evId),
            });
        },

        async _doDeleteEvidence(evId) {
            try {
                const r = await fetch(`/evidence-item/${evId}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
                });
                const d = await r.json();
                if (d.success) {
                    this.items = this.items.filter(i => i.id !== evId);
                    this.count = this.items.length;
                }
            } catch (e) { this.errorMsg = 'Gagal menghapus.'; }
        }
    };
}
</script>
@endonce
