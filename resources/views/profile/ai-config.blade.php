@extends('layouts.app')
@section('title', 'Pengaturan Model AI — RedSim')
@section('page_feature', 'model-ai')

@section('content')
<style>
.ai-page { font-family: var(--rs-font-sans); }

/* PAGE HEADING */
.ai-heading { margin-bottom: 24px; display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.ai-heading h1 { font-weight: 600; color: var(--rs-text); font-size: clamp(22px, 1.3rem + 0.6vw, 28px); line-height: 1.3; margin: 0; }
.ai-heading .subtitle { color: var(--rs-text-2); font-size: 14px; line-height: 20px; margin-top: 4px; }
.ai-heading .breadcrumb { display: none; }

/* ACTIVE MODEL CARD */
.active-model-card {
  position: relative; width: 100%; margin-bottom: 20px;
  background-color: var(--rs-surface-1); border-radius: var(--rs-r-md);
  border: 1px solid var(--rs-border-subtle); box-shadow: var(--rs-shadow-panel);
  overflow: hidden; padding: clamp(16px, 2.2vw, 24px);
}
.active-model-card .card-accent {
  position: absolute; top: 20px; left: 0;
  width: 3px; height: 72px; background-color: var(--rs-border-strong); border-radius: 1px;
}
.active-model-card .model-label {
  font-family: var(--rs-font-sans); color: var(--rs-text-3); font-size: 12px;
  font-weight: 500; line-height: 16px; margin-bottom: 4px;
}
/* Status Terhubung = HIJAU (--rs-success), bukan merah! */
.active-model-card .connection-badge {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 4px 12px; background-color: var(--rs-success-bg);
  border: 1px solid var(--rs-success-border); border-radius: 999px;
  font-size: 12px; font-weight: 500; color: var(--rs-success);
}
.active-model-card .connection-dot {
  width: 6px; height: 6px; background-color: var(--rs-success); border-radius: 50%;
}
.active-model-card .model-top-row {
  display: flex; align-items: center; justify-content: space-between;
  gap: 12px; flex-wrap: wrap; margin-bottom: 16px;
}
.active-model-card .model-info-row {
  display: flex; align-items: center; gap: 16px 24px; flex-wrap: wrap; margin-bottom: 20px;
}
.active-model-card .gemini-icon {
  width: 44px; height: 44px; background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-md); border: 1px solid var(--rs-border);
  display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  color: var(--rs-text-2);
}
.active-model-card .model-name { font-weight: 600; color: var(--rs-text); font-size: 18px; line-height: 26px; }
.active-model-card .model-id { font-family: var(--rs-font-mono); color: var(--rs-text-2); font-size: 12px; line-height: 18px; }
.active-model-card .oauth-badge-sm {
  display: inline-block; padding: 3px 10px;
  background-color: var(--rs-surface-2); border: 1px solid var(--rs-border); border-radius: var(--rs-r-xs);
  font-size: 11px; font-weight: 500; color: var(--rs-text-2);
}
.active-model-card .usage-divider { width: 1px; height: 44px; background-color: var(--rs-border-subtle); }
.active-model-card .usage-stat .stat-num { font-weight: 600; color: var(--rs-text); font-size: 20px; line-height: 28px; font-variant-numeric: tabular-nums; }
.active-model-card .usage-stat .stat-label { color: var(--rs-text-3); font-size: 11px; line-height: 16px; }
.active-model-card .usage-time .time-val { font-weight: 500; color: var(--rs-text); font-size: 13px; line-height: 20px; }
.active-model-card .usage-time .time-label { color: var(--rs-text-3); font-size: 11px; line-height: 16px; }
.active-model-card .delete-btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 6px;
  padding: 0 14px; height: 36px; background-color: var(--rs-surface-2);
  border-radius: var(--rs-r-sm); border: 1px solid var(--rs-border); cursor: pointer;
  font-weight: 500; color: var(--rs-text-2); font-size: 13px; transition: background 0.15s, color 0.15s;
}
.active-model-card .delete-btn:hover { background-color: var(--rs-danger-bg); color: var(--rs-danger); border-color: var(--rs-danger-border); }
.active-model-card .model-divider { height: 1px; background-color: var(--rs-border-subtle); margin: 0 0 16px; }
.active-model-card .change-model-label { font-weight: 500; color: var(--rs-text-2); font-size: 12px; margin-bottom: 8px; }
.active-model-card .model-selector-row { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.active-model-card .model-select {
  flex: 1 1 200px; min-width: 0; width: 100%; height: 42px; background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm); border: 1px solid var(--rs-border);
  color: var(--rs-text); font-size: 14px; padding: 0 14px;
  font-family: var(--rs-font-sans); outline: none; cursor: pointer;
}
.active-model-card .model-select:focus { border-color: var(--rs-border-strong); box-shadow: 0 0 0 2px var(--rs-red-ring); }
.active-model-card .save-btn {
  display: inline-flex; align-items: center; justify-content: center;
  padding: 0 20px; height: 40px; background-color: var(--rs-red-500);
  border-radius: var(--rs-r-sm); border: none; cursor: pointer;
  font-weight: 500; color: var(--rs-on-red); font-size: 13px; transition: background 0.15s;
  flex-shrink: 0;
}
.active-model-card .save-btn:hover { background-color: var(--rs-red-600); }
.active-model-card .refresh-btn {
  display: inline-flex; align-items: center; justify-content: center;
  width: 40px; height: 40px; background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm); border: 1px solid var(--rs-border); cursor: pointer;
  color: var(--rs-text-2); transition: background 0.15s; flex-shrink: 0;
}
.active-model-card .refresh-btn:hover { background-color: var(--rs-surface-2); color: var(--rs-text); }
.active-model-card .test-row {
  display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-top: 16px;
}
.active-model-card .test-label { font-weight: 500; color: var(--rs-text); font-size: 13px; }
.active-model-card .test-desc { color: var(--rs-text-3); font-size: 12px; line-height: 16px; margin-top: 2px; }
.active-model-card .check-btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  padding: 0 16px; height: 36px; background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm); border: 1px solid var(--rs-border); cursor: pointer;
  font-weight: 500; color: var(--rs-text); font-size: 13px; flex-shrink: 0;
  transition: background 0.15s;
}
.active-model-card .check-btn:hover { background-color: var(--rs-surface-2); border-color: var(--rs-border-strong); }

