{{--
    rs-shell-styles — gaya bersama untuk halaman formulir & proses bergaya "Pemindai URL":
    bingkai halaman, kepala, kartu, grid dua kolom + rail ringkasan, bar aksi lengket, strip panduan.
    Semua warna lewat token CSS. Prefiks kelas: fs-
--}}
<style>
.fs-root {
  display: flex;
  flex-direction: column;
  gap: 20px;
  width: 100%;
  max-width: 1440px;
  margin-inline: auto;
  padding: clamp(16px, 2vw, 28px);
  background-color: var(--rs-surface-1);
  border: 1px solid var(--rs-border-subtle);
  border-radius: var(--rs-r-lg);
}

/* Kepala */
.fs-root .fs-head {
  display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between;
  gap: 16px; padding-bottom: 20px; border-bottom: 1px solid var(--rs-border-subtle);
}
.fs-root .fs-head-text { flex: 1 1 260px; min-width: 0; }
.fs-root .fs-title { margin: 0; font-weight: 700; color: var(--rs-text); font-size: clamp(22px, 1.2rem + 1vw, 28px); letter-spacing: -0.02em; line-height: 1.2; }
.fs-root .fs-subtitle { margin: 6px 0 0; color: var(--rs-text-3); font-size: 14px; line-height: 1.5; overflow-wrap: anywhere; }
.fs-root .fs-head-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.fs-root .fs-pill {
  display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px;
  border: 1px solid; border-radius: 999px; font-size: 12px; font-weight: 500; white-space: nowrap;
}
.fs-root .fs-pill.is-neutral { color: var(--rs-text-2); background: var(--rs-surface-2); border-color: var(--rs-border); }
.fs-root .fs-pill.is-success { color: var(--rs-success); background: var(--rs-success-bg); border-color: var(--rs-success-border); }
.fs-root .fs-pill.is-danger  { color: var(--rs-danger);  background: var(--rs-danger-bg);  border-color: var(--rs-danger-border); }
.fs-root .fs-pill.is-info    { color: var(--rs-info);    background: var(--rs-info-bg);    border-color: var(--rs-info-border); }
.fs-root .fs-pill.is-warning { color: var(--rs-warning); background: var(--rs-warning-bg); border-color: var(--rs-warning-border); }

/* Banner */
.fs-root .fs-alert {
  display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px;
  border: 1px solid var(--rs-border); border-radius: var(--rs-r-md); background: var(--rs-surface-2);
  color: var(--rs-text-2); font-size: 13px; line-height: 1.5;
}
.fs-root .fs-alert.is-danger  { background: var(--rs-danger-bg);  border-color: var(--rs-danger-border); }
.fs-root .fs-alert.is-success { background: var(--rs-success-bg); border-color: var(--rs-success-border); }
.fs-root .fs-alert.is-warning { background: var(--rs-warning-bg); border-color: var(--rs-warning-border); }
.fs-root .fs-alert.is-info    { background: var(--rs-info-bg);    border-color: var(--rs-info-border); }
.fs-root .fs-alert-title { margin: 0 0 2px; font-weight: 600; color: var(--rs-text); }
.fs-root .fs-alert p { margin: 0; }
.fs-root .fs-alert-list { margin: 4px 0 0; padding-left: 16px; list-style: disc; font-size: 12px; }

/* Grid */
.fs-root .fs-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start; }
.fs-root .fs-main { display: flex; flex-direction: column; gap: 20px; min-width: 0; order: 1; }
.fs-root .fs-rail { display: contents; }
.fs-root .fs-summary { order: 2; }
.fs-root .fs-consent { order: 3; }
.fs-root .fs-guide   { order: 4; }
.fs-root .fs-action  { order: 5; }
@media (min-width: 1024px) {
  .fs-root .fs-grid { grid-template-columns: minmax(0, 1fr) clamp(300px, 32%, 380px); }
  .fs-root .fs-rail { display: flex; flex-direction: column; gap: 16px; position: sticky; top: 76px; order: 2; min-width: 0; }
  .fs-root .fs-summary, .fs-root .fs-consent, .fs-root .fs-action { order: 0; }
  .fs-root .fs-guide { order: 3; grid-column: 1 / -1; }
}

