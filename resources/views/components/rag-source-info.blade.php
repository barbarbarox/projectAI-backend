{{-- RAG Source Info Box Component --}}
{{-- Usage: <x-rag-source-info :scan="$scan" /> --}}

@props(['scan'])

@php
    $ragRefs = $scan->rag_references ?? [];
    $hasRag = is_array($ragRefs) && count($ragRefs) > 0;
    $modeRag = $scan->mode_rag ?? 'dengan_rag';
    $modeAi = $scan->mode_ai ?? 'dengan_ai';

    $sourceLabels = [
        'cisa-kev'          => ['label' => 'CISA KEV',           'code' => 'KEV'],
        'attck'             => ['label' => 'MITRE ATT&CK',       'code' => 'ATT&CK'],
        'cwe'               => ['label' => 'CWE',                'code' => 'CWE'],
        'capec'             => ['label' => 'CAPEC',              'code' => 'CAPEC'],
        'owasp-cheatsheet'  => ['label' => 'OWASP',             'code' => 'OWASP'],
        'nvd-cve'           => ['label' => 'NVD CVE',           'code' => 'CVE'],
        'huggingface'       => ['label' => 'HuggingFace Dataset','code' => 'HF'],
    ];

    $uniqueSources = $hasRag ? collect($ragRefs)->pluck('source')->unique()->filter()->values() : collect();
    $avgScore      = $hasRag ? round(collect($ragRefs)->avg(fn($r) => $r['sem_score'] ?? $r['score'] ?? 0) * 100) : 0;
    $totalChunks   = $hasRag ? count($ragRefs) : 0;
    $highRelevance = $hasRag ? collect($ragRefs)->filter(fn($r) => ($r['relevansi'] ?? '') === 'tinggi')->count() : 0;
@endphp

