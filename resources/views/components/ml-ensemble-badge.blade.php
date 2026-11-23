{{--
    ml-ensemble-badge.blade.php
    Badge kompak untuk menampilkan hasil Ensemble ML (RF + XGBoost).
    Usage: <x-ml-ensemble-badge :prediction="$mlResult" />
    Props: $prediction : array|null
--}}
@props(['prediction' => null])

@if($prediction)
@php
    $ensembleSev  = $prediction['ensemble_severity']   ?? $prediction['ml_predicted_severity'] ?? 'UNKNOWN';
    $ensembleConf = $prediction['ensemble_confidence'] ?? $prediction['ml_confidence'] ?? 0;
    $rfSev        = data_get($prediction, 'rf.severity',  '?');
    $xgbSev       = data_get($prediction, 'xgb.severity', '?');
    $agreement    = $prediction['agreement'] ?? ($rfSev === $xgbSev);
    $konsensus    = $prediction['konsensus'] ?? $ensembleSev;
    $confPct      = round($ensembleConf * 100, 1);

    // Map UPPERCASE severity → RS token colors
    $sevMap = [
        'CRITICAL' => ['color' => 'var(--rs-sev-critical)', 'tint' => 'rgba(255,77,106,.12)', 'label' => 'Kritis'],
        'HIGH'     => ['color' => 'var(--rs-sev-high)',     'tint' => 'rgba(242,140,40,.12)',  'label' => 'Tinggi'],
        'MEDIUM'   => ['color' => 'var(--rs-sev-medium)',   'tint' => 'rgba(233,192,63,.12)',  'label' => 'Sedang'],
        'LOW'      => ['color' => 'var(--rs-sev-low)',      'tint' => 'rgba(61,183,164,.12)',  'label' => 'Rendah'],
        'NONE'     => ['color' => 'var(--rs-text-3)',       'tint' => 'var(--rs-surface-2)',   'label' => 'Aman'],
    ];
    $col = $sevMap[$ensembleSev] ?? $sevMap['NONE'];

    $modelAgrees = fn($sev) => $sev === $ensembleSev;
@endphp

<div class="flex items-center gap-2 flex-wrap text-xs"
     title="Ensemble: RF={{ $rfSev }} | XGB={{ $xgbSev }} | Konsensus={{ $konsensus }}">

    {{-- Chip severity ensemble --}}
    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded font-semibold rs-mono"
          style="background:{{ $col['tint'] }};color:{{ $col['color'] }};border:1px solid {{ $col['color'] }}40;">
        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
        </svg>
        {{ $col['label'] }}
    </span>

    {{-- Bar confidence --}}
    <span class="inline-flex items-center gap-1.5" title="Confidence: {{ $confPct }}%">
        <span class="rs-tabular text-xs" style="color:var(--rs-text-2);">{{ $confPct }}%</span>
        <span class="relative h-1.5 w-16 rounded-full overflow-hidden"
              style="background:var(--rs-border-subtle);">
            <span class="absolute inset-y-0 left-0 rounded-full"
                  style="width:{{ $confPct }}%;background:{{ $col['color'] }};transition:width .4s ease;"></span>
        </span>
    </span>

    {{-- Model agreement pills --}}
    <span class="inline-flex items-center gap-1">
        {{-- RF --}}
        <span class="rs-mono text-[10px] px-1.5 py-0.5 rounded"
              style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);"
              title="Random Forest: {{ $rfSev }}">
            RF {{ $modelAgrees($rfSev) ? '✓' : '≠' }}
        </span>
        {{-- XGB --}}
        <span class="rs-mono text-[10px] px-1.5 py-0.5 rounded"
              style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text-2);"
              title="XGBoost: {{ $xgbSev }}">
            XGB {{ $modelAgrees($xgbSev) ? '✓' : '≠' }}
        </span>
        {{-- LLM --}}
        <span class="rs-mono text-[10px] px-1.5 py-0.5 rounded"
              style="background:var(--rs-surface-2);border:1px solid {{ $agreement ? 'var(--rs-success)' : 'var(--rs-sev-high)' }};
                     color:{{ $agreement ? 'var(--rs-success)' : 'var(--rs-sev-high)' }};"
              title="{{ $agreement ? 'LLM sepakat dengan ensemble' : 'LLM tidak sepakat dengan ensemble' }}">
            LLM {{ $agreement ? '✓' : '≠' }}
        </span>
    </span>
</div>
@endif