/* Kartu */
.fs-root .fs-card {
  container-type: inline-size;
  display: flex; flex-direction: column; gap: 16px; min-width: 0;
  padding: clamp(16px, 2vw, 22px);
  background: var(--rs-surface-2); border: 1px solid var(--rs-border); border-radius: var(--rs-r-md);
}
.fs-root .fs-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.fs-root .fs-card-title { margin: 0; font-size: 15px; font-weight: 600; color: var(--rs-text); line-height: 1.3; }
.fs-root .fs-card-hint { margin: 3px 0 0; font-size: 12px; color: var(--rs-text-3); line-height: 1.5; }
.fs-root .fs-badge {
  display: inline-flex; align-items: center; padding: 3px 10px; flex-shrink: 0;
  font-family: var(--rs-font-mono); font-size: 12px; color: var(--rs-text-2);
  background: var(--rs-surface-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-xs);
}
.fs-root .fs-field { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
.fs-root .fs-label { font-size: 12px; font-weight: 500; color: var(--rs-text-2); }
.fs-root .fs-label small { font-weight: 400; color: var(--rs-text-4); }
.fs-root .fs-req { color: var(--rs-text-3); }
.fs-root .fs-hint { margin: 0; font-size: 11px; line-height: 1.5; color: var(--rs-text-4); }
.fs-root .fs-error { margin: 0; font-size: 12px; line-height: 1.5; color: var(--rs-danger); }
.fs-root .fs-warn { margin: 0; font-size: 12px; line-height: 1.5; color: var(--rs-warning); }
.fs-root .fs-row-inline { display: flex; flex-direction: column; gap: 8px; }
@media (min-width: 560px) { .fs-root .fs-row-inline { flex-direction: row; } .fs-root .fs-row-inline > .rs-input { flex: 1 1 auto; min-width: 0; } }

/* Tombol sekunder & ikon */
.fs-root .fs-btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 6px; flex-shrink: 0;
  min-height: 40px; padding: 0 14px; font-size: 13px; font-weight: 500; color: var(--rs-text);
  background: var(--rs-surface-3); border: 1px solid var(--rs-border-strong); border-radius: var(--rs-r-sm);
  cursor: pointer; text-decoration: none; transition: border-color .15s, background .15s;
}
.fs-root .fs-btn:hover { border-color: var(--rs-text-3); }
.fs-root .fs-btn:disabled { opacity: .55; cursor: not-allowed; }