<div class="rs-panel" style="position:relative;overflow:hidden;">

    {{-- Header --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="
                width:32px;height:32px;border-radius:var(--rs-r-sm);
                background:var(--rs-surface-2);border:1px solid var(--rs-border);
                display:flex;align-items:center;justify-content:center;
                color:var(--rs-text-2);flex-shrink:0;
            ">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div>
                <h3 style="font-size:13px;font-weight:600;color:var(--rs-text);margin:0 0 2px;">
                    Sumber Data RAG (Knowledge Base)
                </h3>
                <p style="font-size:11px;color:var(--rs-text-3);margin:0;">
                    Informasi basis pengetahuan yang digunakan dalam analisis
                </p>
            </div>
        </div>

        {{-- RAG status badge --}}
        @if($modeRag === 'dengan_rag')
            <span class="rs-status" style="font-size:11px;font-weight:500;padding:4px 10px;border-radius:99px;background:color-mix(in srgb,var(--rs-success) 10%,transparent);border:1px solid color-mix(in srgb,var(--rs-success) 25%,transparent);color:var(--rs-success);">
                <span class="rs-pulse-dot"></span>
                RAG aktif
            </span>
        @else
            <span class="rs-status" style="font-size:11px;font-weight:500;padding:4px 10px;border-radius:99px;background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-3);">
                <span class="rs-status-dot" style="background:var(--rs-text-disabled);"></span>
                RAG nonaktif
            </span>
        @endif
    </div>

    {{-- ── State 1: RAG not used ── --}}
    @if($modeRag !== 'dengan_rag')
        <div style="
            border-radius:var(--rs-r-md);
            background:var(--rs-surface-2);
            border:1px dashed var(--rs-border);
            padding:20px;text-align:center;
        ">
            <div style="
                width:36px;height:36px;margin:0 auto 10px;border-radius:50%;
                background:var(--rs-surface-3);border:1px solid var(--rs-border);
                display:flex;align-items:center;justify-content:center;
                color:var(--rs-text-3);
            ">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p style="font-size:13px;color:var(--rs-text-2);margin:0 0 4px;">
                Analisis ini dilakukan
                <span style="color:var(--rs-warning);font-weight:500;">tanpa RAG</span>
            </p>
            <p style="font-size:11px;color:var(--rs-text-3);margin:0;">
                AI menggunakan pengetahuan dasar bawaan tanpa referensi knowledge base tambahan.
            </p>
        </div>

    {{-- ── State 2: RAG enabled but no refs ── --}}
    @elseif(!$hasRag)
        <div style="
            border-radius:var(--rs-r-md);
            background:color-mix(in srgb,var(--rs-warning) 6%,transparent);
            border:1px dashed color-mix(in srgb,var(--rs-warning) 30%,transparent);
            padding:20px;text-align:center;
        ">
            <div style="
                width:36px;height:36px;margin:0 auto 10px;border-radius:50%;
                background:color-mix(in srgb,var(--rs-warning) 12%,transparent);
                border:1px solid color-mix(in srgb,var(--rs-warning) 25%,transparent);
                display:flex;align-items:center;justify-content:center;
                color:var(--rs-warning);
            ">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <p style="font-size:13px;color:var(--rs-warning);margin:0 0 4px;font-weight:500;">
                RAG aktif, tetapi tidak ditemukan referensi yang relevan
            </p>
            <p style="font-size:11px;color:var(--rs-text-3);margin:0;">
                Knowledge base tidak memiliki data yang cukup relevan untuk query ini.
                Hasil analisis mungkin bersifat indikatif.
            </p>
        </div>

    {{-- ── State 3: RAG with refs ── --}}
    @else
        {{-- Stats row --}}
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px;">
            <div style="
                background:var(--rs-surface-2);border:1px solid var(--rs-border);
                border-radius:var(--rs-r-md);padding:12px;text-align:center;
            ">
                <div class="rs-tabular" style="font-size:20px;font-weight:800;color:var(--rs-text);">
                    {{ $totalChunks }}
                </div>
                <p style="font-size:11px;color:var(--rs-text-3);margin:4px 0 0;">Dokumen Referensi</p>
            </div>

            <div style="
                background:var(--rs-surface-2);border:1px solid var(--rs-border);
                border-radius:var(--rs-r-md);padding:12px;text-align:center;
            ">
                @php
                    $scoreVar = $avgScore >= 75 ? 'var(--rs-success)' : ($avgScore >= 60 ? 'var(--rs-warning)' : 'var(--rs-danger)');
                @endphp
                <div class="rs-tabular" style="font-size:20px;font-weight:800;color:{{ $scoreVar }};">
                    {{ $avgScore }}%
                </div>
                <p style="font-size:11px;color:var(--rs-text-3);margin:4px 0 0;">Rata-rata Relevansi</p>
            </div>

            <div style="
                background:var(--rs-surface-2);border:1px solid var(--rs-border);
                border-radius:var(--rs-r-md);padding:12px;text-align:center;
            ">
                <div class="rs-tabular" style="font-size:20px;font-weight:800;color:var(--rs-text);">
                    {{ $uniqueSources->count() }}
                </div>
                <p style="font-size:11px;color:var(--rs-text-3);margin:4px 0 0;">Sumber Data</p>
            </div>
        </div>

        {{-- Source badges — neutral rs-tag style --}}
        <div style="margin-bottom:16px;">
            <p style="font-size:12px;color:var(--rs-text-2);margin:0 0 8px;font-weight:500;">
                Sumber data yang digunakan:
            </p>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                @foreach($uniqueSources as $src)
                    @php
                        $cleanSrc = str_replace('hf:', '', $src);
                        $info = $sourceLabels[$cleanSrc] ?? ['label' => ucfirst($cleanSrc), 'code' => strtoupper($cleanSrc)];
                    @endphp
                    <div class="rs-tag" style="display:flex;align-items:center;gap:6px;padding:4px 10px;">
                        <span style="width:5px;height:5px;border-radius:50%;background:var(--rs-text-3);flex-shrink:0;"></span>
                        <span style="font-size:12px;">{{ $info['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Collapsible reference detail --}}
        <div x-data="{ showDetail: false }">
            <button @click="showDetail = !showDetail"
                    style="
                        display:flex;align-items:center;gap:6px;
                        font-size:12px;color:var(--rs-red-400);background:none;border:none;
                        cursor:pointer;padding:0;margin-bottom:12px;
                        transition:opacity var(--rs-dur-fast) var(--rs-ease);
                    "
                    onmouseenter="this.style.opacity='0.75'"
                    onmouseleave="this.style.opacity='1'">
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-150"
                     width="14" height="14"
                     :class="showDetail ? 'rotate-90' : ''"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span x-text="showDetail ? 'Sembunyikan detail referensi' : 'Lihat detail referensi ({{ $totalChunks }} dokumen)'"></span>
            </button>

            <div x-show="showDetail" x-collapse>
                <p style="font-size:11px;color:var(--rs-text-3);font-style:italic;margin:0 0 10px;">
                    * Dokumen sumber asli mungkin berbahasa Inggris dari database internasional (NVD, MITRE, dll).
                </p>
                <div style="display:flex;flex-direction:column;gap:8px;max-height:400px;overflow-y:auto;padding-right:4px;">
                    @foreach(array_slice($ragRefs, 0, 5) as $i => $ref)
                    @php
                        $refSrc   = str_replace('hf:', '', $ref['source'] ?? 'General');
                        $refInfo  = $sourceLabels[$refSrc] ?? ['label' => ucfirst($refSrc), 'code' => strtoupper($refSrc)];
                        $score    = round(($ref['sem_score'] ?? $ref['score'] ?? 0) * 100);
                        $scoreCol = $score >= 78 ? 'var(--rs-success)' : ($score >= 65 ? 'var(--rs-warning)' : 'var(--rs-danger)');
                    @endphp
                    <div style="
                        background:var(--rs-surface-2);border:1px solid var(--rs-border);
                        border-radius:var(--rs-r-md);padding:12px;font-size:13px;
                        transition:border-color var(--rs-dur-fast) var(--rs-ease);
                    "
                         onmouseenter="this.style.borderColor='var(--rs-border-strong)'"
                         onmouseleave="this.style.borderColor='var(--rs-border)'">

                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                            <div style="display:flex;align-items:center;gap:8px;">
                                <span class="rs-tabular" style="font-size:11px;color:var(--rs-text-3);">
                                    #{{ $i + 1 }}
                                </span>
                                <span class="rs-tag" style="font-size:11px;padding:2px 8px;">
                                    {{ $refInfo['label'] }}
                                </span>
                            </div>
                            <span class="rs-tabular" style="font-size:12px;font-weight:500;color:{{ $scoreCol }};">
                                {{ $score }}% relevan
                            </span>
                        </div>

                        @if(!empty($ref['title']))
                            <p style="font-size:12px;font-weight:600;color:var(--rs-text);margin:0 0 4px;">
                                {{ $ref['title'] }}
                            </p>
                        @endif

                        <p style="font-size:12px;color:var(--rs-text-3);line-height:1.6;margin:0;
                                   overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;
                                   cursor:pointer;"
                           onclick="
                               const el=this;
                               if(el.style.webkitLineClamp==='none'){el.style.webkitLineClamp='2';}
                               else{el.style.webkitLineClamp='none';}
                           ">
                            {{ $ref['content'] ?? '' }}
                        </p>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

</div>