/* TWO COLUMN ROW (Cair & Responsif, tanpa 808px kaku!) */
.two-col-row {
  display: grid;
  grid-template-columns: 1fr;
  gap: 20px;
  margin-bottom: 20px;
}
@media (min-width: 1024px) {
  .two-col-row {
    grid-template-columns: 7fr 5fr;
  }
}

/* API KEY CARD */
.api-key-card {
  position: relative; min-width: 0;
  background-color: var(--rs-surface-1); border-radius: var(--rs-r-md);
  border: 1px solid var(--rs-border-subtle); box-shadow: var(--rs-shadow-panel); padding: clamp(16px, 2.2vw, 24px);
}
.card-icon-box {
  width: 34px; height: 34px; background-color: var(--rs-surface-2);
  border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
  display: flex; align-items: center; justify-content: center; color: var(--rs-text-2); flex-shrink: 0;
}
.card-title-row { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
.card-title { font-weight: 600; color: var(--rs-text); font-size: 16px; line-height: 24px; }
.card-desc { color: var(--rs-text-2); font-size: 13px; line-height: 20px; margin-bottom: 18px; }
.field-label-sm { font-weight: 500; color: var(--rs-text-2); font-size: 12px; line-height: 18px; margin-bottom: 6px; }
.api-input-row { display: flex; gap: 10px; align-items: stretch; flex-wrap: wrap; margin-bottom: 16px; }
.api-key-input {
  flex: 1 1 200px; min-width: 0; width: 100%; height: 42px; background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm); border: 1px solid var(--rs-border);
  color: var(--rs-text); font-family: var(--rs-font-mono); font-size: 13px;
  padding: 0 12px; outline: none;
}
.api-key-input:focus { border-color: var(--rs-border-strong); box-shadow: 0 0 0 2px var(--rs-red-ring); }
.api-key-input::placeholder { color: var(--rs-text-disabled); }
.detect-btn {
  display: inline-flex; align-items: center; justify-content: center;
  padding: 0 18px; height: 40px; background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm); border: 1px solid var(--rs-border); cursor: pointer;
  font-weight: 500; color: var(--rs-text); font-size: 13px; flex-shrink: 0;
  transition: background 0.15s, border-color 0.15s;
}
.detect-btn:hover { background-color: var(--rs-surface-2); border-color: var(--rs-border-strong); }
.provider-label { font-family: var(--rs-font-sans); color: var(--rs-text-3); font-size: 11px; font-weight: 500; margin-bottom: 8px; }
.provider-badges { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
.provider-badge {
  display: inline-flex; align-items: center; padding: 3px 10px;
  background-color: var(--rs-surface-2); border-radius: var(--rs-r-xs); border: 1px solid var(--rs-border);
  font-weight: 500; color: var(--rs-text-2); font-size: 11px; line-height: 16px;
}
.security-warn { color: var(--rs-text-3); font-size: 11px; line-height: 16px; }

/* GOOGLE OAUTH CARD */
.oauth-card {
  position: relative; min-width: 0;
  background-color: var(--rs-surface-1); border-radius: var(--rs-r-md);
  border: 1px solid var(--rs-border-subtle); box-shadow: var(--rs-shadow-panel); padding: clamp(16px, 2.2vw, 24px);
  transition: border-color 0.25s ease, box-shadow 0.25s ease;
}
.oauth-card.is-highlighted {
  border: 1.5px solid var(--rs-success-border);
  box-shadow: 0 0 0 1px color-mix(in srgb, var(--rs-success) 25%, transparent), 0 12px 32px rgba(0, 0, 0, 0.22);
}
@media (max-width: 1023px) {
  .oauth-card.is-highlighted {
    order: -1;
  }
}
.oauth-rec-badge {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 4px 10px; border-radius: 999px;
  background: var(--rs-success-bg); border: 1px solid var(--rs-success-border);
  color: var(--rs-success); font-size: 11px; font-weight: 700;
  letter-spacing: 0.02em; margin-bottom: 12px;
}
.oauth-rec-dot {
  width: 7px; height: 7px; border-radius: 50%; background: var(--rs-success);
  animation: rsOauthDotPulse 1.6s ease-in-out infinite;
}
.oauth-rec-notice {
  display: flex; align-items: flex-start; gap: 8px;
  padding: 10px 12px; border-radius: var(--rs-r-sm);
  background: var(--rs-success-bg); border: 1px solid var(--rs-success-border);
  color: var(--rs-text); font-size: 12px; line-height: 1.5;
  margin-bottom: 14px;
}
.google-signin-btn {
  position: relative; overflow: hidden;
  display: flex; align-items: center; flex-wrap: wrap; gap: 8px 12px;
  width: 100%; min-height: 50px; background-color: var(--rs-surface-3);
  border-radius: var(--rs-r-sm); border: 1px solid var(--rs-border);
  cursor: pointer; text-decoration: none; margin-bottom: 16px;
  transition: border-color 0.2s, background 0.2s, transform 0.15s, box-shadow 0.2s;
  padding: 10px 14px;
  box-sizing: border-box;
}
.google-signin-btn:hover { border-color: var(--rs-border-strong); background-color: var(--rs-surface-2); }
.google-signin-btn.is-spotlight {
  background: linear-gradient(135deg, color-mix(in srgb, var(--rs-success) 16%, var(--rs-surface-2)), color-mix(in srgb, var(--rs-info) 12%, var(--rs-surface-2)));
  border: 1.5px solid var(--rs-success);
  box-shadow: 0 0 0 0 color-mix(in srgb, var(--rs-success) 55%, transparent);
  animation: rsOauthBtnPulse 2.1s ease-in-out infinite;
}
.google-signin-btn.is-spotlight::after {
  content: '';
  position: absolute;
  top: 0; left: -80%;
  width: 60%; height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.18), transparent);
  transform: skewX(-20deg);
  animation: rsOauthSheen 3.2s ease-in-out infinite;
  pointer-events: none;
}
.google-signin-btn.is-spotlight:hover {
  transform: translateY(-1px);
  box-shadow: 0 0 22px color-mix(in srgb, var(--rs-success) 40%, transparent);
}
.google-signin-pill {
  margin-left: auto;
  display: inline-flex; align-items: center; gap: 5px;
  padding: 3px 9px; border-radius: 999px;
  background: var(--rs-success); color: #052e16;
  font-size: 10.5px; font-weight: 700; white-space: nowrap; flex-shrink: 0;
}
@keyframes rsOauthBtnPulse {
  0%, 100% {
    box-shadow: 0 0 0 0 color-mix(in srgb, var(--rs-success) 50%, transparent), 0 0 14px color-mix(in srgb, var(--rs-success) 25%, transparent);
  }
  50% {
    box-shadow: 0 0 0 6px color-mix(in srgb, var(--rs-success) 0%, transparent), 0 0 24px color-mix(in srgb, var(--rs-success) 42%, transparent);
  }
}
@keyframes rsOauthDotPulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.45; transform: scale(1.3); }
}
@keyframes rsOauthSheen {
  0%, 55% { left: -80%; }
  100% { left: 140%; }
}
@media (prefers-reduced-motion: reduce) {
  .google-signin-btn.is-spotlight,
  .google-signin-btn.is-spotlight::after,
  .oauth-rec-dot {
    animation: none !important;
  }
}
.google-g { font-weight: 700; color: var(--rs-text); font-size: 18px; }
.google-signin-text { font-weight: 600; color: var(--rs-text); font-size: 14px; }
.oauth-models-text { color: var(--rs-text-2); font-size: 12px; line-height: 18px; margin-bottom: 2px; }
.oauth-divider { height: 1px; background-color: var(--rs-border-subtle); margin: 12px 0; }
.oauth-default-text { font-weight: 500; color: var(--rs-text-2); font-size: 12px; line-height: 18px; }
.oauth-default-subtext { color: var(--rs-text-3); font-size: 11px; line-height: 16px; }

