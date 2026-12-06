@extends('layouts.app')
@section('title', 'Hasil Scan URL — RedSim')
@section('header', 'Hasil Pemindaian URL')
@section('subheader', ucfirst($scan->mode_scan) . ' — ' . $scan->target)
@section('page_feature', 'pemindai-url')

@section('content')
@php
    $data = $scan->data_mentah ?? [];
    $isIntens = $scan->mode_scan === 'intens';
    $hasAI = $scan->verdict !== null;
@endphp

<div class="space-y-5 sm:space-y-6 min-w-0 max-w-full">
    {{-- Skor Keamanan Overview (Menggunakan util tunggal RsUi::getScoreTone & getStatusTone) --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="rs-panel p-4 sm:p-6 text-center min-w-0">
            @php
                $skorAI    = $scan->skor_keamanan ?? null;
                $skorRep   = $data['skor_reputasi'] ?? 0;
                $skorUtama = $skorAI ?? $skorRep;
                $toneUtama = \App\Support\RsUi::getScoreTone($skorUtama);
                $toneRep   = \App\Support\RsUi::getScoreTone($skorRep);
            @endphp
            <div class="text-3xl sm:text-4xl font-black rs-tabular" style="color: {{ $toneUtama['color'] }}">{{ $skorUtama }}<span class="text-sm font-normal" style="color:var(--rs-text-3)">/100</span></div>
            <div class="mt-1.5">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium rounded"
                      style="background:{{ $toneUtama['bg'] }};color:{{ $toneUtama['color'] }};border:1px solid {{ $toneUtama['border'] }};">
                    {!! \App\Support\RsUi::renderIcon($toneUtama['icon'], 12) !!}
                    <span>{{ $toneUtama['label'] }}</span>
                </span>
            </div>
            @if($skorAI !== null)
                <p class="text-xs mt-1.5 font-semibold" style="color:var(--rs-text-2)">Skor Keamanan</p>
                <p class="text-[10px] mt-0.5" style="color:var(--rs-text-3)">Analisis AI (0–100)</p>
                @if($skorRep != $skorAI)
                <div class="mt-2 pt-2" style="border-top:1px solid var(--rs-border)">
                    <span class="text-xs sm:text-sm font-semibold rs-tabular" style="color:{{ $toneRep['color'] }}">{{ $skorRep }}/100 ({{ $toneRep['label'] }})</span>
                    <p class="text-[10px]" style="color:var(--rs-text-3)">Skor Reputasi (VT/URLScan)</p>
                </div>
                @endif
            @else
                <p class="text-xs mt-1.5" style="color:var(--rs-text-3)">Skor Reputasi</p>
                <p class="text-[10px] mt-0.5" style="color:var(--rs-text-3)">VirusTotal / URLScan</p>
            @endif
        </div>
        <div class="rs-panel p-4 sm:p-6 text-center flex flex-col items-center justify-center min-w-0">
            @php
                $status = $data['status'] ?? 'unknown';
                $stTone = \App\Support\RsUi::getStatusTone($status);
            @endphp
            <div class="text-base sm:text-lg font-bold flex items-center justify-center gap-1.5 flex-wrap" style="color: {{ $stTone['color'] }};">
                {!! \App\Support\RsUi::renderIcon($stTone['icon'], 18) !!}
                <span>{{ $stTone['label'] }}</span>
            </div>
            <p class="text-xs mt-1" style="color:var(--rs-text-3)">Status Keamanan</p>
        </div>
        <div class="rs-panel p-4 sm:p-6 text-center flex flex-col items-center justify-center min-w-0">
            @php
                $vtMal = (int) ($data['virustotal']['malicious_count'] ?? 0);
                $vtTot = (int) ($data['virustotal']['total_engines'] ?? 0);
                $vtTone = \App\Support\RsUi::getCountTone($vtMal, 'danger');
            @endphp
            <div class="text-base sm:text-lg font-bold rs-tabular" style="color:{{ $vtTone['color'] }}">{{ $vtMal }}/{{ $vtTot }}</div>
            <span class="text-[11px] mt-0.5 inline-flex items-center gap-1" style="color:{{ $vtTone['subColor'] }}">
                {!! \App\Support\RsUi::renderIcon($vtTone['icon'], 11) !!}
                <span>{{ $vtMal === 0 ? 'Aman (0 deteksi)' : $vtMal . ' vendor menandai' }}</span>
            </span>
            <p class="text-xs mt-1" style="color:var(--rs-text-3)">Vendor VT Flag</p>
        </div>
        <div class="rs-panel p-4 sm:p-6 text-center flex flex-col items-center justify-center min-w-0">
            @php
                $hdrSkor = $data['security_headers']['skor'] ?? 0;
                $hdrTone = \App\Support\RsUi::getScoreTone($hdrSkor);
            @endphp
            <div class="text-base sm:text-lg font-bold rs-tabular" style="color:{{ $hdrTone['color'] }}">{{ $hdrSkor }}/100</div>
            <span class="text-[11px] mt-0.5 inline-flex items-center gap-1" style="color:{{ $hdrTone['color'] }}">
                {!! \App\Support\RsUi::renderIcon($hdrTone['icon'], 11) !!}
                <span>{{ $hdrTone['label'] }}</span>
            </span>
            <p class="text-xs mt-1" style="color:var(--rs-text-3)">Skor Headers</p>
        </div>
    </div>

    {{-- Skor Breakdown (Intens Only) --}}
    @if($isIntens && !empty($data['skor_breakdown']))
    <div class="rs-panel p-4 sm:p-6 min-w-0">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg> Breakdown Skor Keamanan</h3>
        @php $breakdown = $data['skor_breakdown']; @endphp
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3">
            @foreach(['virustotal' => 'VirusTotal', 'headers' => 'Headers', 'ssl' => 'SSL/TLS', 'cookies' => 'Cookies', 'cors' => 'CORS', 'http_methods' => 'HTTP Methods', 'redirects' => 'Redirects'] as $key => $label)
            @if(isset($breakdown[$key]))
            <div class="rs-panel p-3 text-center">
                @php
                    $bSkor = $breakdown[$key]['skor'] ?? 0;
                    $bTone = \App\Support\RsUi::getScoreTone($bSkor);
                @endphp
                <div class="text-lg font-bold rs-tabular" style="color:{{ $bTone['color'] }}">{{ $bSkor }}</div>
                <p class="text-[11px] font-medium" style="color:{{ $bTone['color'] }}">{{ $bTone['label'] }}</p>
                <p class="text-xs mt-0.5" style="color:var(--rs-text-2)">{{ $label }}</p>
                <p class="text-[10px]" style="color:var(--rs-text-3)">{{ $breakdown[$key]['bobot'] ?? '' }}</p>
            </div>
            @endif
            @endforeach
        </div>
        {{-- Bonus & Penalties --}}
        <div class="flex flex-wrap gap-2 mt-3">
            @if(($breakdown['email_security']['bonus'] ?? 0) > 0)
            <span class="text-xs px-2 py-1 rounded-lg bg-green-500/10 text-green-400 border border-green-500/20">+{{ $breakdown['email_security']['bonus'] }} Email Security</span>
            @endif
            @if(($breakdown['exposed_files']['penalty'] ?? 0) < 0)
            <span class="text-xs px-2 py-1 rounded-lg bg-red-500/10 text-red-400 border border-red-500/20">{{ $breakdown['exposed_files']['penalty'] }} File Sensitif</span>
            @endif
            @if(($breakdown['open_ports']['penalty'] ?? 0) < 0)
            <span class="text-xs px-2 py-1 rounded-lg bg-red-500/10 text-red-400 border border-red-500/20">{{ $breakdown['open_ports']['penalty'] }} Port Terbuka</span>
            @endif
        </div>
    </div>
    @endif

    {{-- SSL Certificate --}}
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg> Status SSL/TLS</h3>
        @php $ssl = $data['ssl'] ?? []; @endphp
        <div class="grid md:grid-cols-3 gap-4">
            <div>
                <p class="text-xs " style="color:var(--rs-text-3)">Status</p>
                @php
                    $sslStatus = $ssl['status'] ?? 'unknown';
                    $sslColor = match($sslStatus) { 'valid' => 'text-green-400', 'expired' => 'text-red-400', 'self_signed' => 'text-yellow-400', default => 'text-gray-400' };
                    $sslLabel = match($sslStatus) { 'valid' => 'Valid', 'expired' => 'Expired', 'self_signed' => 'Self-Signed', 'tidak_https' => 'Tidak HTTPS', default => 'Error' };
                @endphp
                <p class="text-sm font-medium {{ $sslColor }} flex items-center gap-1.5">
                    @if($sslStatus === 'valid') <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    @elseif($sslStatus === 'expired') <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    @elseif($sslStatus === 'self_signed') <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    @elseif($sslStatus === 'tidak_https') <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"></path></svg>
                    @endif
                    {{ $sslLabel }}
                </p>
            </div>
            @if(!empty($ssl['issuer']))
            <div>
                <p class="text-xs " style="color:var(--rs-text-3)">Penerbit</p>
                <p class="text-sm font-medium">{{ $ssl['issuer'] }}</p>
            </div>
            @endif
            @if(!empty($ssl['days_until_expiry']))
            <div>
                <p class="text-xs " style="color:var(--rs-text-3)">Kedaluwarsa</p>
                <p class="text-sm font-medium {{ $ssl['days_until_expiry'] < 30 ? 'text-yellow-400' : 'text-green-400' }}">{{ $ssl['days_until_expiry'] }} hari lagi</p>
            </div>
            @endif
            @if($isIntens && !empty($ssl['protocol']))
            <div>
                <p class="text-xs " style="color:var(--rs-text-3)">Protokol</p>
                <p class="text-sm font-medium {{ ($ssl['weak_protocol'] ?? false) ? 'text-red-400' : '' }}">{{ $ssl['protocol'] }} @if($ssl['weak_protocol'] ?? false) <span class="text-xs text-red-400 font-semibold">[Lemah]</span> @endif</p>
            </div>
            @endif
            @if($isIntens && !empty($ssl['cipher_name']))
            <div>
                <p class="text-xs " style="color:var(--rs-text-3)">Cipher Suite</p>
                <p class="text-sm font-medium {{ ($ssl['weak_cipher'] ?? false) ? 'text-red-400' : '' }}">{{ $ssl['cipher_name'] }} ({{ $ssl['cipher_bits'] ?? '?' }}-bit)</p>
            </div>
            @endif
            @if($isIntens && !empty($ssl['signature_alg']))
            <div>
                <p class="text-xs " style="color:var(--rs-text-3)">Signature Algorithm</p>
                <p class="text-sm font-medium {{ ($ssl['weak_signature'] ?? false) ? 'text-red-400' : '' }}">{{ $ssl['signature_alg'] }}</p>
            </div>
            @endif
        </div>
        @if($isIntens && !empty($ssl['masalah']))
        <div class="mt-3 space-y-1">
            @foreach($ssl['masalah'] as $masalah)
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-red-500/5 border border-red-500/20">
                <svg class="w-3.5 h-3.5 text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <span class="text-xs text-red-400">{{ $masalah }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Security Headers --}}
    <div class="rs-panel p-4 sm:p-6 min-w-0">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg> Security Headers ({{ $isIntens ? '15' : '6' }} Diperiksa)</h3>
        @php $headers = $isIntens ? ($data['security_headers']['headers_keamanan'] ?? []) : ($data['security_headers']['headers'] ?? []); @endphp
        <div class="space-y-2">
            @foreach($headers as $name => $info)
            <div class="flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-2 px-3 sm:px-4 py-2.5 rounded-lg {{ ($info['ada'] ?? false) ? (($info['status'] ?? '') === 'baik' ? 'bg-green-500/5 border border-green-500/20' : 'bg-yellow-500/5 border border-yellow-500/20') : 'bg-red-500/5 border border-red-500/20' }}">
                <div class="flex items-start sm:items-center gap-2.5 sm:gap-3 flex-1 min-w-0">
                    @if(($info['ada'] ?? false) && ($info['status'] ?? '') === 'baik')
                        <svg class="w-4 h-4 text-green-400 shrink-0 mt-0.5 sm:mt-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    @elseif(($info['ada'] ?? false) && ($info['status'] ?? '') === 'misconfigured')
                        <svg class="w-4 h-4 text-yellow-400 shrink-0 mt-0.5 sm:mt-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    @else
                        <svg class="w-4 h-4 text-red-400 shrink-0 mt-0.5 sm:mt-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    @endif
                    <div class="min-w-0 flex-1">
                        <span class="text-sm font-medium flex flex-wrap items-center gap-1.5 break-words">{{ $name }} @if($info['kritis'] ?? false)<span class="text-[10px] px-1.5 py-0.5 rounded bg-red-500/20 text-red-300 shrink-0">Kritis</span>@endif</span>
                        @if($isIntens && !empty($info['deskripsi']))
                        <p class="text-[11px] break-words" style="color:var(--rs-text-3)">{{ $info['deskripsi'] }}</p>
                        @endif
                        @if($isIntens && !empty($info['catatan']))
                        <p class="text-[11px] text-yellow-400 break-words">{{ $info['catatan'] }}</p>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 sm:ml-3 pl-6 sm:pl-0">
                    @if($info['ada'] ?? false)
                    <span class="text-xs font-mono {{ ($info['status'] ?? '') === 'baik' ? 'text-green-400' : 'text-yellow-400' }}">+{{ $info['poin'] ?? 0 }}@if($isIntens)/{{ $info['max_poin'] ?? 0 }}@endif</span>
                    @else
                    <span class="text-xs text-red-400">Tidak ada</span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        @if($isIntens && !empty($data['security_headers']['headers_sensitif']))
        <div class="mt-4 pt-4 border-t" style="border-color:var(--rs-border)">
            <h4 class="text-xs font-semibold text-yellow-400 mb-2 flex items-center gap-1.5"><svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg> Headers yang Expose Informasi</h4>
            @foreach($data['security_headers']['headers_sensitif'] as $name => $info)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 px-3 sm:px-4 py-2 rounded-lg bg-yellow-500/5 border border-yellow-500/20 mb-1.5">
                <div class="min-w-0">
                    <span class="text-sm text-yellow-400 break-words">{{ $name }}</span>
                    @if(is_array($info))
                    <p class="text-[11px] break-words" style="color:var(--rs-text-3)">{{ $info['deskripsi'] ?? '' }}</p>
                    @endif
                </div>
                <span class="text-xs font-mono break-all sm:text-right shrink-0" style="color:var(--rs-text-2)">{{ is_array($info) ? ($info['nilai'] ?? '') : $info }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- DNS Reconnaissance (Intens Only) --}}
    @if($isIntens && !empty($data['dns_recon']) && empty($data['dns_recon']['error']))
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg> DNS Reconnaissance</h3>
        @php $dns = $data['dns_recon']; @endphp
        <div class="grid md:grid-cols-2 gap-4">
            {{-- IP Addresses --}}
            @if(!empty($dns['ip_addresses']))
            <div>
                <p class="text-xs mb-1" style="color:var(--rs-text-3)">IP Address</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($dns['ip_addresses'] as $ip)
                    <span class="rs-tag font-mono">{{ $ip }}</span>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Nameservers --}}
            @if(!empty($dns['nameservers']))
            <div>
                <p class="text-xs mb-1" style="color:var(--rs-text-3)">Nameservers</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($dns['nameservers'] as $ns)
                    <span class="rs-tag">{{ $ns }}</span>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- MX Records --}}
            @if(!empty($dns['mx_records']))
            <div>
                <p class="text-xs mb-1" style="color:var(--rs-text-3)">MX Records</p>
                @foreach($dns['mx_records'] as $mx)
                <div class="text-xs " style="color:var(--rs-text-2)"><span style="color:var(--rs-text-3)">[{{ $mx['priority'] ?? '?' }}]</span> {{ $mx['host'] ?? '' }}</div>
                @endforeach
            </div>
            @endif

            {{-- CDN/WAF Detection --}}
            @if(!empty($dns['cdn_waf']))
            <div>
                <p class="text-xs mb-1" style="color:var(--rs-text-3)">CDN/WAF Terdeteksi</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($dns['cdn_waf'] as $cdn)
                    <span class="px-2 py-1 rounded bg-[--rs-surface-2]/30 text-xs text-[--rs-text-3] border border-[--rs-border-subtle]">{{ $cdn }}</span>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Email Security --}}
        @if(!empty($dns['email_security']))
        <div class="mt-4 pt-4 border-t" style="border-color:var(--rs-border)">
            <h4 class="text-xs font-semibold mb-2" style="color:var(--rs-text-3)">Email Security</h4>
            <div class="flex flex-wrap gap-2">
                @foreach(['spf' => 'SPF', 'dkim' => 'DKIM', 'dmarc' => 'DMARC'] as $key => $label)
                <span class="px-3 py-1.5 rounded-lg text-xs font-medium {{ ($dns['email_security'][$key] ?? false) ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                    @if($dns['email_security'][$key] ?? false) ✓ @else ✗ @endif {{ $label }}
                </span>
                @endforeach
                <span class="px-3 py-1.5 rounded-lg text-xs font-medium {{ ($dns['dnssec'] ?? false) ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-yellow-500/10 text-yellow-400 border border-yellow-500/20' }}">
                    @if($dns['dnssec'] ?? false) ✓ @else ✗ @endif DNSSEC
                </span>
            </div>
        </div>
        @endif
    </div>
    @endif

    {{-- Port Scan (Intens Only) --}}
    @if($isIntens && !empty($data['port_scan']['ports']))
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-1 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path></svg> Port Scan</h3>
        <p class="text-xs mb-4" style="color:var(--rs-text-3)">{{ $data['port_scan']['open_count'] ?? 0 }} port terbuka dari {{ count($data['port_scan']['ports']) }} yang diperiksa</p>

        @php $openPorts = array_filter($data['port_scan']['ports'], fn($p) => $p['status'] === 'open'); @endphp

        @if(count($openPorts) > 0)
        <div class="space-y-2">
            @foreach($openPorts as $port)
            @php
                $portRisikoColor = match($port['risiko'] ?? 'rendah') {
                    'kritis' => 'border-red-500/30 bg-red-500/5',
                    'tinggi' => 'border-orange-500/30 bg-orange-500/5',
                    'sedang' => 'border-yellow-500/30 bg-yellow-500/5',
                    default => 'rs-panel',
                };
                $portBadgeColor = match($port['risiko'] ?? 'rendah') {
                    'kritis' => 'bg-red-500/20 text-red-400',
                    'tinggi' => 'bg-orange-500/20 text-orange-400',
                    'sedang' => 'bg-yellow-500/20 text-yellow-400',
                    default => 'bg-green-500/20 text-green-400',
                };
            @endphp
            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 px-3 sm:px-4 py-2.5 rounded-lg {{ $portRisikoColor }} border">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 min-w-0">
                    <span class="text-sm font-mono font-bold" style="color:var(--rs-text)">{{ $port['port'] }}</span>
                    <span class="text-sm font-medium">{{ $port['service'] }}</span>
                    <span class="text-[11px] break-words" style="color:var(--rs-text-3)">{{ $port['deskripsi'] }}</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-[10px] px-2 py-0.5 rounded {{ $portBadgeColor }} uppercase font-semibold">{{ $port['risiko'] }}</span>
                    <span class="text-xs text-green-400 font-medium">OPEN</span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="px-4 py-3 rounded-lg bg-green-500/5 border border-green-500/20 text-center">
            <span class="text-xs text-green-400">✓ Tidak ada port berisiko yang terbuka</span>
        </div>
        @endif

        @if(!empty($data['port_scan']['critical_open']))
        <div class="mt-3 px-4 py-2 rounded-lg bg-red-500/10 border border-red-500/30 flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <p class="text-xs text-red-400 font-semibold">Port kritis terbuka: {{ implode(', ', $data['port_scan']['critical_open']) }}</p>
        </div>
        @endif
    </div>
    @endif

    {{-- Cookie Security (Intens Only) --}}
    @if($isIntens && !empty($data['cookie_security']['cookies']))
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-1 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Cookie Security</h3>
        <p class="text-xs mb-4" style="color:var(--rs-text-3)">{{ $data['cookie_security']['total'] ?? 0 }} cookies ditemukan — Skor: <span class="{{ ($data['cookie_security']['skor'] ?? 100) >= 70 ? 'text-green-400' : (($data['cookie_security']['skor'] ?? 100) >= 40 ? 'text-yellow-400' : 'text-red-400') }}">{{ $data['cookie_security']['skor'] ?? 100 }}/100</span></p>

        <div class="space-y-2">
            @foreach($data['cookie_security']['cookies'] as $cookie)
            <div class="rs-panel p-3.5 sm:p-4 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <span class="text-sm font-medium font-mono break-all {{ ($cookie['is_session'] ?? false) ? 'text-yellow-400' : '' }}" @if(!($cookie['is_session'] ?? false)) style="color:var(--rs-text-2)" @endif>{{ $cookie['name'] }} @if($cookie['is_session'] ?? false)<span class="text-[10px] px-1.5 py-0.5 rounded bg-yellow-500/20 text-yellow-300 ml-1">Session</span>@endif</span>
                    <span class="text-xs shrink-0 {{ ($cookie['skor'] ?? 0) >= 70 ? 'text-green-400' : (($cookie['skor'] ?? 0) >= 40 ? 'text-yellow-400' : 'text-red-400') }}">{{ $cookie['skor'] ?? 0 }}/100</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="text-[10px] px-2 py-0.5 rounded {{ ($cookie['secure'] ?? false) ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">{{ ($cookie['secure'] ?? false) ? '✓' : '✗' }} Secure</span>
                    <span class="text-[10px] px-2 py-0.5 rounded {{ ($cookie['httponly'] ?? false) ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">{{ ($cookie['httponly'] ?? false) ? '✓' : '✗' }} HttpOnly</span>
                    <span class="text-[10px] px-2 py-0.5 rounded {{ ($cookie['samesite'] ?? null) && $cookie['samesite'] !== 'None' ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-yellow-500/10 text-yellow-400 border border-yellow-500/20' }}">SameSite: {{ $cookie['samesite'] ?? 'Tidak diset' }}</span>
                </div>
                @if(!empty($cookie['masalah']))
                <div class="mt-2 space-y-1">
                    @foreach($cookie['masalah'] as $m)
                    <p class="text-[11px] text-red-400">• {{ $m }}</p>
                    @endforeach
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- CORS Configuration (Intens Only) --}}
    @if($isIntens && !empty($data['cors_config']))
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg> CORS Configuration</h3>

        @if($data['cors_config']['vulnerable'] ?? false)
        <div class="px-4 py-3 rounded-lg bg-red-500/10 border border-red-500/30 mb-4 flex items-center gap-2">
            <svg class="w-4 h-4 text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <p class="text-sm text-red-400 font-semibold">CORS Vulnerable — Server menerima origin berbahaya</p>
        </div>
        @else
        <div class="px-4 py-3 rounded-lg bg-green-500/5 border border-green-500/20 mb-4">
            <p class="text-sm text-green-400">✓ CORS dikonfigurasi dengan aman</p>
        </div>
        @endif

        @if(!empty($data['cors_config']['masalah']))
        <div class="space-y-1 mb-3">
            @foreach($data['cors_config']['masalah'] as $m)
            <div class="flex items-start gap-2 px-3 py-1.5 rounded bg-red-500/5 border border-red-500/20">
                <svg class="w-3.5 h-3.5 text-red-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <span class="text-xs text-red-400">{{ $m }}</span>
            </div>
            @endforeach
        </div>
        @endif

        <div class="space-y-2">
            @foreach($data['cors_config']['tests'] ?? [] as $test)
            <div class="rs-panel flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 p-3">
                <div class="min-w-0">
                    <span class="text-xs" style="color:var(--rs-text-3)">Origin:</span> <code class="text-xs break-all" style="color:var(--rs-text-2)">{{ $test['test_origin'] }}</code>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-xs font-medium {{ ($test['origin_reflected'] ?? false) ? 'text-red-400' : 'text-green-400' }}">{{ ($test['origin_reflected'] ?? false) ? 'Reflected [Risk]' : 'Blocked ✓' }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- HTTP Methods (Intens Only) --}}
    @if($isIntens && !empty($data['http_methods']['methods']))
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg> HTTP Method Enumeration</h3>

        @if(!empty($data['http_methods']['masalah']))
        <div class="mb-3 space-y-1">
            @foreach($data['http_methods']['masalah'] as $m)
            <div class="px-3 py-1.5 rounded bg-red-500/5 border border-red-500/20 flex items-center gap-2">
                <svg class="w-3.5 h-3.5 text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span class="text-xs text-red-400">{{ $m }}</span>
            </div>
            @endforeach
        </div>
        @endif

        <div class="flex flex-wrap gap-2">
            @foreach($data['http_methods']['methods'] as $method)
            @php
                $methodColor = 'rs-tag';
                if ($method['allowed'] ?? false) {
                    $methodColor = ($method['berbahaya'] ?? false)
                        ? 'bg-red-500/10 text-red-400 border-red-500/30'
                        : 'bg-green-500/10 text-green-400 border-green-500/20';
                }
            @endphp
            <div class="px-3 py-2 rounded-lg border {{ $methodColor }} text-center">
                <p class="text-sm font-mono font-bold">{{ $method['method'] }}</p>
                <p class="text-[10px]">{{ ($method['allowed'] ?? false) ? ($method['berbahaya'] ?? false ? 'BERBAHAYA' : 'Allowed') : 'Blocked' }}</p>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Redirect Chain (Intens Only) --}}
    @if($isIntens && !empty($data['redirect_chain']['chain']) && count($data['redirect_chain']['chain']) > 1)
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg> Redirect Chain ({{ $data['redirect_chain']['total_redirects'] ?? 0 }} redirect)</h3>

        @if(!empty($data['redirect_chain']['masalah']))
        <div class="mb-3 space-y-1">
            @foreach($data['redirect_chain']['masalah'] as $m)
            <div class="px-3 py-1.5 rounded bg-red-500/5 border border-red-500/20 flex items-center gap-2">
                <svg class="w-3.5 h-3.5 text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span class="text-xs text-red-400">{{ $m }}</span>
            </div>
            @endforeach
        </div>
        @endif

        <div class="space-y-1">
            @foreach($data['redirect_chain']['chain'] as $i => $step)
            <div class="flex items-start sm:items-center gap-2 min-w-0">
                <span class="text-[10px] px-1.5 py-0.5 rounded shrink-0 {{ in_array($step['status'], [301, 302, 303, 307, 308]) ? 'bg-yellow-500/20 text-yellow-400' : ($step['status'] === 200 ? 'bg-green-500/20 text-green-400' : 'rs-tag') }}">{{ $step['status'] }}</span>
                <code class="text-xs break-all min-w-0 flex-1" style="color:var(--rs-text-2)">{{ $step['url'] }}</code>
            </div>
            @if(!$loop->last)
            <div class="flex items-center gap-2 pl-3">
                <svg class="w-3 h-3 " style="color:var(--rs-text-4)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
            </div>
            @endif
            @endforeach
        </div>

        <div class="flex flex-wrap gap-2 mt-3">
            @if($data['redirect_chain']['uses_http_upgrade'] ?? false)
            <span class="text-[10px] px-2 py-1 rounded bg-green-500/10 text-green-400 border border-green-500/20">✓ HTTP→HTTPS Upgrade</span>
            @endif
            @if($data['redirect_chain']['https_to_http'] ?? false)
            <span class="text-[10px] px-2 py-1 rounded bg-red-500/10 text-red-400 border border-red-500/20 inline-flex items-center gap-1">
                <svg class="w-3 h-3 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>HTTPS→HTTP Downgrade</span>
            </span>
            @endif
        </div>
    </div>
    @endif

    {{-- Tech Stack + Screenshot (Fase C.1 + C.2) --}}
    @php
        $techStackData = $scan->tech_stack;
        if (empty($techStackData) && !empty($data['tech_stack_structured'])) {
            $techStackData = $data['tech_stack_structured'];
        }
        $screenshotEvidence = $data['screenshot_url'] ?? ($scan->screenshot_path ?? null);
    @endphp
    @include('components.tech-stack-badges', [
        'techStack'  => $techStackData,
        'screenshot' => $screenshotEvidence,
    ])


    {{-- Server Info (Intens Only) --}}
    @if($isIntens && !empty($data['server_info']))
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg> Informasi Server</h3>
        <div class="grid md:grid-cols-2 gap-4">
            @foreach(['ip' => 'IP Address', 'asn' => 'ASN', 'asnname' => 'Nama ASN', 'country' => 'Negara', 'server' => 'Server Software'] as $key => $label)
            @if(!empty($data['server_info'][$key]))
            <div>
                <p class="text-xs " style="color:var(--rs-text-3)">{{ $label }}</p>
                <p class="text-sm font-medium">{{ $data['server_info'][$key] }}</p>
            </div>
            @endif
            @endforeach
        </div>
    </div>
    @endif

    {{-- Defacement & SEO-Spam Detection (Dettack Benchmark Enhancement) --}}
    @if(isset($data['defacement_data']))
    @include('components.defacement-alert', ['defacementData' => $data['defacement_data'], 'scan' => $scan])
    @endif

    {{-- Audit Portal Login & Admin Interfaces (Dettack Benchmark Enhancement) --}}
    @if($isIntens && !empty($data['login_audit']))
    @include('components.login-portal-audit', ['loginAudit' => $data['login_audit'], 'scan' => $scan])
    @endif

    {{-- Subdomain Discovery & Takeover (Fase B.1 & B.3) --}}
    @if($isIntens && !empty($data['subdomains']['subdomains']))
    @include('components.subdomain-discovery', ['subdomainData' => $data['subdomains'] ?? [], 'scan' => $scan])
    @endif

    {{-- Common Files (Intens Only) --}}
    @if($isIntens && !empty($data['common_files']))
    <div class="rs-panel p-6">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2" style="color:var(--rs-text)"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg> Pemeriksaan File & Path Sensitif ({{ count($data['common_files']) }})</h3>

        @php
            $exposed = array_filter($data['common_files'], fn($f) => $f['terekspos'] ?? false);
            $kategoris = [];
            foreach ($data['common_files'] as $f) {
                $kat = $f['kategori'] ?? 'lainnya';
                $kategoris[$kat][] = $f;
            }
            $kategoriLabels = [
                'source_control' => 'Source Control',
                'config_leak' => 'Config & Environment',
                'backup' => 'Backup & Database',
                'debug' => 'Debug & Info Disclosure',
                'admin_panel' => 'Admin Panels',
                'api_docs' => 'API Documentation',
                'web_standard' => 'Web Standard Files',
            ];
        @endphp

        @if(count($exposed) > 0)
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-500/10 border border-red-500/30 flex items-center gap-2">
            <svg class="w-4 h-4 text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <p class="text-sm text-red-400 font-semibold">{{ count($exposed) }} file/path sensitif terekspos!</p>
        </div>
        @else
        <div class="mb-4 px-4 py-3 rounded-lg bg-green-500/5 border border-green-500/20">
            <p class="text-sm text-green-400">✓ Tidak ada file sensitif yang terekspos</p>
        </div>
        @endif

        @foreach($kategoris as $kat => $files)
        <div class="mb-3">
            <h4 class="text-xs font-semibold mb-1.5" style="color:var(--rs-text-3)">{{ $kategoriLabels[$kat] ?? ucfirst($kat) }}</h4>
            <div class="space-y-1">
                @foreach($files as $file)
                <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 px-3 sm:px-4 py-2 rounded-lg {{ ($file['terekspos'] ?? false) ? 'bg-red-500/5 border border-red-500/20' : 'rs-panel' }}">
                    <div class="flex flex-wrap items-center gap-2 min-w-0 flex-1">
                        <code class="text-xs break-all {{ ($file['terekspos'] ?? false) ? 'text-red-400' : '' }}" @if(!($file['terekspos'] ?? false)) style="color:var(--rs-text-2)" @endif>{{ $file['path'] }}</code>
                        @if($file['terekspos'] ?? false)
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-{{ $file['risiko'] === 'kritis' ? 'red' : ($file['risiko'] === 'tinggi' ? 'orange' : 'yellow') }}-500/20 text-{{ $file['risiko'] === 'kritis' ? 'red' : ($file['risiko'] === 'tinggi' ? 'orange' : 'yellow') }}-400 uppercase font-semibold shrink-0">{{ $file['risiko'] }}</span>
                        @endif
                    </div>
                    <span class="text-xs shrink-0 sm:ml-2 {{ ($file['terekspos'] ?? false) ? 'text-red-400 font-semibold' : 'text-green-400' }} flex items-center gap-1">
                        @if($file['terekspos'] ?? false)
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg> TEREKSPOS
                        @else
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Aman
                        @endif
                    </span>
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
    @endif



    {{-- AI Analysis Button / Results --}}
    @if($isIntens || $scan->mode_scan === 'biasa')
    <div class="rs-panel p-4 sm:p-6 min-w-0">
        @if($hasAI)
            {{-- AI Results --}}
            <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
                <h3 class="text-sm font-semibold flex items-center gap-2" style="color:var(--rs-text)">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    Analisis AI
                </h3>
                <form method="POST" action="{{ route('analisis.url.ai-analisis', $scan->id) }}"
                      onsubmit="if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Analisis Ulang AI')) { event.preventDefault(); return false; }">
                    @csrf
                    <button type="submit" class="px-3 py-2 sm:py-1.5 min-h-[40px] sm:min-h-0 bg-[var(--rs-surface-2)] hover:bg-[var(--rs-surface-3)] text-xs font-medium rounded-lg border border-[var(--rs-border)] transition-colors flex items-center gap-1.5" style="color:var(--rs-text-2)">
                        <svg class="w-3.5 h-3.5 shrink-0" style="color:var(--rs-text-2)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Analisis Ulang AI
                    </button>
                </form>
            </div>
            @if($scan->ringkasan_eksekutif)
            <div class="mb-4 p-4 rs-panel min-w-0">
                <h4 class="text-xs font-semibold mb-2" style="color:var(--rs-text)">Ringkasan Eksekutif</h4>
                <p class="text-sm whitespace-pre-line break-words leading-relaxed" style="color:var(--rs-text-2);overflow-wrap:anywhere;">{{ $scan->ringkasan_eksekutif }}</p>
            </div>
            @endif
            @if($scan->ringkasan_teknis)
            <div class="p-4 rs-panel min-w-0">
                <h4 class="text-xs font-semibold mb-2" style="color:var(--rs-text)">Ringkasan Teknis</h4>
                <p class="text-sm whitespace-pre-line break-words leading-relaxed" style="color:var(--rs-text-2);overflow-wrap:anywhere;">{{ $scan->ringkasan_teknis }}</p>
            </div>
            @endif

            {{-- Temuan AI --}}
            @if($scan->temuan->count())
            @php
                $cvssSummary = \App\Services\CvssCalculatorService::summarizeForFindings($scan->temuan);
                $sortedTemuans = $scan->temuan->sortByDesc(function ($t) {
                    $cvssVal = (float) ($t->cvss_detail['score'] ?? 0);
                    $sevRank = ['kritis'=>5,'tinggi'=>4,'sedang'=>3,'rendah'=>2,'info'=>1][$t->tingkat_keparahan] ?? 0;
                    return ($cvssVal * 100) + $sevRank;
                });
            @endphp
            <div class="mt-4 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h4 class="text-sm font-semibold" style="color:var(--rs-text)">Temuan ({{ $scan->temuan->count() }})</h4>
                    <span class="text-xs" style="color:var(--rs-text-3)">Klik setiap temuan untuk melihat detail CVSS v3.1, vector string, dan penjelasannya</span>
                </div>

                {{-- Ringkasan Skor CVSS v3.1 Terpisah untuk Temuan URL --}}
                <div class="mb-3.5 p-3.5 sm:p-4 rounded-xl min-w-0" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 min-w-0">
                        <div class="flex flex-wrap items-center gap-4 sm:gap-6 min-w-0">
                            <div class="min-w-0">
                                <span class="block text-xs" style="color:var(--rs-text-3)">CVSS v3.1 Tertinggi</span>
                                <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                    <span class="text-xl font-bold rs-tabular" style="color:{{ $cvssSummary['max_tone']['color'] }}">{{ $cvssSummary['max_score'] }}</span>
                                    <span class="text-xs" style="color:var(--rs-text-3)">/ 10.0</span>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold"
                                          style="background:{{ $cvssSummary['max_tone']['bg'] }};color:{{ $cvssSummary['max_tone']['text'] }};border:1px solid {{ $cvssSummary['max_tone']['border'] }};">
                                        {!! \App\Support\RsUi::renderIcon($cvssSummary['max_tone']['icon'], 12) !!}
                                        <span>{{ $cvssSummary['max_tone']['label'] }}</span>
                                    </span>
                                </div>
                            </div>
                            <div class="min-w-0 pl-4 sm:pl-6" style="border-left:1px solid var(--rs-border-subtle);">
                                <span class="block text-xs" style="color:var(--rs-text-3)">Rata-rata CVSS</span>
                                <div class="flex items-baseline gap-1 mt-0.5">
                                    <span class="text-xl font-bold rs-tabular" style="color:var(--rs-text)">{{ $cvssSummary['avg_score'] }}</span>
                                    <span class="text-xs" style="color:var(--rs-text-3)">/ 10.0</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            @php
                                $distItems = [
                                    ['key' => 'critical', 'label' => 'Kritis', 'sev' => 'kritis'],
                                    ['key' => 'high',     'label' => 'Tinggi', 'sev' => 'tinggi'],
                                    ['key' => 'medium',   'label' => 'Sedang', 'sev' => 'sedang'],
                                    ['key' => 'low',      'label' => 'Rendah', 'sev' => 'rendah'],
                                    ['key' => 'none',     'label' => 'Info',   'sev' => 'info'],
                                ];
                            @endphp
                            @foreach($distItems as $di)
                                @php
                                    $cnt = $cvssSummary['counts'][$di['key']] ?? 0;
                                    $dTone = $cnt > 0
                                        ? \App\Support\RsUi::getSeverityTone($di['sev'])
                                        : ['bg' => 'var(--rs-surface-1)', 'text' => 'var(--rs-text-3)', 'border' => 'var(--rs-border-subtle)'];
                                @endphp
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs rs-tabular"
                                      style="background:{{ $dTone['bg'] }};color:{{ $dTone['text'] }};border:1px solid {{ $dTone['border'] }};font-weight:{{ $cnt > 0 ? '600' : '400' }};">
                                    <span>{{ $cnt }}</span>
                                    <span>{{ $di['label'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($sortedTemuans as $temuan)
                        <x-finding-card :temuan="$temuan" />
                    @endforeach
                </div>
            </div>
            @else
            <div class="mt-4 p-4 rounded-xl border border-dashed border-[var(--rs-border)] text-center">
                <p class="text-xs" style="color:var(--rs-text-3)">Belum ada daftar temuan kerentanan yang terdeteksi.</p>
            </div>
            @endif

            {{-- Simulasi Serangan (Red Team) --}}
            @if($scan->simulasiSerangan->count())
            <div class="mt-4 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h4 class="text-sm font-semibold">Simulasi Serangan (Red Team)</h4>
                    <a href="{{ route('simulasi.index', $scan->id) }}" class="px-3.5 py-2 sm:py-1.5 min-h-[40px] sm:min-h-0 text-xs font-medium rounded-lg transition-colors inline-flex items-center gap-1.5" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text);">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Jalankan Simulasi
                    </a>
                </div>
                @foreach($scan->simulasiSerangan as $sim)
                <div class="rs-panel p-4 mb-2 min-w-0">
                    <h5 class="font-semibold text-sm break-words" style="color:var(--rs-sev-high)">{{ $sim->nama_skenario }}</h5>
                    @if($sim->narasi_teknis)
                    <p class="text-xs mt-2 break-words leading-relaxed" style="color:var(--rs-text-2);overflow-wrap:anywhere;">{{ $sim->narasi_teknis }}</p>
                    @endif
                </div>
                @endforeach
            </div>
            @else
            <div class="mt-4 rs-panel p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <h4 class="text-sm font-semibold" style="color:var(--rs-text)">Simulasi Serangan (Red Team)</h4>
                    <p class="text-xs mt-0.5" style="color:var(--rs-text-3)">Jalankan simulasi skenario serangan berbasis temuan dan data target.</p>
                </div>
                <a href="{{ route('simulasi.index', $scan->id) }}" class="px-3.5 py-2 min-h-[44px] sm:min-h-0 text-xs font-medium rounded-lg transition-colors inline-flex items-center justify-center gap-1.5 shrink-0" style="background:var(--rs-surface-2);border:1px solid var(--rs-border);color:var(--rs-text);">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Buka Ruang Simulasi
                </a>
            </div>
            @endif
        @else
            {{-- Button to trigger AI --}}
            <div class="text-center">
                <h3 class="text-sm font-semibold mb-2 flex items-center justify-center gap-2"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg> Ingin Analisis Lebih Dalam?</h3>
                <p class="text-xs mb-4" style="color:var(--rs-text-3)">Gunakan AI + Knowledge Base keamanan untuk analisis mendalam.</p>
                
                @if(Auth::user()->aiConfig)
                <form method="POST" action="{{ route('analisis.url.ai-analisis', $scan->id) }}"
                      onsubmit="if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Analisis Ulang AI')) { event.preventDefault(); return false; }">
                    @csrf
                    <button type="submit" class="btn-primary flex items-center justify-center gap-2 mx-auto px-6 py-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg> Analisis dengan AI
                    </button>
                </form>
                @else
                <div class="inline-flex flex-col items-center p-4 rounded-xl border border-yellow-500/20 bg-yellow-500/5">
                    <p class="text-xs text-yellow-400 mb-3"><svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg> Anda perlu mengonfigurasi model AI terlebih dahulu untuk fitur ini.</p>
                    <a href="{{ route('profile.ai') }}" class="px-6 py-2 rounded-lg bg-white text-gray-900 font-semibold text-sm hover:bg-gray-100 transition-colors flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" viewBox="0 0 24 24"><path fill="currentColor" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="currentColor" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="currentColor" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="currentColor" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                        Hubungkan Google untuk AI
                    </a>
                </div>
                @endif
            </div>
        @endif
    </div>
    @endif

    {{-- RAG Source Info Box --}}
    <x-rag-source-info :scan="$scan" />

    {{-- Disclaimer --}}
    <div class="rounded-xl bg-yellow-500/5 border border-yellow-500/20 p-4 flex gap-2">
        <svg class="w-4 h-4 text-yellow-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        <p class="text-xs text-yellow-400/80">Data reputasi bersumber dari VirusTotal dan URLScan.io. @if($isIntens)Subdomain dari crt.sh Certificate Transparency. DNS reconnaissance menggunakan resolver lokal. Port scan hanya memeriksa port umum dengan timeout 2 detik. @endif @if($hasAI)Analisis AI berbasis knowledge base keamanan publik (NVD, MITRE ATT&CK, OWASP, CWE, CISA KEV). @endif Tidak menggantikan penetration testing profesional.</p>
    </div>

    {{-- Action Buttons (Responsif penuh untuk Mobile/Android hingga Desktop) --}}
    @php
        $topTemuan = $scan->temuan
            ->sortByDesc(fn($t) => ['kritis'=>4,'tinggi'=>3,'sedang'=>2,'rendah'=>1,'info'=>0][$t->tingkat_keparahan ?? 'info'] ?? 0)
            ->take(5)
            ->values();
        $ctxLines = [
            '=== RINGKASAN HASIL PEMINDAIAN REDSIM ===',
            'Target   : ' . $scan->target,
            'Mode     : ' . ucfirst($scan->mode_scan),
            'Tanggal  : ' . $scan->created_at->format('d M Y H:i'),
        ];
        if ($scan->skor_keamanan !== null) $ctxLines[] = 'Skor AI  : ' . $scan->skor_keamanan . '/100';
        if (!empty($data['skor_reputasi'])) $ctxLines[] = 'Skor Reputasi: ' . $data['skor_reputasi'] . '/100';
        if ($scan->verdict) $ctxLines[] = 'Verdict AI: ' . \Illuminate\Support\Str::limit($scan->verdict, 200);
        if ($topTemuan->isNotEmpty()) {
            $ctxLines[] = "\nTemuan Utama:";
            foreach ($topTemuan as $t) {
                $tCvss = $t->cvss_detail;
                $ctxLines[] = '- [' . strtoupper($t->tingkat_keparahan ?? '-') . ' | CVSS ' . $tCvss['score_formatted'] . ' | ' . $tCvss['vector_string'] . '] ' . \Illuminate\Support\Str::limit($t->judul ?? $t->title ?? '-', 120);
            }
        }
        $ctxLines[] = '=== AKHIR RINGKASAN ===';
        $scanCtx = implode("\n", $ctxLines);
        $preQ = 'Saya baru saja menyelesaikan pemindaian terhadap ' . $scan->target . '. Berdasarkan hasil tersebut, apa langkah mitigasi yang paling penting untuk dilakukan?';
    @endphp
    <div class="rs-report-actions mt-4 mb-4">
        <button type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-ai-chat', { detail: { source: 'scan', title: 'Pemindaian: {{ addslashes($scan->target) }}', content: {{ json_encode($scanCtx) }}, preQuestion: {{ json_encode($preQ) }} } }))"
                class="rs-report-action-btn rs-report-action-primary">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
            <span>Tanya AI</span>
        </button>

        <a href="{{ route('laporan.pdf', $scan) }}" class="rs-report-action-btn rs-report-action-secondary">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            <span>Unduh PDF</span>
        </a>

        <a href="{{ route('laporan.bandingkan', $scan) }}" class="rs-report-action-btn rs-report-action-secondary">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
            </svg>
            <span>Bandingkan</span>
        </a>
    </div>
</div>

<style>
.rs-report-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}
.rs-report-action-primary {
    grid-column: 1 / -1;
    background: var(--rs-red-500);
    color: var(--rs-on-red, #ffffff);
    border: 1px solid var(--rs-red-500);
}
.rs-report-action-primary:hover {
    background: var(--rs-red-600);
    border-color: var(--rs-red-600);
}
.rs-report-action-secondary {
    background: var(--rs-surface-2);
    color: var(--rs-text);
    border: 1px solid var(--rs-border);
}
.rs-report-action-secondary:hover {
    background: var(--rs-surface-3);
    border-color: var(--rs-border-strong);
}
.rs-report-action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 10px 16px;
    border-radius: var(--rs-r-sm, 8px);
    font-size: 13px;
    font-weight: 600;
    line-height: 1.2;
    text-decoration: none;
    cursor: pointer;
    min-width: 0;
    box-sizing: border-box;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.rs-report-action-btn:focus-visible {
    outline: 2px solid var(--rs-red-500);
    outline-offset: 2px;
}
@media (min-width: 640px) {
    .rs-report-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }
    .rs-report-action-primary {
        grid-column: auto;
    }
    .rs-report-action-btn {
        min-height: 40px;
        padding: 9px 18px;
    }
}
</style>
@endsection