/* Chip pilihan (radio) */
.fs-root .fs-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.fs-root .fs-chip { cursor: pointer; }
.fs-root .fs-chip span {
  display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 0 14px;
  font-size: 13px; font-weight: 500; color: var(--rs-text-2);
  background: var(--rs-surface-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
  transition: border-color .15s, color .15s;
}
.fs-root .fs-chip:hover span { border-color: var(--rs-border-strong); color: var(--rs-text); }
.fs-root .fs-chip input:checked + span { color: var(--rs-text); border-color: var(--rs-text); box-shadow: 0 0 0 1px var(--rs-text); font-weight: 600; }
.fs-root .fs-chip input:focus-visible + span { outline: 2px solid var(--rs-red-400); outline-offset: 2px; }

/* Kartu pilihan */
.fs-root .fs-choices { display: grid; grid-template-columns: minmax(0, 1fr); gap: 10px; }
@container (min-width: 460px) { .fs-root .fs-choices { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.fs-root .fs-choice { position: relative; display: block; cursor: pointer; min-width: 0; }
.fs-root .fs-choice .rs-choice-card { padding: 12px 14px; background: var(--rs-surface-3); height: 100%; }
.fs-root .fs-choice h3 { margin: 0 0 2px; padding-right: 26px; font-size: 13px; font-weight: 600; color: var(--rs-text); }
.fs-root .fs-choice p { margin: 0; font-size: 12px; line-height: 1.5; color: var(--rs-text-3); }

/* Toggle / switch */
.fs-root .fs-toggle {
  display: flex; align-items: center; justify-content: space-between; gap: 16px; cursor: pointer;
  padding: 12px 14px; background: var(--rs-surface-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
}
.fs-root .fs-toggle-text { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.fs-root .fs-toggle-text strong { font-size: 13px; font-weight: 600; color: var(--rs-text); }
.fs-root .fs-toggle-text small { font-size: 12px; line-height: 1.5; color: var(--rs-text-3); }
.fs-root .fs-switch { position: relative; flex-shrink: 0; width: 44px; height: 24px; border-radius: 999px; background: var(--rs-border-strong); transition: background .15s; }
.fs-root .fs-switch::after {
  content: ''; position: absolute; top: 2px; left: 2px; width: 20px; height: 20px; border-radius: 50%;
  background: var(--rs-surface-1); border: 1px solid var(--rs-border); transition: transform .15s;
}
.fs-root .fs-toggle input:checked ~ .fs-switch { background: var(--rs-success); }
.fs-root .fs-toggle input:checked ~ .fs-switch::after { transform: translateX(20px); }
.fs-root .fs-toggle input:focus-visible ~ .fs-switch { outline: 2px solid var(--rs-red-400); outline-offset: 2px; }
.fs-root .fs-toggle-state { flex-shrink: 0; font-size: 11px; font-weight: 600; color: var(--rs-text-3); min-width: 44px; text-align: right; }

/* Ringkasan */
.fs-root .fs-rows { display: flex; flex-direction: column; margin: 0; }
.fs-root .fs-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--rs-border-subtle); }
.fs-root .fs-row:first-child { padding-top: 0; }
.fs-root .fs-row dt { font-size: 12px; color: var(--rs-text-3); flex-shrink: 0; }
.fs-root .fs-row dd { margin: 0; min-width: 0; font-size: 13px; font-weight: 500; color: var(--rs-text); text-align: right; overflow-wrap: anywhere; }
.fs-root .fs-row dd.is-mono { font-family: var(--rs-font-mono); font-size: 12px; }
.fs-root .fs-ready {
  display: flex; align-items: flex-start; gap: 8px; padding: 10px 12px; color: var(--rs-text-3);
  background: var(--rs-surface-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
}
.fs-root .fs-ready p { margin: 0; flex: 1; font-size: 12px; line-height: 1.5; }
.fs-root .fs-ready.is-ready { color: var(--rs-success); background: var(--rs-success-bg); border-color: var(--rs-success-border); }
.fs-root .fs-ready.is-warning { color: var(--rs-warning); background: var(--rs-warning-bg); border-color: var(--rs-warning-border); }

/* Persetujuan */
.fs-root .fs-consent-box { display: flex; align-items: flex-start; gap: 12px; cursor: pointer; }
.fs-root .fs-consent-box input { width: 18px; height: 18px; margin-top: 1px; flex-shrink: 0; accent-color: var(--rs-text); cursor: pointer; }
.fs-root .fs-consent-box span { font-size: 12px; line-height: 1.6; color: var(--rs-text-3); }
.fs-root .fs-consent-box strong { color: var(--rs-text); font-weight: 600; }

/* Aksi */
.fs-root .fs-action { display: flex; flex-direction: column; gap: 8px; }
.fs-root .fs-submit { width: 100%; height: 48px; justify-content: center; font-size: 14px; font-weight: 600; }
.fs-root .fs-secondary { width: 100%; }
.fs-root .fs-note { margin: 0; text-align: center; font-size: 11px; line-height: 1.5; color: var(--rs-text-4); }
@media (max-width: 1023.98px) {
  .fs-root .fs-action {
    position: sticky;
    bottom: 0;
    z-index: 20;
    margin-inline: calc(-1 * clamp(14px, 2vw, 28px));
    padding: 12px clamp(14px, 2vw, 28px) calc(12px + env(safe-area-inset-bottom));
    background: var(--rs-surface-1);
    border-top: 1px solid var(--rs-border);
  }
}
@media (max-width: 767.98px) {
  .fs-root {
    padding: 14px;
    border-radius: var(--rs-r-md);
  }
  .fs-root .fs-action {
    bottom: calc(56px + env(safe-area-inset-bottom, 0px));
    margin-inline: -14px;
    padding: 10px 14px;
  }
}
@media (max-height: 500px) and (max-width: 1279px) {
  .fs-root .fs-action {
    bottom: 0;
  }
}

/* Panduan */
.fs-root .fs-guide-list { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px 24px; margin: 0; padding: 0; list-style: none; }
@container (min-width: 640px) { .fs-root .fs-guide-list { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.fs-root .fs-guide-list li { display: flex; align-items: flex-start; gap: 12px; }
.fs-root .fs-guide-icon {
  display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; width: 30px; height: 30px;
  color: var(--rs-text-2); background: var(--rs-surface-3); border: 1px solid var(--rs-border); border-radius: var(--rs-r-sm);
}
.fs-root .fs-guide-list h3 { margin: 0 0 2px; font-size: 13px; font-weight: 600; color: var(--rs-text); }
.fs-root .fs-guide-list p { margin: 0; font-size: 12px; line-height: 1.5; color: var(--rs-text-3); }

@media (pointer: coarse) {
  .fs-root .fs-chip span, .fs-root .fs-btn { min-height: 44px; }
}
@media (max-width: 767.98px) {
  .fs-root .rs-input { font-size: 16px; }
}
</style>