/* INFO CARD */
.info-card {
  width: 100%; background-color: var(--rs-surface-1);
  border-radius: var(--rs-r-md); border: 1px solid var(--rs-border-subtle);
  box-shadow: var(--rs-shadow-panel); padding: clamp(16px, 2.2vw, 24px); margin-bottom: 20px;
}
@media (max-width: 560px) {
  .active-model-card .save-btn,
  .api-input-row .detect-btn,
  .active-model-card .check-btn {
    width: 100%;
    min-height: 44px;
  }
  .active-model-card .usage-divider {
    display: none;
  }
}
.info-card .info-header { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; }
.info-card .info-title { font-weight: 600; color: var(--rs-text); font-size: 15px; line-height: 22px; }
.info-grid { display: grid; grid-template-columns: 1fr; gap: 16px; }
@media (min-width: 768px) {
  .info-grid { grid-template-columns: 1fr 1px 1fr; gap: 0 28px; }
}
.info-col { display: flex; flex-direction: column; gap: 16px; }
.info-divider { background-color: var(--rs-border-subtle); height: 100%; width: 1px; display: none; }
@media (min-width: 768px) {
  .info-divider { display: block; }
}
.info-item .info-item-title { font-weight: 600; color: var(--rs-text); font-size: 13px; line-height: 18px; margin-bottom: 4px; }
.info-item .info-item-title.red { color: var(--rs-text); }
.info-item .info-item-desc { color: var(--rs-text-2); font-size: 12px; line-height: 18px; }

/* FOOTER */
.ai-footer { margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--rs-border-subtle); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
.ai-footer .footer-left { display: flex; align-items: center; gap: 8px; }
.ai-footer .footer-brand { font-weight: 600; color: var(--rs-text-2); font-size: 11px; }
.ai-footer .footer-desc { color: var(--rs-text-3); font-size: 11px; }
.ai-footer .footer-right { color: var(--rs-text-3); font-size: 11px; }

/* Detection result */
.detection-result { margin-top: 12px; }
.detection-loading { display: flex; align-items: center; gap: 10px; padding: 12px; }
.spinner { width: 16px; height: 16px; border: 2px solid var(--rs-info); border-top-color: transparent; border-radius: 50%; animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.detection-success-box { background: var(--rs-success-bg); border: 1px solid var(--rs-success-border); border-radius: 8px; padding: 12px; margin-bottom: 12px; }
.detection-error-box { background: var(--rs-danger-bg); border: 1px solid var(--rs-danger-border); border-radius: 8px; padding: 12px; }
</style>

<div class="ai-page">

{{-- PAGE HEADING --}}
<div class="ai-heading">
    <div>
        <h1>Pengaturan model AI</h1>
        <p class="subtitle">Hubungkan model AI Anda sendiri untuk analisis keamanan yang lebih sesuai.</p>
    </div>
    <span class="breadcrumb">SETTINGS / AI MODEL</span>
</div>

{{-- ACTIVE MODEL CARD --}}
<div class="active-model-card">
    <div class="card-accent"></div>

    @if($config)
    {{-- User has config --}}
    <div class="model-top-row">
        <div>
            <div class="model-label">MODEL AI SAAT INI</div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <div class="connection-badge">
                <div class="connection-dot"></div>
                Terhubung
            </div>
            <form method="POST" action="{{ route('profile.ai.destroy') }}"
                  data-confirm="Konfigurasi AI Anda akan dihapus. Anda perlu menghubungkan ulang untuk menggunakan fitur AI."
                  data-confirm-title="Hapus Konfigurasi AI"
                  data-confirm-text="Ya, hapus konfigurasi">
                @csrf @method('DELETE')
                <button type="submit" class="delete-btn">Hapus konfigurasi</button>
            </form>
        </div>
    </div>

    <div class="model-info-row">
        <div class="gemini-icon">
            <svg width="24" height="24" fill="none" stroke="var(--rs-red-500)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </div>
        <div>
            <div class="model-name">{{ $config->provider_label }}</div>
            <div class="model-id">{{ $config->selected_model }}</div>
        </div>
        <div class="oauth-badge-sm">{{ $config->method_label }}</div>
        <div class="usage-divider"></div>
        <div class="usage-stat">
            <div class="stat-num">{{ $config->total_requests }}</div>
            <div class="stat-label">request</div>
        </div>
        @if($config->last_used_at)
        <div class="usage-time">
            <div class="time-val">{{ $config->last_used_at->diffForHumans() }}</div>
            <div class="time-label">Terakhir digunakan</div>
        </div>
        @endif
    </div>

    <div class="model-divider"></div>
    <div class="change-model-label">Ganti model</div>

    @if(!empty($config->available_models) && count($config->available_models) > 1)
    <div class="model-selector-row">
        <select id="modelSelector" class="model-select">
            @foreach($config->available_models as $m)
            <option value="{{ $m['id'] }}" {{ $config->selected_model === $m['id'] ? 'selected' : '' }}>{{ $m['name'] ?? $m['id'] }}</option>
            @endforeach
        </select>
        <button onclick="updateModel()" class="save-btn">Simpan</button>
        <button onclick="refreshModelList()" id="btnRefreshModels" class="refresh-btn" title="Refresh daftar model">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        </button>
    </div>
    @endif

    @if(!empty($config->available_models) && count($config->available_models) > 0)
    <div class="test-row">
        <div>
            <div class="test-label">Cek model aktif</div>
            <div class="test-desc">Tes koneksi untuk mengetahui model yang dapat digunakan saat ini.</div>
        </div>
        <button onclick="testAllModels()" id="btnTestModels" class="check-btn">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Cek semua model
        </button>
    </div>

    <div id="testProgress" class="hidden" style="margin-top:12px;">
        <div class="detection-loading">
            <div class="spinner"></div>
            <span style="font-size:12px;color:var(--rs-text-2);" id="testProgressText">Menguji semua model...</span>
        </div>
    </div>
    <div id="testResults" class="hidden" style="margin-top:12px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
            <span style="font-size:12px;font-weight:600;color:var(--rs-text-2);" id="testSummary"></span>
            <button onclick="removeFailedModels()" id="btnRemoveFailed" class="hidden" style="padding:4px 10px;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);border-radius:6px;color:var(--rs-red-300);font-size:11px;cursor:pointer;">Hapus Model Error</button>
        </div>
        <div id="testResultsList" style="display:flex;flex-direction:column;gap:6px;max-height:200px;overflow-y:auto;"></div>
    </div>
    @endif

    @else
    {{-- Belum ada konfigurasi AI pribadi --}}
    <div class="model-top-row">
        <div class="model-label">MODEL AI SAAT INI</div>
        <div style="display:inline-flex;align-items:center;gap:6px;padding:4px 12px;background:var(--rs-warning-bg);border:1px solid var(--rs-warning-border);border-radius:999px;font-size:12px;font-weight:500;color:var(--rs-warning);">
            <span style="width:6px;height:6px;border-radius:50%;background:var(--rs-warning);"></span>
            Belum terhubung
        </div>
    </div>
    <div class="model-info-row">
        <div class="gemini-icon" style="background:var(--rs-warning-bg);border-color:var(--rs-warning-border);color:var(--rs-warning);">
            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        <div>
            <div class="model-name">Model AI belum diatur</div>
            <div class="model-id" style="font-family:var(--rs-font-sans);color:var(--rs-text-2);">Hubungkan API Key atau Google OAuth Anda di bawah sebelum menjalankan pemindaian berbasis AI.</div>
        </div>
    </div>
    @endif
</div>

{{-- TWO COLUMN: API KEY + GOOGLE OAUTH --}}
<div class="two-col-row">

    {{-- API KEY CARD --}}
    <div class="api-key-card">
        <div class="card-title-row">
            <div class="card-icon-box">
                <svg width="18" height="18" fill="none" stroke="var(--rs-red-500)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
            </div>
            <div class="card-title">Hubungkan via API Key</div>
        </div>
        <p class="card-desc">Masukkan API Key dari provider pilihan Anda. RedSim akan mendeteksi<br>provider dan menampilkan model yang tersedia secara otomatis.</p>

        <div class="field-label-sm">API Key</div>
        <div class="api-input-row">
            <input type="password" id="apiKeyInput" class="api-key-input" placeholder="sk-… / AIza… / gsk_… / nvapi-…">
            <button onclick="detectProvider()" id="btnDetect" class="detect-btn">Deteksi provider</button>
        </div>

        <div class="provider-label">PROVIDER YANG DIDUKUNG</div>
        <div class="provider-badges">
            <span class="provider-badge">Google AI Studio</span>
            <span class="provider-badge">OpenAI</span>
            <span class="provider-badge">Anthropic</span>
            <span class="provider-badge">NVIDIA NIM</span>
            <span class="provider-badge">Groq</span>
            <span class="provider-badge">OpenRouter</span>
        </div>
        {{-- Groq note — ditampilkan saat Groq terdeteksi via JS, hidden by default --}}
        <div id="groqOutputNote" style="display:none;margin-top:8px;display:flex;align-items:flex-start;gap:8px;padding:8px 10px;border-radius:var(--rs-r-sm);background:color-mix(in srgb,var(--rs-warning) 7%,transparent);border:1px solid color-mix(in srgb,var(--rs-warning) 25%,transparent);">
            <svg style="width:14px;height:14px;flex-shrink:0;margin-top:1px;color:var(--rs-warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <p style="font-size:11px;color:var(--rs-text-2);line-height:1.5;margin:0;">
                <strong style="color:var(--rs-warning);">Catatan Groq:</strong> Output AI dibatasi maksimal 8.000 token karena batasan context window Groq. Untuk analisis yang lebih panjang dan mendalam, disarankan menggunakan <strong>Google Gemini</strong> (OAuth Google) atau <strong>OpenAI</strong>.
            </p>
        </div>
        <p class="security-warn">Jangan bagikan API Key Anda kepada siapa pun.</p>

        {{-- Detection Result --}}
        <div id="detectionResult" class="detection-result hidden">
            <div id="detectionLoading" class="detection-loading hidden">
                <div class="spinner"></div>
                <span style="font-size:12px;color:var(--rs-text-2);">Mendeteksi provider...</span>
            </div>
            <div id="detectionSuccess" class="hidden">
                <div class="detection-success-box">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                        <svg width="16" height="16" fill="none" stroke="var(--rs-success)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span style="font-size:13px;font-weight:600;color:var(--rs-success);" id="detectedProviderLabel"></span>
                    </div>
                    <p style="font-size:11px;color:var(--rs-text-2);" id="detectedModelCount"></p>
                </div>
                <form method="POST" action="{{ route('profile.ai.store') }}">
                    @csrf
                    <input type="hidden" name="api_key" id="formApiKey">
                    <input type="hidden" name="provider" id="formProvider">
                    <input type="hidden" name="available_models" id="formAvailableModels">
                    <div style="margin-bottom:10px;">
                        <div class="field-label-sm">Pilih Model</div>
                        <select name="selected_model" id="modelSelect" class="model-select" style="width:100%;"></select>
                    </div>
                    <div style="margin-bottom:10px;">
                        <div class="field-label-sm">Label (opsional)</div>
                        <input type="text" name="label" placeholder="e.g. AI Pribadi" class="api-key-input" style="width:100%;font-family:'Inter',sans-serif;">
                    </div>
                    <button type="submit" class="detect-btn" style="width:100%;">Simpan Konfigurasi</button>
                </form>
            </div>
            <div id="detectionError" class="detection-error-box hidden">
                <div style="display:flex;align-items:center;gap:8px;">
                    <svg width="16" height="16" fill="none" stroke="var(--rs-red-300)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span style="font-size:13px;color:var(--rs-red-300);" id="detectionErrorMsg"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- GOOGLE OAUTH CARD (Direkomendasikan — paling mudah 1 klik) --}}
    @php
        $highlightOAuth = !$config || request()->query('rekomendasi') === 'oauth';
    @endphp
    <div id="google-oauth-card" class="oauth-card {{ $highlightOAuth ? 'is-highlighted' : '' }}">
        <div class="oauth-rec-badge">
            <span class="oauth-rec-dot" aria-hidden="true"></span>
            <span>REKOMENDASI · PALING MUDAH (1 KLIK)</span>
        </div>

        <div class="card-title-row">
            <div class="card-icon-box" style="{{ $highlightOAuth ? 'background:var(--rs-success-bg);border-color:var(--rs-success-border);color:var(--rs-success);' : '' }}">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
            </div>
            <div class="card-title">Hubungkan via Google OAuth</div>
        </div>
        <p class="card-desc">Akses model Gemini langsung dengan akun Google Anda.<br>Tersedia Free Tier tanpa biaya dan tanpa perlu menyalin API Key manual.</p>

        @if($highlightOAuth)
        <div class="oauth-rec-notice">
            <svg width="16" height="16" style="color:var(--rs-success);flex-shrink:0;margin-top:2px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
            <span><strong>Disarankan untuk kemudahan:</strong> Klik tombol di bawah ini untuk langsung mengaktifkan AI di seluruh fitur RedSim dalam hitungan detik.</span>
        </div>
        @endif

        <a href="{{ route('profile.ai.oauth.google') }}" class="google-signin-btn is-spotlight">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" style="flex-shrink:0;">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            <span class="google-signin-text">Login dengan Google</span>
            <span class="google-signin-pill">
                <span>Direkomendasikan</span>
                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
            </span>
        </a>

        <p class="oauth-models-text">Gemini 2.5 Flash · Gemini 3 Flash · Gemini 3.1 Flash Lite</p>
        <div class="oauth-divider"></div>
        <p class="oauth-default-text">Aktif instan — tanpa konfigurasi manual.</p>
        <p class="oauth-default-subtext">Anda dapat mengganti pilihan model kapan saja setelah terhubung.</p>
    </div>
</div>

{{-- INFO CARD --}}
<div class="info-card">
    <div class="info-header">
        <div class="card-icon-box">
            <svg width="18" height="18" fill="none" stroke="var(--rs-red-500)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="info-title">Informasi konfigurasi</div>
    </div>
    <div class="info-grid">
        <div class="info-col">
            <div class="info-item">
                <div class="info-item-title">Model AI pribadi (wajib)</div>
                <p class="info-item-desc">Setiap pengguna wajib menghubungkan API Key atau akun Google OAuth sendiri sebelum menjalankan pemindaian berbasis AI.</p>
            </div>
            <div class="info-item">
                <div class="info-item-title red">Satu konfigurasi aktif</div>
                <p class="info-item-desc">Konfigurasi baru akan menggantikan konfigurasi yang lama.</p>
            </div>
            <div class="info-item">
                <div class="info-item-title" style="color:var(--rs-success);">Rekomendasi untuk analisis terdalam</div>
                <p class="info-item-desc">Gunakan <strong style="color:var(--rs-text);">Google OAuth (Gemini)</strong> — tanpa biaya, mendukung output hingga 16.000 token, dan memberikan analisis paling detail. Untuk pengguna API Key, <strong style="color:var(--rs-text);">gemini-2.5-pro</strong> memberikan kualitas analisis terbaik.</p>
            </div>
        </div>
        <div class="info-divider"></div>
        <div class="info-col">
            <div class="info-item">
                <div class="info-item-title">Keamanan API Key</div>
                <p class="info-item-desc">API Key disimpan terenkripsi di database dan tidak ditampilkan kembali.</p>
            </div>
            <div class="info-item">
                <div class="info-item-title">Akses Google OAuth</div>
                <p class="info-item-desc">Pastikan akun Google memiliki akses ke Generative Language API.</p>
            </div>
            <div class="info-item">
                <div class="info-item-title" style="color:var(--rs-warning);">Groq — batas output</div>
                <p class="info-item-desc">Provider Groq dibatasi maksimal 8.000 token output. Laporan analisis mungkin lebih singkat dibanding Gemini atau OpenAI yang mendukung hingga 16.000 token.</p>
            </div>
        </div>
    </div>
</div>

{{-- FOOTER --}}
<div class="ai-footer">
    <div class="footer-left">
        <span class="footer-brand">REDSIM</span>
        <span class="footer-desc">Analisis keamanan. Simulasi serangan. Perbaikan.</span>
    </div>
    <span class="footer-right">Pengaturan model AI</span>
</div>

</div>
@endsection

@push('scripts')
<script>
function detectProvider() {
    const apiKey = document.getElementById('apiKeyInput').value.trim();
    if (!apiKey || apiKey.length < 10) { alert('Masukkan API key yang valid (minimal 10 karakter).'); return; }
    const resultDiv = document.getElementById('detectionResult');
    const loadingDiv = document.getElementById('detectionLoading');
    const successDiv = document.getElementById('detectionSuccess');
    const errorDiv = document.getElementById('detectionError');
    resultDiv.classList.remove('hidden');
    loadingDiv.classList.remove('hidden');
    successDiv.classList.add('hidden');
    errorDiv.classList.add('hidden');
    document.getElementById('btnDetect').disabled = true;
    fetch('{{ route("profile.ai.detect") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify({ api_key: apiKey })
    })
    .then(res => res.json())
    .then(data => {
        loadingDiv.classList.add('hidden');
        document.getElementById('btnDetect').disabled = false;
        if (data.detected) {
            successDiv.classList.remove('hidden');
            document.getElementById('detectedProviderLabel').textContent = 'Terdeteksi: ' + data.label;
            document.getElementById('detectedModelCount').textContent = data.models.length + ' model tersedia';
            document.getElementById('formApiKey').value = apiKey;
            document.getElementById('formProvider').value = data.provider;
            document.getElementById('formAvailableModels').value = JSON.stringify(data.models);
            const select = document.getElementById('modelSelect');
            select.innerHTML = '';
            data.models.forEach(m => {
                const opt = document.createElement('option');
                opt.value = m.id; opt.textContent = m.name || m.id;
                // Rekomendasikan model pro Gemini
                if (m.id && (m.id.includes('gemini-2.5-pro') || m.id.includes('gemini-2.0-pro'))) {
                    opt.textContent = (m.name || m.id) + ' ★ Rekomendasi';
                }
                select.appendChild(opt);
            });
            // Tampilkan peringatan khusus Groq (output terbatas 8k token)
            const groqNote = document.getElementById('groqOutputNote');
            if (groqNote) {
                groqNote.style.display = data.provider === 'groq' ? 'flex' : 'none';
            }
        } else {
            errorDiv.classList.remove('hidden');
            document.getElementById('detectionErrorMsg').textContent = data.error || 'API key tidak dapat dikenali.';
        }
    })
    .catch(err => {
        loadingDiv.classList.add('hidden');
        errorDiv.classList.remove('hidden');
        document.getElementById('detectionErrorMsg').textContent = 'Gagal menghubungi server: ' + err.message;
        document.getElementById('btnDetect').disabled = false;
    });
}

function updateModel() {
    const model = document.getElementById('modelSelector').value;
    fetch('{{ route("profile.ai.update-model") }}', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify({ selected_model: model })
    }).then(res => res.json()).then(data => {
        if (data.success) location.reload();
        else alert(data.error || 'Gagal memperbarui model.');
    });
}

function refreshModelList() {
    const btn = document.getElementById('btnRefreshModels');
    btn.disabled = true;
    btn.innerHTML = '<div class="spinner" style="border-color:var(--rs-red-300);border-top-color:transparent;"></div>';
    fetch('{{ route("profile.ai.refresh-models") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    }).then(res => res.json()).then(data => {
        if (data.success) { alert('Daftar model berhasil diperbarui! (' + data.count + ' model)'); location.reload(); }
        else { alert(data.error || 'Gagal refresh model.'); btn.disabled = false; btn.innerHTML = '<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>'; }
    }).catch(err => { alert('Gagal: ' + err.message); btn.disabled = false; });
}

let failedModelIds = [];
function testAllModels() {
    const btn = document.getElementById('btnTestModels');
    const progress = document.getElementById('testProgress');
    const results = document.getElementById('testResults');
    const resultsList = document.getElementById('testResultsList');
    const summary = document.getElementById('testSummary');
    const btnRemove = document.getElementById('btnRemoveFailed');
    btn.disabled = true; btn.textContent = 'Menguji...';
    btnRemove.classList.add('hidden');
    progress.classList.remove('hidden'); results.classList.add('hidden');
    resultsList.innerHTML = ''; failedModelIds = [];
    fetch('{{ route("profile.ai.test-models") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    }).then(res => res.json()).then(data => {
        progress.classList.add('hidden');
        btn.disabled = false; btn.textContent = 'Cek semua model';
        if (data.error) { summary.textContent = '❌ ' + data.error; results.classList.remove('hidden'); return; }
        summary.textContent = `✅ ${data.working}/${data.total} model aktif — ${data.provider}`;
        results.classList.remove('hidden');
        (data.results || []).sort((a,b) => a.status==='ok'?-1:1).forEach(r => {
            if (r.status !== 'ok') failedModelIds.push(r.id);
            const row = document.createElement('div');
            row.style.cssText = `display:flex;align-items:center;justify-content:space-between;padding:6px 10px;border-radius:6px;background:${r.status==='ok'?'rgba(74,222,128,0.05)':'rgba(239,68,68,0.05)'};border:1px solid ${r.status==='ok'?'rgba(74,222,128,0.15)':'rgba(239,68,68,0.15)'};`;
            row.innerHTML = `<div style="display:flex;align-items:center;gap:8px;min-width:0;"><span style="color:${r.status==='ok'?'var(--rs-success)':'var(--rs-red-300)'};font-size:13px;">${r.status==='ok'?'✓':'✗'}</span><span style="font-size:11px;color:var(--rs-text);font-family:'Roboto Mono',monospace;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${r.id}</span></div><span style="font-size:10px;color:${r.status==='ok'?'var(--rs-success)':'var(--rs-red-300)'};flex-shrink:0;margin-left:8px;">${r.message}</span>`;
            resultsList.appendChild(row);
        });
        if (failedModelIds.length > 0) btnRemove.classList.remove('hidden');
    }).catch(err => { progress.classList.add('hidden'); btn.disabled=false; btn.textContent='Cek semua model'; summary.textContent='❌ Gagal: '+err.message; results.classList.remove('hidden'); });
}

function removeFailedModels() {
    if (!failedModelIds.length) return;
    rsConfirm({
        title: 'Hapus Model Error',
        message: `Sebanyak ${failedModelIds.length} model yang gagal akan dihapus dari daftar Anda.`,
        type: 'warning',
        confirmText: 'Ya, hapus model error',
        onConfirm() {
            const btn = document.getElementById('btnRemoveFailed');
            btn.disabled = true; btn.textContent = 'Menghapus...';
            fetch('{{ route("profile.ai.remove-models") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: JSON.stringify({ model_ids: failedModelIds })
            }).then(res => res.json()).then(data => {
                if (data.success) { alert('Berhasil!'); location.reload(); }
                else { alert(data.error||'Gagal.'); btn.disabled=false; btn.textContent='Hapus Model Error'; }
            }).catch(err => { alert('Gagal: '+err.message); btn.disabled=false; btn.textContent='Hapus Model Error'; });
        }
    });
}
</script>
@endpush
