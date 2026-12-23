{{-- ═══════════════════════════════════════════════════
     RESIZABLE CHAT AI SIDEBAR — RIGHT PANEL
     Isolated from #sidebar (left nav), Theme-aware (--rs-* tokens),
     Full GFM Markdown (Tables, Bold, Italic, Lists, Code Blocks)
════════════════════════════════════════════════════ --}}

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/marked/9.1.6/marked.min.js"></script>
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.0.6/purify.min.js"></script>

<style>
/* ── Shared Markdown Content Styling (Scoped to .rs-md-content, Dark & Light Mode Ready) ── */
.rs-md-content {
    color: var(--rs-text);
    font-size: 13px;
    line-height: 1.65;
    word-wrap: break-word;
    overflow-wrap: anywhere;
    min-width: 0;
    max-width: 100%;
}
.rs-md-content > *:first-child { margin-top: 0 !important; }
.rs-md-content > *:last-child { margin-bottom: 0 !important; }
.rs-md-content p {
    margin: 0 0 0.65rem;
    line-height: 1.65;
    color: var(--rs-text);
}
.rs-md-content strong,
.rs-md-content b {
    font-weight: 700 !important;
    color: var(--rs-text) !important;
}
.rs-md-content em,
.rs-md-content i {
    font-style: italic !important;
    color: var(--rs-text-2) !important;
}
.rs-md-content del,
.rs-md-content s {
    text-decoration: line-through !important;
    color: var(--rs-text-3) !important;
}
.rs-md-content h1,
.rs-md-content h2,
.rs-md-content h3,
.rs-md-content h4 {
    color: var(--rs-text);
    font-weight: 700;
    line-height: 1.35;
    margin: 0.9rem 0 0.45rem;
}
.rs-md-content h1 { font-size: 1.12rem; padding-bottom: 0.3rem; border-bottom: 1px solid var(--rs-border-subtle); }
.rs-md-content h2 { font-size: 1.04rem; padding-bottom: 0.25rem; border-bottom: 1px solid var(--rs-border-subtle); }
.rs-md-content h3 { font-size: 0.96rem; }
.rs-md-content h4 { font-size: 0.9rem; font-weight: 600; }

.rs-md-content ul {
    list-style-type: disc !important;
    padding-left: 1.35rem !important;
    margin: 0.5rem 0 0.75rem !important;
}
.rs-md-content ol {
    list-style-type: decimal !important;
    padding-left: 1.35rem !important;
    margin: 0.5rem 0 0.75rem !important;
}
.rs-md-content li {
    display: list-item !important;
    margin-bottom: 0.3rem !important;
    line-height: 1.6 !important;
    color: var(--rs-text);
}
.rs-md-content li > ul { list-style-type: circle !important; margin: 0.25rem 0 !important; }
.rs-md-content li > ol { list-style-type: lower-alpha !important; margin: 0.25rem 0 !important; }
.rs-md-content li > p { margin-bottom: 0.25rem !important; }

.rs-md-content a {
    color: var(--rs-info);
    text-decoration: underline;
    text-underline-offset: 2px;
}
.rs-md-content hr {
    border: none;
    border-top: 1px solid var(--rs-border);
    margin: 0.9rem 0;
}
.rs-md-content blockquote {
    margin: 0.7rem 0;
    padding: 0.55rem 0.85rem;
    border-left: 3px solid var(--rs-info);
    background: var(--rs-info-bg);
    border-radius: 0 8px 8px 0;
    color: var(--rs-text-2);
}
.rs-md-content blockquote p { margin-bottom: 0.2rem; color: var(--rs-text-2); }
.rs-md-content blockquote p:last-child { margin-bottom: 0; }

/* Inline Code */
.rs-md-content code:not(pre code) {
    background: var(--rs-surface-3);
    color: var(--rs-text);
    border: 1px solid var(--rs-border);
    padding: 0.12em 0.4em;
    border-radius: 5px;
    font-family: var(--rs-font-mono, ui-monospace, monospace);
    font-size: 0.86em;
    word-break: break-word;
}

/* Fenced Code Blocks */
.rs-md-code-block {
    margin: 0.75rem 0;
    border-radius: 9px;
    overflow: hidden;
    border: 1px solid var(--rs-border-strong);
    background: #0d1117;
    max-width: 100%;
}
.rs-md-code-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 10px;
    background: #161b22;
    border-bottom: 1px solid #30363d;
}
.rs-md-code-lang {
    font-size: 10.5px;
    font-weight: 600;
    color: #8b949e;
    font-family: var(--rs-font-mono, monospace);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.rs-md-copy-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    font-weight: 500;
    color: #c9d1d9;
    background: #21262d;
    border: 1px solid #30363d;
    border-radius: 5px;
    padding: 2px 8px;
    cursor: pointer;
}
.rs-md-copy-btn:hover {
    background: #30363d;
    color: #ffffff;
}
.rs-md-content pre {
    background: #0d1117 !important;
    margin: 0 !important;
    padding: 10px 12px !important;
    overflow-x: auto !important;
    max-width: 100%;
}
.rs-md-content pre code {
    background: transparent !important;
    border: none !important;
    padding: 0 !important;
    color: #e6edf3 !important;
    font-size: 12px !important;
    line-height: 1.6 !important;
    font-family: var(--rs-font-mono, ui-monospace, monospace) !important;
    white-space: pre !important;
    word-break: normal !important;
}

/* Tables — Crisp Borders, Contained Scroll, Never Breaks Sidebar Width */
.rs-md-table-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin: 0.75rem 0;
    border-radius: 8px;
    border: 1px solid var(--rs-border-strong);
    background: var(--rs-surface-1);
}
.rs-md-content table {
    width: 100%;
    border-collapse: collapse;
    border-spacing: 0;
    font-size: 12px;
    text-align: left;
}
.rs-md-content thead {
    background: var(--rs-surface-3);
}
.rs-md-content th {
    padding: 7px 10px;
    font-weight: 600;
    color: var(--rs-text);
    font-size: 11.5px;
    border-bottom: 1px solid var(--rs-border-strong);
    border-right: 1px solid var(--rs-border-subtle);
    white-space: nowrap;
}
.rs-md-content th:last-child { border-right: none; }
.rs-md-content td {
    padding: 7px 10px;
    color: var(--rs-text-2);
    border-bottom: 1px solid var(--rs-border-subtle);
    border-right: 1px solid var(--rs-border-subtle);
    line-height: 1.5;
    vertical-align: top;
}
.rs-md-content td:last-child { border-right: none; }
.rs-md-content tbody tr:last-child td { border-bottom: none; }
.rs-md-content tbody tr:nth-child(even) {
    background: color-mix(in srgb, var(--rs-surface-2) 55%, transparent);
}

/* Reasoning <think> block */
.rs-md-think {
    margin-bottom: 0.75rem;
    border: 1px solid var(--rs-border);
    border-radius: 8px;
    overflow: hidden;
    background: var(--rs-surface-1);
}
.rs-md-think summary {
    padding: 6px 10px;
    background: var(--rs-surface-3);
    cursor: pointer;
    font-size: 11.5px;
    font-weight: 500;
    color: var(--rs-text-2);
    display: flex;
    align-items: center;
    gap: 6px;
}
.rs-md-think-body {
    padding: 8px 10px;
    font-size: 12px;
    color: var(--rs-text-3);
    border-top: 1px solid var(--rs-border-subtle);
}

/* ── Chat Sidebar Container (Strictly Isolated from Left #sidebar) ── */
#ai-sidebar {
    position: fixed;
    top: 0;
    right: 0;
    height: 100dvh;
    width: 390px;
    min-width: 300px;
    max-width: min(720px, 100vw);
    box-sizing: border-box;
    background: var(--rs-surface-1);
    color: var(--rs-text);
    border-left: 1px solid var(--rs-border);
    display: flex;
    flex-direction: column;
    overflow-x: hidden;
    z-index: 60;
    transform: translateX(100%);
    visibility: hidden;
    pointer-events: none;
    transition: transform 0.24s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.24s ease, visibility 0s linear 0.24s;
    box-shadow: none;
}
#ai-sidebar.is-open {
    transform: translateX(0);
    visibility: visible;
    pointer-events: auto;
    box-shadow: -8px 0 32px rgba(0, 0, 0, 0.28);
    transition: transform 0.24s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.24s ease, visibility 0s linear 0s;
}

/* ── Resize Handle (Only interactive when #ai-sidebar.is-open) ── */
#ai-resize-handle {
    position: absolute;
    left: 0;
    top: 0;
    width: 7px;
    height: 100%;
    cursor: ew-resize;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.2s;
}
#ai-sidebar.is-open:hover #ai-resize-handle,
#ai-resize-handle.dragging {
    opacity: 1;
}
#ai-resize-handle::after {
    content: '';
    display: block;
    width: 3px;
    height: 48px;
    border-radius: 99px;
    background: var(--rs-border-strong);
    transition: height 0.15s ease, background 0.15s ease;
}
#ai-resize-handle:hover::after,
#ai-resize-handle.dragging::after {
    height: 64px;
    background: var(--rs-text-3);
}

/* ── Sidebar Header ── */
#ai-sidebar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 0 14px;
    height: 52px;
    border-bottom: 1px solid var(--rs-border-subtle);
    background: var(--rs-surface-2);
    flex-shrink: 0;
    min-width: 0;
}
.ai-header-btn {
    background: transparent;
    border: 1px solid transparent;
    cursor: pointer;
    color: var(--rs-text-3);
    width: 32px;
    height: 32px;
    border-radius: var(--rs-r-sm, 6px);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}
.ai-header-btn:hover {
    background: var(--rs-surface-3);
    color: var(--rs-text);
    border-color: var(--rs-border);
}
.ai-header-btn.ai-close-btn:hover {
    color: var(--rs-danger);
}

/* ── Chat Body ── */
#ai-chat-body {
    flex: 1;
    min-height: 0;
    min-width: 0;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    scroll-behavior: smooth;
    background: var(--rs-surface-1);
}
#ai-chat-body::-webkit-scrollbar { width: 5px; }
#ai-chat-body::-webkit-scrollbar-track { background: transparent; }
#ai-chat-body::-webkit-scrollbar-thumb { background: var(--rs-border); border-radius: 99px; }
#ai-chat-body::-webkit-scrollbar-thumb:hover { background: var(--rs-border-strong); }

#ai-messages-container {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
}

/* ── Chat Input Footer ── */
#ai-chat-footer {
    flex-shrink: 0;
    min-width: 0;
    padding: 10px 14px calc(12px + env(safe-area-inset-bottom, 0px));
    border-top: 1px solid var(--rs-border-subtle);
    background: var(--rs-surface-2);
}

/* ── Floating Trigger Button (Isolated variable --rs-ai-chat-w) ── */
#ai-trigger-btn {
    --rs-ai-chat-w: 390px;
    position: fixed;
    bottom: calc(20px + env(safe-area-inset-bottom, 0px));
    right: max(20px, env(safe-area-inset-right, 0px));
    z-index: 45;
    height: 46px;
    padding: 0 16px;
    border-radius: 999px;
    background: var(--rs-surface-2);
    color: var(--rs-text);
    border: 1px solid var(--rs-border-strong);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.24);
    transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease, right 0.24s cubic-bezier(0.4, 0, 0.2, 1);
    outline: none;
}
#ai-trigger-btn:hover {
    background: var(--rs-surface-3);
    border-color: var(--rs-text-3);
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.32);
}
#ai-trigger-btn:focus-visible {
    outline: 2px solid var(--rs-red-500);
    outline-offset: 2px;
}
#ai-trigger-btn.is-ai-chat-open {
    right: calc(var(--rs-ai-chat-w, 390px) + 16px);
}
.ai-trigger-status {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--rs-success);
    flex-shrink: 0;
}

/* ── Message Bubbles ── */
.ai-msg-row {
    display: flex;
    gap: 8px;
    align-items: flex-start;
    min-width: 0;
    max-width: 100%;
}
.ai-msg-row.user {
    flex-direction: row-reverse;
}
.ai-avatar {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 11px;
    font-weight: 700;
}
.ai-avatar.from-ai {
    background: var(--rs-surface-3);
    border: 1px solid var(--rs-border-strong);
    color: var(--rs-text);
}
.ai-avatar.from-user {
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border);
    color: var(--rs-text-2);
}
.ai-bubble {
    max-width: calc(100% - 36px);
    min-width: 0;
    box-sizing: border-box;
    padding: 10px 12px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.55;
    word-break: break-word;
    overflow-wrap: anywhere;
    overflow-x: hidden;
}
.ai-bubble.from-ai {
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border-subtle);
    border-top-left-radius: 4px;
    color: var(--rs-text);
    flex: 1 1 auto;
}
.ai-bubble.from-user {
    background: var(--rs-surface-3);
    border: 1px solid var(--rs-border-strong);
    border-top-right-radius: 4px;
    color: var(--rs-text);
}

/* ── Quick Ask Chips ── */
.ai-quick-btn {
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border);
    color: var(--rs-text-2);
    font-size: 11px;
    padding: 5px 9px;
    border-radius: 8px;
    cursor: pointer;
    text-align: left;
    transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}
.ai-quick-btn:hover {
    background: var(--rs-surface-3);
    color: var(--rs-text);
    border-color: var(--rs-border-strong);
}

/* ── Typing Indicator ── */
.typing-dots {
    display: flex;
    gap: 4px;
    align-items: center;
}
.typing-dots span {
    display: inline-block;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--rs-text-3);
    animation: typing-bounce 1.2s ease-in-out infinite;
}
.typing-dots span:nth-child(2) { animation-delay: 0.2s; }
.typing-dots span:nth-child(3) { animation-delay: 0.4s; }
@keyframes typing-bounce {
    0%, 80%, 100% { transform: translateY(0); opacity: 0.4; }
    40% { transform: translateY(-4px); opacity: 1; }
}

/* ── RAG / Source Badge ── */
.rag-badge {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 5px;
    font-size: 10.5px;
    font-weight: 500;
    color: var(--rs-success);
    margin-top: 8px;
    padding-top: 6px;
    border-top: 1px solid var(--rs-border-subtle);
    width: 100%;
}

/* ── Inputs & Select ── */
#ai-chat-input {
    width: 100%;
    box-sizing: border-box;
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border);
    border-radius: 10px;
    padding: 9px 44px 9px 12px;
    font-size: 13px;
    color: var(--rs-text);
    resize: none;
    outline: none;
    line-height: 1.5;
    font-family: inherit;
    max-height: 120px;
    overflow-y: auto;
    transition: border-color 0.15s ease;
}
#ai-chat-input::placeholder { color: var(--rs-text-3); }
#ai-chat-input:focus { border-color: var(--rs-border-strong); }

#ai-model-select {
    width: 100%;
    padding: 6px 10px;
    border-radius: 8px;
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border);
    font-size: 11px;
    color: var(--rs-text-2);
    cursor: pointer;
    outline: none;
    transition: border-color 0.15s ease;
}
#ai-model-select:focus { border-color: var(--rs-border-strong); }

#ai-upload-img-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    border-radius: 8px;
    background: var(--rs-surface-1);
    border: 1px solid var(--rs-border);
    color: var(--rs-text-2);
    font-size: 11px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}
#ai-upload-img-btn:hover {
    background: var(--rs-surface-3);
    color: var(--rs-text);
    border-color: var(--rs-border-strong);
}

/* ── Mobile Overlay ── */
#ai-mobile-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 58;
}
#ai-mobile-overlay.visible {
    display: block;
}

@media (max-width: 767px) {
    #ai-sidebar {
        width: 100vw !important;
        min-width: 0;
        max-width: 100vw;
    }
    #ai-resize-handle {
        display: none;
    }
    #ai-trigger-btn {
        bottom: calc(66px + env(safe-area-inset-bottom, 0px));
        right: 12px;
        height: 44px;
        padding: 0 12px;
    }
    #ai-trigger-btn.is-ai-chat-open {
        display: none;
    }
    #ai-chat-input {
        font-size: 16px;
    }
    #ai-model-select {
        font-size: 16px;
        min-height: 40px;
    }
}
@media (max-width: 420px) {
    #ai-trigger-btn {
        width: 44px;
        padding: 0;
        justify-content: center;
    }
    #ai-trigger-btn #ai-trigger-label,
    #ai-trigger-btn .ai-trigger-status {
        display: none;
    }
}
@media (max-height: 500px) and (max-width: 1279px) {
    #ai-trigger-btn {
        bottom: calc(14px + env(safe-area-inset-bottom, 0px));
        height: 42px;
    }
}
@media (prefers-reduced-motion: reduce) {
    #ai-sidebar, #ai-trigger-btn, .typing-dots span {
        transition: none !important;
        animation: none !important;
    }
}
</style>

{{-- Mobile Overlay --}}
<div id="ai-mobile-overlay" onclick="aiSidebar.close()" aria-hidden="true"></div>

{{-- ═══ SIDEBAR PANEL ═══ --}}
<aside id="ai-sidebar" role="complementary" aria-label="AI Assistant RedSim">

    {{-- Resize Handle (drag from left edge) --}}
    <div id="ai-resize-handle" aria-hidden="true"></div>

    {{-- Header --}}
    <div id="ai-sidebar-header">
        <div style="display:flex;align-items:center;gap:8px;min-width:0;">
            <span class="ai-trigger-status" aria-hidden="true"></span>
            <span style="font-size:13px;font-weight:600;color:var(--rs-text);white-space:nowrap;">AI Assistant</span>
            <span style="font-size:10px;color:var(--rs-text-3);font-family:var(--rs-font-mono,monospace);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" id="ai-model-badge">—</span>
        </div>
        <div style="display:flex;align-items:center;gap:4px;flex-shrink:0;">
            {{-- Clear chat --}}
            <button type="button" onclick="aiSidebar.clearChat()"
                    class="ai-header-btn"
                    title="Bersihkan percakapan"
                    aria-label="Bersihkan percakapan">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
            {{-- Close --}}
            <button type="button" onclick="aiSidebar.close()"
                    class="ai-header-btn ai-close-btn"
                    title="Tutup panel AI"
                    aria-label="Tutup panel AI">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Chat Messages --}}
    <div id="ai-chat-body">
        {{-- Welcome message --}}
        <div class="ai-msg-row">
            <div class="ai-avatar from-ai" aria-hidden="true">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div class="ai-bubble from-ai">
                <div style="color:var(--rs-text);">
                    Halo! Saya <strong>RedSim AI Assistant</strong>. Tanyakan tentang analisis keamanan, CVE/CWE, atau panduan fitur RedSim. Anda juga dapat melampirkan <strong>gambar</strong> atau <strong>dokumen PDF</strong>.
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;padding-top:8px;border-top:1px solid var(--rs-border-subtle);">
                    <button type="button" class="ai-quick-btn" onclick="aiSidebar.quickAsk('Bagaimana cara memantau 5 halaman sekaligus di Monitor Aktif RedSim?')">
                        Cara pantau 5 halaman?
                    </button>
                    <button type="button" class="ai-quick-btn" onclick="aiSidebar.quickAsk('Mengapa Skor Keamanan AI berbeda dengan Skor Reputasi VirusTotal?')">
                        Beda Skor AI vs Reputasi?
                    </button>
                    <button type="button" class="ai-quick-btn" onclick="aiSidebar.quickAsk('Apa perbedaan mode Scan Biasa vs Scan Intens di RedSim?')">
                        Scan Biasa vs Intens?
                    </button>
                </div>
            </div>
        </div>

        {{-- Dynamic messages rendered by JS --}}
        <div id="ai-messages-container"></div>

        {{-- Typing Indicator --}}
        <div id="ai-typing-indicator" style="display:none;" class="ai-msg-row">
            <div class="ai-avatar from-ai" aria-hidden="true">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div class="ai-bubble from-ai" style="padding:10px 14px;flex:0 0 auto;">
                <div class="typing-dots">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Footer: Multi-Attachment Preview (maks 3) + Toolbar + Input + Model Selector --}}
    <div id="ai-chat-footer">
        <div id="ai-image-preview-bar" style="display:none;margin-bottom:8px;padding:7px 9px;border-radius:9px;background:var(--rs-surface-1);border:1px solid var(--rs-border);flex-direction:column;gap:6px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <span id="ai-attachment-counter" style="font-size:11px;font-weight:600;color:var(--rs-text-2);">Lampiran (0/3)</span>
                <button type="button" onclick="aiSidebar.clearAttachment()"
                        style="background:transparent;border:none;color:var(--rs-danger);font-size:11px;font-weight:600;padding:2px 4px;cursor:pointer;">
                    Hapus semua
                </button>
            </div>
            <div id="ai-attachment-list" style="display:flex;flex-direction:column;gap:5px;"></div>
        </div>

        <div id="ai-image-error" style="display:none;margin-bottom:8px;padding:6px 9px;border-radius:7px;font-size:11px;background:var(--rs-danger-bg);border:1px solid var(--rs-danger-border);color:var(--rs-danger);"></div>

        <div style="display:flex;align-items:center;gap:6px;margin-bottom:8px;">
            <input type="file" id="ai-image-file-input" multiple accept="image/png,image/jpeg,image/webp,image/gif,application/pdf" style="display:none;" onchange="aiSidebar.handleFileSelect(event)">
            <button type="button" id="ai-upload-img-btn" onclick="document.getElementById('ai-image-file-input').click()"
                    title="Unggah hingga 3 Gambar atau Dokumen PDF (atau tekan Ctrl+V untuk tempel gambar)">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                </svg>
                <span id="ai-upload-btn-label">Gambar / PDF (maks 3)</span>
            </button>
            <span style="margin-left:auto;font-size:10px;color:var(--rs-text-3);">Tempel: Ctrl+V</span>
        </div>

        <form id="ai-chat-form" onsubmit="aiSidebar.sendMessage(event)" style="position:relative;margin-bottom:8px;">
            <textarea id="ai-chat-input"
                      placeholder="Tanyakan sesuatu, paste screenshot, atau unggah gambar/PDF..."
                      rows="1"
                      onkeydown="aiSidebar.handleKeydown(event)"
                      oninput="aiSidebar.autoResize(this)"></textarea>
            <button type="submit" id="ai-send-btn"
                    style="position:absolute;right:6px;bottom:6px;width:30px;height:30px;border-radius:8px;background:var(--rs-red-500);color:#fff;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:opacity 0.15s;"
                    title="Kirim pesan"
                    aria-label="Kirim pesan">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
            </button>
        </form>

        <select id="ai-model-select"
                onchange="aiSidebar.changeModel(this.value)"
                aria-label="Pilih model AI">
            <option value="">{{ $defaultModelName ?? 'Model AI Pribadi' }}</option>
            @if(isset($availableModels))
                @foreach($availableModels as $m)
                    <option value="{{ $m['id'] }}">{{ $m['name'] }} ({{ $m['provider'] }})</option>
                @endforeach
            @endif
        </select>
    </div>
</aside>

{{-- ═══ FLOATING TRIGGER BUTTON (SIBLING OUTSIDE #ai-sidebar) ═══ --}}
<button type="button" id="ai-trigger-btn" onclick="aiSidebar.toggle()" title="Buka AI Assistant" aria-label="Buka AI Assistant" aria-expanded="false" aria-controls="ai-sidebar">
    <span class="ai-trigger-status" id="ai-notif-dot" aria-hidden="true"></span>
    <svg id="ai-trigger-icon-open" width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
    </svg>
    <svg id="ai-trigger-icon-close" width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display:none;" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
    </svg>
    <span id="ai-trigger-label">Tanya AI</span>
</button>

<script>
/* ═══════════════════════════════════════════════════════════════════════════
   SHARED DETERMINISTIC MARKDOWN RENDERER (window.MarkdownRenderer)
   - Works synchronously at 0ms via built-in GFM parser (Tables, Bold, Italic,
     Code Blocks, Lists, Headings, Blockquotes) even before CDN scripts load!
   - Automatically upgrades to marked + DOMPurify + highlight.js once ready,
     and re-hydrates any rendered chat bubbles without losing state!
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
    'use strict';

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function buildCodeBlock(code, lang) {
        var label = (lang || 'code').trim() || 'code';
        var highlighted = escapeHtml(code);
        if (typeof hljs !== 'undefined') {
            try {
                if (label !== 'code' && hljs.getLanguage(label)) {
                    highlighted = hljs.highlight(code, { language: label }).value;
                } else {
                    highlighted = hljs.highlightAuto(code).value;
                }
            } catch (e) {
                highlighted = escapeHtml(code);
            }
        }
        return '<div class="rs-md-code-block"><div class="rs-md-code-header"><span class="rs-md-code-lang">' +
            escapeHtml(label) +
            '</span><button type="button" class="rs-md-copy-btn" data-code="' +
            encodeURIComponent(code) +
            '"><span>Salin</span></button></div><pre><code class="hljs">' +
            highlighted +
            '</code></pre></div>';
    }

    function parseInlineFallback(raw) {
        var codeSlots = [];
        var s = escapeHtml(raw);
        s = s.replace(/`([^`\n]+)`/g, function (_, c) {
            var idx = codeSlots.length;
            codeSlots.push('<code>' + c + '</code>');
            return '\x00CODE' + idx + '\x00';
        });
        s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        s = s.replace(/__([^_]+)__/g, '<strong>$1</strong>');
        s = s.replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>');
        s = s.replace(/~~([^~]+)~~/g, '<del>$1</del>');
        s = s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
        s = s.replace(/\x00CODE(\d+)\x00/g, function (_, idx) {
            return codeSlots[Number(idx)] || '';
        });
        return s;
    }

    /* Built-in synchronous GFM fallback (supports Tables, Code blocks, Lists, Bold/Italic, Headings) */
    function fallbackParseMarkdown(md) {
        if (!md) return '';
        var codeBlocks = [];
        var text = String(md).replace(/\r\n/g, '\n');

        text = text.replace(/```([a-zA-Z0-9_+-]*)\n([\s\S]*?)```/g, function (_, lang, code) {
            var idx = codeBlocks.length;
            codeBlocks.push(buildCodeBlock(code.replace(/\n$/, ''), lang));
            return '\n\x00BLOCK' + idx + '\x00\n';
        });

        var lines = text.split('\n');
        var out = [];
        var i = 0;

        while (i < lines.length) {
            var line = lines[i];
            var trimmed = line.trim();

            if (!trimmed) { i++; continue; }

            var blockMatch = trimmed.match(/^\x00BLOCK(\d+)\x00$/);
            if (blockMatch) {
                out.push(codeBlocks[Number(blockMatch[1])] || '');
                i++;
                continue;
            }

            // GFM Table detection
            if (trimmed.indexOf('|') !== -1 && i + 1 < lines.length && /^\s*\|?(\s*:?-{3,}:?\s*\|)+\s*:?-{3,}:?\s*\|?\s*$/.test(lines[i + 1])) {
                var splitCells = function (rowStr) {
                    var clean = rowStr.trim().replace(/^\|/, '').replace(/\|$/, '');
                    return clean.split('|').map(function (c) { return c.trim(); });
                };
                var headers = splitCells(lines[i]);
                i += 2; // skip header + separator
                var thead = '<tr>' + headers.map(function (h) { return '<th>' + parseInlineFallback(h) + '</th>'; }).join('') + '</tr>';
                var rowsHtml = [];
                while (i < lines.length && lines[i].trim().indexOf('|') !== -1 && lines[i].trim() !== '') {
                    var cells = splitCells(lines[i]);
                    rowsHtml.push('<tr>' + headers.map(function (_, idx) {
                        return '<td>' + parseInlineFallback(cells[idx] || '') + '</td>';
                    }).join('') + '</tr>');
                    i++;
                }
                out.push('<div class="rs-md-table-wrap"><table><thead>' + thead + '</thead><tbody>' + rowsHtml.join('') + '</tbody></table></div>');
                continue;
            }

            // Headings
            var hMatch = trimmed.match(/^(#{1,4})\s+(.+)$/);
            if (hMatch) {
                var lvl = hMatch[1].length;
                out.push('<h' + lvl + '>' + parseInlineFallback(hMatch[2]) + '</h' + lvl + '>');
                i++;
                continue;
            }

            // Horizontal rule
            if (/^(-{3,}|\*{3,}|_{3,})$/.test(trimmed)) {
                out.push('<hr>');
                i++;
                continue;
            }

            // Blockquote
            if (/^>\s?/.test(trimmed)) {
                var qLines = [];
                while (i < lines.length && /^>\s?/.test(lines[i].trim())) {
                    qLines.push(parseInlineFallback(lines[i].trim().replace(/^>\s?/, '')));
                    i++;
                }
                out.push('<blockquote><p>' + qLines.join('<br>') + '</p></blockquote>');
                continue;
            }

            // Unordered list
            if (/^[-*+]\s+/.test(trimmed)) {
                var ulItems = [];
                while (i < lines.length && /^[-*+]\s+/.test(lines[i].trim())) {
                    ulItems.push('<li>' + parseInlineFallback(lines[i].trim().replace(/^[-*+]\s+/, '')) + '</li>');
                    i++;
                }
                out.push('<ul>' + ulItems.join('') + '</ul>');
                continue;
            }

            // Ordered list
            if (/^\d+\.\s+/.test(trimmed)) {
                var olItems = [];
                while (i < lines.length && /^\d+\.\s+/.test(lines[i].trim())) {
                    olItems.push('<li>' + parseInlineFallback(lines[i].trim().replace(/^\d+\.\s+/, '')) + '</li>');
                    i++;
                }
                out.push('<ol>' + olItems.join('') + '</ol>');
                continue;
            }

            // Paragraph
            var pLines = [];
            while (
                i < lines.length &&
                lines[i].trim() !== '' &&
                !/^\x00BLOCK\d+\x00$/.test(lines[i].trim()) &&
                !/^(#{1,4}\s+|[-*+]\s+|\d+\.\s+|>\s?|(-{3,}|\*{3,}))/.test(lines[i].trim()) &&
                !(lines[i].indexOf('|') !== -1 && i + 1 < lines.length && /^\s*\|?(\s*:?-{3,}:?\s*\|)+/.test(lines[i + 1]))
            ) {
                pLines.push(parseInlineFallback(lines[i].trim()));
                i++;
            }
            if (pLines.length) {
                out.push('<p>' + pLines.join('<br>') + '</p>');
            } else {
                i++;
            }
        }

        return out.join('');
    }

    var markedConfigured = false;
    var purifyConfig = {
        ADD_TAGS: ['svg', 'path', 'rect', 'circle', 'details', 'summary', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'u', 'ins', 's', 'del', 'mark'],
        ADD_ATTR: ['viewBox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'd', 'cx', 'cy', 'r', 'x', 'y', 'width', 'height', 'rx', 'ry', 'data-code', 'class', 'type', 'checked', 'disabled', 'style', 'target', 'rel'],
        FORBID_ATTR: ['onerror', 'onload', 'onclick', 'onmouseover'],
        ALLOW_DATA_ATTR: true
    };

    function ensureMarkedConfigured() {
        if (markedConfigured || typeof marked === 'undefined') return false;
        markedConfigured = true;

        marked.use({
            gfm: true,
            breaks: true,
            renderer: {
                code: function (tokenOrCode, langOrUndefined) {
                    var code = (tokenOrCode && typeof tokenOrCode === 'object') ? (tokenOrCode.text || '') : (tokenOrCode || '');
                    var lang = (tokenOrCode && typeof tokenOrCode === 'object') ? (tokenOrCode.lang || '') : (langOrUndefined || '');
                    return buildCodeBlock(code, lang);
                },
                table: function (tokenOrHeader, bodyOrUndefined) {
                    if (tokenOrHeader && typeof tokenOrHeader === 'object' && tokenOrHeader.header) {
                        var token = tokenOrHeader;
                        var parseCell = (this && this.parser && typeof this.parser.parseInline === 'function')
                            ? function (tokens) { return this.parser.parseInline(tokens); }.bind(this)
                            : function (_, rawTxt) { return parseInlineFallback(rawTxt || ''); };
                        var theadCells = token.header.map(function (cell) {
                            var align = cell.align ? ' style="text-align:' + cell.align + '"' : '';
                            var inner = cell.tokens ? parseCell(cell.tokens, cell.text) : parseInlineFallback(cell.text || '');
                            return '<th' + align + '>' + inner + '</th>';
                        }).join('');
                        var tbody = token.rows.map(function (row) {
                            var cells = row.map(function (cell, idx) {
                                var align = (token.header[idx] && token.header[idx].align) ? ' style="text-align:' + token.header[idx].align + '"' : '';
                                var inner = cell.tokens ? parseCell(cell.tokens, cell.text) : parseInlineFallback(cell.text || '');
                                return '<td' + align + '>' + inner + '</td>';
                            }).join('');
                            return '<tr>' + cells + '</tr>';
                        }).join('');
                        return '<div class="rs-md-table-wrap"><table><thead><tr>' + theadCells + '</tr></thead><tbody>' + tbody + '</tbody></table></div>';
                    }
                    return '<div class="rs-md-table-wrap"><table><thead>' + (tokenOrHeader || '') + '</thead><tbody>' + (bodyOrUndefined || '') + '</tbody></table></div>';
                }
            }
        });
        return true;
    }

    function parseMarkdown(rawText) {
        if (!rawText) return '';
        var result = '';
        var text = String(rawText);

        text = text.replace(/<think>([\s\S]*?)<\/think>/g, function (_, thought) {
            var inner = ensureMarkedConfigured() && typeof DOMPurify !== 'undefined'
                ? DOMPurify.sanitize(marked.parse(thought.trim()), purifyConfig)
                : fallbackParseMarkdown(thought.trim());
            result += '<details class="rs-md-think"><summary>Alur Berpikir AI</summary><div class="rs-md-think-body rs-md-content">' + inner + '</div></details>';
            return '';
        });

        if (ensureMarkedConfigured()) {
            try {
                var html = marked.parse(text);
                if (typeof DOMPurify !== 'undefined') {
                    html = DOMPurify.sanitize(html, purifyConfig);
                }
                return result + html;
            } catch (e) {
                return result + fallbackParseMarkdown(text);
            }
        }

        return result + fallbackParseMarkdown(text);
    }

    window.MarkdownRenderer = {
        parse: parseMarkdown,
        rehydrateAll: function () {
            document.querySelectorAll('.rs-md-content[data-raw-md]').forEach(function (el) {
                var raw = el.getAttribute('data-raw-md') || '';
                if (raw) el.innerHTML = parseMarkdown(raw);
            });
        }
    };

    // Re-hydrate once deferred CDN scripts (marked / DOMPurify / hljs) finish loading
    window.addEventListener('load', function () {
        if (ensureMarkedConfigured()) {
            window.MarkdownRenderer.rehydrateAll();
        }
    });

    // Global copy handler for code blocks (bound once)
    if (!window.__rsMdCopyBound) {
        window.__rsMdCopyBound = true;
        document.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('.rs-md-copy-btn') : null;
            if (!btn) return;
            var encoded = btn.getAttribute('data-code');
            if (!encoded) return;
            navigator.clipboard.writeText(decodeURIComponent(encoded)).then(function () {
                var spanEl = btn.querySelector('span');
                if (spanEl) {
                    spanEl.textContent = 'Tersalin!';
                    setTimeout(function () { spanEl.textContent = 'Salin'; }, 1800);
                }
            }).catch(function () {});
        });
    }
})();

const aiSidebar = (function() {
    const sidebar = document.getElementById('ai-sidebar');
    const triggerBtn = document.getElementById('ai-trigger-btn');
    const triggerLabel = document.getElementById('ai-trigger-label');
    const iconOpen = document.getElementById('ai-trigger-icon-open');
    const iconClose = document.getElementById('ai-trigger-icon-close');
    const messagesContainer = document.getElementById('ai-messages-container');
    const chatBody = document.getElementById('ai-chat-body');
    const input = document.getElementById('ai-chat-input');
    const typingIndicator = document.getElementById('ai-typing-indicator');
    const modelSelect = document.getElementById('ai-model-select');
    const modelBadge = document.getElementById('ai-model-badge');
    const mobileOverlay = document.getElementById('ai-mobile-overlay');

    const MAX_ATTACHMENTS = 3;
    let isOpen = false;
    let isLoading = false;
    let messages = [];
    let selectedModel = '';
    let attachments = [];
    let activePageContext = null;
    let sidebarWidth = parseInt(localStorage.getItem('aiSidebarWidth') || '390', 10);
    if (isNaN(sidebarWidth) || sidebarWidth < 300 || sidebarWidth > 720) sidebarWidth = 390;

    const previewBar = document.getElementById('ai-image-preview-bar');
    const attachmentCounter = document.getElementById('ai-attachment-counter');
    const attachmentList = document.getElementById('ai-attachment-list');
    const imageErrorEl = document.getElementById('ai-image-error');
    const uploadImgBtn = document.getElementById('ai-upload-img-btn');
    const uploadBtnLabel = document.getElementById('ai-upload-btn-label');

    function applyPanelWidth(w) {
        sidebar.style.width = w + 'px';
        triggerBtn.style.setProperty('--rs-ai-chat-w', w + 'px');
    }
    applyPanelWidth(sidebarWidth);

    // ── Open / Close (Isolated: never mutates DOM bubbles or left #sidebar) ──
    function open() {
        if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Tanya AI / Chat AI')) {
            return;
        }
        isOpen = true;
        sidebar.classList.add('is-open');
        triggerBtn.classList.add('is-ai-chat-open');
        triggerBtn.setAttribute('aria-expanded', 'true');
        if (window.innerWidth > 767) {
            triggerBtn.style.right = (sidebarWidth + 16) + 'px';
        }
        iconOpen.style.display = 'none';
        iconClose.style.display = 'block';
        if (triggerLabel) triggerLabel.textContent = 'Tutup AI';
        if (window.innerWidth <= 767) {
            mobileOverlay.classList.add('visible');
        }
        if (window.MarkdownRenderer && typeof window.MarkdownRenderer.rehydrateAll === 'function') {
            window.MarkdownRenderer.rehydrateAll();
        }
        scrollToBottom();
    }

    function close() {
        isOpen = false;
        sidebar.classList.remove('is-open');
        triggerBtn.classList.remove('is-ai-chat-open');
        triggerBtn.setAttribute('aria-expanded', 'false');
        triggerBtn.style.right = '';
        iconOpen.style.display = 'block';
        iconClose.style.display = 'none';
        if (triggerLabel) triggerLabel.textContent = 'Tanya AI';
        mobileOverlay.classList.remove('visible');
    }

    function toggle() { isOpen ? close() : open(); }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) close();
    });

    // ── Resize Logic ──
    const handle = document.getElementById('ai-resize-handle');
    let resizing = false, startX = 0, startW = 0;

    handle.addEventListener('mousedown', (e) => {
        if (!isOpen) return;
        resizing = true;
        startX = e.clientX;
        startW = sidebar.offsetWidth;
        handle.classList.add('dragging');
        document.body.style.cursor = 'ew-resize';
        document.body.style.userSelect = 'none';
        e.preventDefault();
    });

    document.addEventListener('mousemove', (e) => {
        if (!resizing) return;
        const delta = startX - e.clientX;
        const maxAllowed = Math.min(720, window.innerWidth - 80);
        const newW = Math.max(300, Math.min(maxAllowed, startW + delta));
        applyPanelWidth(newW);
        if (isOpen && window.innerWidth > 767) {
            triggerBtn.style.right = (newW + 16) + 'px';
        }
    });

    document.addEventListener('mouseup', () => {
        if (resizing) {
            resizing = false;
            handle.classList.remove('dragging');
            document.body.style.cursor = '';
            document.body.style.userSelect = '';
            sidebarWidth = sidebar.offsetWidth;
            try { localStorage.setItem('aiSidebarWidth', String(sidebarWidth)); } catch (e) {}
        }
    });

    function scrollToBottom() {
        setTimeout(() => { chatBody.scrollTop = chatBody.scrollHeight; }, 50);
    }

    const noVisionProviders = ['groq', 'nvidia'];
    const modelProviderMap = {};
    @if(isset($availableModels))
        @foreach($availableModels as $m)
            modelProviderMap['{{ $m['id'] }}'] = '{{ $m['provider'] ?? 'google' }}';
        @endforeach
    @endif

    function currentModelSupportsVision() {
        const modelId = selectedModel || '';
        const provider = modelProviderMap[modelId] || 'google';
        return !noVisionProviders.includes(provider);
    }

    function showAttachmentError(msg) {
        if (!msg) {
            imageErrorEl.style.display = 'none';
            imageErrorEl.textContent = '';
            return;
        }
        imageErrorEl.textContent = msg;
        imageErrorEl.style.display = 'block';
    }

    function renderAttachmentBar() {
        attachmentList.innerHTML = '';
        if (attachments.length === 0) {
            previewBar.style.display = 'none';
            uploadImgBtn.style.borderColor = '';
            uploadImgBtn.style.color = '';
            if (uploadBtnLabel) uploadBtnLabel.textContent = 'Gambar / PDF (maks 3)';
            return;
        }

        previewBar.style.display = 'flex';
        if (attachmentCounter) {
            attachmentCounter.textContent = 'Lampiran (' + attachments.length + '/' + MAX_ATTACHMENTS + ')';
        }
        if (uploadBtnLabel) {
            uploadBtnLabel.textContent = 'Lampiran (' + attachments.length + '/' + MAX_ATTACHMENTS + ')';
        }
        uploadImgBtn.style.borderColor = 'var(--rs-info)';
        uploadImgBtn.style.color = 'var(--rs-info)';

        attachments.forEach((att, idx) => {
            const item = document.createElement('div');
            item.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:8px;padding:5px 7px;border-radius:7px;background:var(--rs-surface-2);border:1px solid var(--rs-border-subtle);min-width:0;';

            const left = document.createElement('div');
            left.style.cssText = 'display:flex;align-items:center;gap:8px;min-width:0;flex:1;';

            if (att.type === 'image') {
                const thumb = document.createElement('img');
                thumb.src = att.data;
                thumb.alt = att.name;
                thumb.style.cssText = 'width:32px;height:32px;border-radius:5px;object-fit:cover;border:1px solid var(--rs-border);flex-shrink:0;';
                left.appendChild(thumb);
            } else {
                const icon = document.createElement('div');
                icon.style.cssText = 'width:32px;height:32px;border-radius:5px;background:var(--rs-info-bg);border:1px solid var(--rs-info-border);color:var(--rs-info);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;flex-shrink:0;';
                icon.textContent = 'PDF';
                left.appendChild(icon);
            }

            const meta = document.createElement('div');
            meta.style.cssText = 'min-width:0;flex:1;';
            const nm = document.createElement('div');
            nm.style.cssText = 'font-size:11px;font-weight:600;color:var(--rs-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
            nm.textContent = att.name;
            const desc = document.createElement('div');
            desc.style.cssText = 'font-size:10px;color:var(--rs-text-3);';
            desc.textContent = att.type === 'pdf' ? 'Dokumen PDF' : 'Gambar';
            meta.appendChild(nm);
            meta.appendChild(desc);
            left.appendChild(meta);

            const rmBtn = document.createElement('button');
            rmBtn.type = 'button';
            rmBtn.setAttribute('aria-label', 'Hapus lampiran ' + att.name);
            rmBtn.style.cssText = 'width:26px;height:26px;border-radius:6px;background:var(--rs-danger-bg);border:1px solid var(--rs-danger-border);color:var(--rs-danger);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px;font-weight:700;';
            rmBtn.textContent = '×';
            rmBtn.addEventListener('click', () => removeAttachment(idx));

            item.appendChild(left);
            item.appendChild(rmBtn);
            attachmentList.appendChild(item);
        });
    }

    function addFiles(fileList) {
        if (!fileList || fileList.length === 0) return;
        showAttachmentError('');
        const files = Array.from(fileList);

        for (const file of files) {
            if (attachments.length >= MAX_ATTACHMENTS) {
                showAttachmentError('Maksimal 3 gambar/berkas per pesan. Hapus salah satu lampiran terlebih dahulu untuk menambahkan yang baru.');
                break;
            }
            if (file.type === 'application/pdf') {
                processPdfFile(file);
            } else if (file.type.startsWith('image/')) {
                processImageFile(file);
            } else {
                showAttachmentError('Format berkas "' + (file.name || 'file') + '" tidak didukung. Gunakan PNG, JPG, WEBP, GIF, atau PDF.');
            }
        }
    }

    function processImageFile(file) {
        if (!file) return;
        if (attachments.length >= MAX_ATTACHMENTS) {
            showAttachmentError('Maksimal 3 gambar/berkas per pesan.');
            return;
        }
        if (!currentModelSupportsVision()) {
            const sel = modelSelect.options[modelSelect.selectedIndex];
            const modelName = sel ? sel.text.split(' (')[0] : 'model yang dipilih';
            showAttachmentError('Maaf, model AI yang Anda gunakan (' + modelName + ') tidak dirancang untuk membaca gambar. Ganti ke model Gemini atau model multimodal lain.');
            return;
        }

        const allowedImages = ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/gif'];
        if (!allowedImages.includes(file.type)) {
            showAttachmentError('Format gambar tidak didukung (gunakan PNG, JPG, WEBP, atau GIF).');
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            showAttachmentError('Ukuran gambar "' + (file.name || 'gambar') + '" terlalu besar (maksimal 5 MB).');
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (attachments.length >= MAX_ATTACHMENTS) {
                showAttachmentError('Maksimal 3 gambar/berkas per pesan.');
                return;
            }
            attachments.push({
                type: 'image',
                data: ev.target.result,
                mime: file.type === 'image/jpg' ? 'image/jpeg' : file.type,
                name: file.name || ('gambar-' + (attachments.length + 1) + '.png'),
            });
            renderAttachmentBar();
        };
        reader.readAsDataURL(file);
    }

    function processPdfFile(file) {
        if (!file) return;
        if (attachments.length >= MAX_ATTACHMENTS) {
            showAttachmentError('Maksimal 3 gambar/berkas per pesan.');
            return;
        }
        if (file.type !== 'application/pdf') {
            showAttachmentError('Format file tidak didukung. Gunakan gambar (PNG, JPG, WEBP, GIF) atau PDF.');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            showAttachmentError('Ukuran PDF "' + file.name + '" terlalu besar (maksimal 10 MB).');
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (attachments.length >= MAX_ATTACHMENTS) {
                showAttachmentError('Maksimal 3 gambar/berkas per pesan.');
                return;
            }
            attachments.push({
                type: 'pdf',
                data: ev.target.result,
                mime: 'application/pdf',
                name: file.name || ('dokumen-' + (attachments.length + 1) + '.pdf'),
            });
            renderAttachmentBar();
        };
        reader.readAsDataURL(file);
    }

    function handleFileSelect(e) {
        if (e.target.files && e.target.files.length > 0) {
            addFiles(e.target.files);
        }
        e.target.value = '';
    }

    function removeAttachment(idx) {
        attachments.splice(idx, 1);
        showAttachmentError('');
        renderAttachmentBar();
    }

    function clearAttachment() {
        attachments = [];
        showAttachmentError('');
        renderAttachmentBar();
    }

    window.addEventListener('paste', (e) => {
        if (!isOpen) return;
        const items = (e.clipboardData || window.clipboardData)?.items;
        if (!items) return;
        const pastedFiles = [];
        for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image') !== -1) {
                const file = items[i].getAsFile();
                if (file) pastedFiles.push(file);
            }
        }
        if (pastedFiles.length > 0) {
            addFiles(pastedFiles);
            e.preventDefault();
        }
    });

    sidebar.addEventListener('dragover', (e) => { e.preventDefault(); });
    sidebar.addEventListener('drop', (e) => {
        e.preventDefault();
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            addFiles(e.dataTransfer.files);
        }
    });

    function renderContextCard(ctx) {
        const sourceLabel = ctx.source === 'encyclopedia'
            ? 'Konteks Ensiklopedia Aktif'
            : 'Konteks Laporan Pemindaian Aktif';

        const ctxRow = document.createElement('div');
        ctxRow.className = 'ai-msg-row';
        ctxRow.style.cssText = 'justify-content:center;';

        const card = document.createElement('div');
        card.style.cssText = 'width:100%;padding:9px 12px;border-radius:9px;background:var(--rs-info-bg);border:1px solid var(--rs-info-border);font-size:11px;';

        const head = document.createElement('div');
        head.style.cssText = 'display:flex;align-items:center;gap:6px;margin-bottom:2px;color:var(--rs-info);font-weight:600;';
        head.innerHTML = '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
        const headTxt = document.createElement('span');
        headTxt.textContent = sourceLabel;
        head.appendChild(headTxt);

        const titleEl = document.createElement('div');
        titleEl.style.cssText = 'color:var(--rs-text-2);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;';
        titleEl.textContent = ctx.title || 'Konteks halaman dimuat';

        card.appendChild(head);
        card.appendChild(titleEl);
        ctxRow.appendChild(card);
        messagesContainer.appendChild(ctxRow);
    }

    function renderMessage(role, content, ragUsed = false, extras = {}) {
        const userInitial = '{{ strtoupper(substr(Auth::user()->name ?? "U", 0, 1)) }}';
        const row = document.createElement('div');
        row.className = `ai-msg-row ${role === 'user' ? 'user' : ''}`;

        const avatar = document.createElement('div');
        avatar.className = `ai-avatar ${role === 'user' ? 'from-user' : 'from-ai'}`;
        if (role === 'user') {
            avatar.textContent = userInitial;
        } else {
            avatar.innerHTML = '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>';
        }

        const bubble = document.createElement('div');
        bubble.className = `ai-bubble ${role === 'user' ? 'from-user' : 'from-ai'}`;

        const previewImgs = Array.isArray(extras.imagePreviews) && extras.imagePreviews.length > 0
            ? extras.imagePreviews
            : (extras.imagePreview ? [extras.imagePreview] : []);
        if (previewImgs.length > 0) {
            const imgWrap = document.createElement('div');
            imgWrap.style.cssText = 'display:grid;gap:6px;margin-bottom:6px;grid-template-columns:' + (previewImgs.length === 1 ? '1fr' : 'repeat(auto-fit, minmax(90px, 1fr))') + ';';
            previewImgs.forEach((src, i) => {
                const imgEl = document.createElement('img');
                imgEl.src = src;
                imgEl.alt = 'Lampiran gambar ' + (i + 1);
                imgEl.style.cssText = 'width:100%;max-height:' + (previewImgs.length === 1 ? '180px' : '110px') + ';border-radius:8px;border:1px solid var(--rs-border);object-fit:cover;display:block;';
                imgWrap.appendChild(imgEl);
            });
            bubble.appendChild(imgWrap);
        }

        const pdfNames = Array.isArray(extras.pdfNames) && extras.pdfNames.length > 0
            ? extras.pdfNames
            : (extras.pdfName ? [extras.pdfName] : []);
        if (pdfNames.length > 0) {
            const pdfWrap = document.createElement('div');
            pdfWrap.style.cssText = 'display:flex;flex-wrap:wrap;gap:5px;margin-bottom:6px;';
            pdfNames.forEach((name) => {
                const pdfChip = document.createElement('div');
                pdfChip.style.cssText = 'display:inline-flex;align-items:center;gap:5px;background:var(--rs-info-bg);border:1px solid var(--rs-info-border);border-radius:6px;padding:3px 8px;font-size:11px;color:var(--rs-info);font-weight:500;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;';
                pdfChip.textContent = 'PDF: ' + name;
                pdfWrap.appendChild(pdfChip);
            });
            bubble.appendChild(pdfWrap);
        }

        if (role === 'ai') {
            const contentDiv = document.createElement('div');
            contentDiv.className = 'rs-md-content';
            contentDiv.setAttribute('data-raw-md', String(content || ''));
            contentDiv.innerHTML = window.MarkdownRenderer.parse(String(content || ''));
            bubble.appendChild(contentDiv);

            if (ragUsed || extras.imageUsed || extras.pdfUsed || extras.contextUsed) {
                const badge = document.createElement('div');
                badge.className = 'rag-badge';
                const parts = [];
                if (extras.contextUsed) parts.push('Konteks Halaman');
                if (extras.imageUsed) parts.push('Analisis Gambar');
                if (extras.pdfUsed) parts.push('Dokumen PDF Dibaca');
                if (extras.ragDetails && extras.ragDetails.app_doc_count > 0) {
                    parts.push('Panduan RedSim (' + extras.ragDetails.app_doc_count + ')');
                }
                if (extras.ragDetails && extras.ragDetails.general_count > 0) {
                    parts.push('RAG Keamanan (' + extras.ragDetails.general_count + ')');
                }
                if (extras.ragDetails && extras.ragDetails.nvd_count > 0) {
                    parts.push('NVD CVE (' + extras.ragDetails.nvd_count + ')');
                }
                const labelTxt = parts.length > 0 ? parts.join(' · ') : 'Referensi RAG Digunakan';
                badge.innerHTML = '<svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>';
                const span = document.createElement('span');
                span.textContent = labelTxt;
                badge.appendChild(span);
                bubble.appendChild(badge);
            }
        } else {
            const p = document.createElement('div');
            p.style.whiteSpace = 'pre-wrap';
            p.textContent = content;
            bubble.appendChild(p);
        }

        row.appendChild(avatar);
        row.appendChild(bubble);
        messagesContainer.appendChild(row);
        scrollToBottom();
    }

    function autoResize(el) {
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 120) + 'px';
    }

    function handleKeydown(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.getElementById('ai-chat-form').dispatchEvent(new Event('submit'));
        }
    }

    function quickAsk(q) {
        if (isLoading) return;
        input.value = q;
        sendMessage();
    }

    async function sendMessage(e) {
        if (e) e.preventDefault();
        if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Tanya AI')) return;
        const rawText = input.value.trim();
        if ((!rawText && attachments.length === 0) || isLoading) return;

        const currentAttachments = attachments.slice(0, MAX_ATTACHMENTS);
        const imageItems = currentAttachments.filter(a => a.type === 'image');
        const pdfItems   = currentAttachments.filter(a => a.type === 'pdf');
        const text = rawText || '(Melampirkan berkas untuk dianalisis)';

        if (imageItems.length > 0 && !currentModelSupportsVision()) {
            const sel = modelSelect.options[modelSelect.selectedIndex];
            const modelName = sel ? sel.text.split(' (')[0] : 'Model yang dipilih';
            renderMessage('ai', `Maaf, **${modelName}** tidak dirancang untuk membaca gambar. Silakan ganti ke model yang mendukung input gambar (misalnya Gemini), atau hapus lampiran gambar dan kirim pesan teks saja.`);
            return;
        }

        const recentHistory = messages
            .filter(m => m.role === 'user' || m.role === 'ai')
            .slice(-10)
            .map(m => ({
                role: m.role,
                content: String(m.content || '').slice(0, 1200),
            }));

        const pdfNamesList = pdfItems.map(p => p.name);
        const imagePreviewsList = imageItems.map(i => i.data);

        messages.push({
            role: 'user',
            content: text,
            pdfNames: pdfNamesList,
            pdfName: pdfNamesList[0] || null,
            imageNames: imageItems.map(i => i.name),
        });
        renderMessage('user', text, false, {
            imagePreviews: imagePreviewsList,
            pdfNames: pdfNamesList,
        });
        saveSessionHistory();

        input.value = '';
        input.style.height = 'auto';
        clearAttachment();

        isLoading = true;
        typingIndicator.style.display = 'flex';
        scrollToBottom();

        try {
            const payload = {
                message: text,
                model_ai: selectedModel || null,
                history: recentHistory,
            };
            if (activePageContext && activePageContext.content) {
                payload.page_context = `[${activePageContext.title || 'Konteks Halaman'}]\n${activePageContext.content}`;
            }
            if (currentAttachments.length > 0) {
                payload.attachments = currentAttachments.map(a => ({
                    type: a.type,
                    data: a.data,
                    mime: a.mime,
                    name: a.name,
                }));
            }

            const resp = await fetch('/chat-ai', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const data = await resp.json();
            typingIndicator.style.display = 'none';

            if (data.status === 'success') {
                messages.push({
                    role: 'ai',
                    content: data.message,
                    ragUsed: data.rag_used || false,
                    imageUsed: data.image_used || false,
                    pdfUsed: data.pdf_used || false,
                    contextUsed: data.context_used || false,
                    ragDetails: data.rag_details || null,
                });
                renderMessage('ai', data.message, data.rag_used, {
                    imageUsed: data.image_used || false,
                    pdfUsed: data.pdf_used || false,
                    contextUsed: data.context_used || false,
                    ragDetails: data.rag_details || null,
                });
                saveSessionHistory();
                window.dispatchEvent(new CustomEvent('rs-chat-updated'));
            } else {
                renderMessage('ai', data.message || 'Terjadi kesalahan. Silakan coba lagi.');
            }
        } catch (err) {
            typingIndicator.style.display = 'none';
            renderMessage('ai', 'Gagal terhubung ke server. Periksa koneksi Anda.');
        }
        isLoading = false;
    }

    function changeModel(modelId) {
        selectedModel = modelId;
        const opt = modelSelect.options[modelSelect.selectedIndex];
        modelBadge.textContent = opt ? opt.text.split(' (')[0].split(' ').slice(-2).join(' ') : '—';
    }

    function clearChat() {
        messages = [];
        activePageContext = null;
        messagesContainer.innerHTML = '';
        try {
            sessionStorage.removeItem('rs_chat_history');
            sessionStorage.removeItem('rs_chat_context');
        } catch (e) {}
        window.dispatchEvent(new CustomEvent('rs-chat-updated'));
    }

    function saveSessionHistory() {
        try {
            const toStore = messages.slice(-30);
            sessionStorage.setItem('rs_chat_history', JSON.stringify(toStore));
            if (activePageContext) {
                sessionStorage.setItem('rs_chat_context', JSON.stringify(activePageContext));
            }
        } catch (e) {}
    }

    function restoreSessionHistory() {
        messages = [];
        messagesContainer.innerHTML = '';
        try {
            const rawCtx = sessionStorage.getItem('rs_chat_context');
            if (rawCtx) {
                const parsedCtx = JSON.parse(rawCtx);
                if (parsedCtx && parsedCtx.content) {
                    activePageContext = parsedCtx;
                }
            }
            const raw = sessionStorage.getItem('rs_chat_history');
            if (!raw) return;
            const stored = JSON.parse(raw);
            if (!Array.isArray(stored) || stored.length === 0) return;
            stored.forEach(msg => {
                if (msg.role === 'system-context') {
                    activePageContext = {
                        source: msg.source || 'scan',
                        title: msg.title || 'Konteks aktif',
                        content: msg.content || '',
                    };
                    messages.push(msg);
                    renderContextCard(activePageContext);
                } else {
                    messages.push(msg);
                    renderMessage(msg.role, msg.content, msg.ragUsed || false, {
                        imageUsed: msg.imageUsed || false,
                        pdfUsed: msg.pdfUsed || false,
                        pdfName: msg.pdfName || null,
                        pdfNames: Array.isArray(msg.pdfNames) ? msg.pdfNames : [],
                        imagePreviews: Array.isArray(msg.imagePreviews) ? msg.imagePreviews : [],
                        contextUsed: msg.contextUsed || false,
                        ragDetails: msg.ragDetails || null,
                    });
                }
            });
        } catch (e) {}
    }

    function injectContext(payload) {
        if (!payload || !payload.content) return;

        const isSameContext = activePageContext && activePageContext.title === payload.title;
        if (!isSameContext) {
            activePageContext = {
                source: payload.source || 'scan',
                title: payload.title || 'Konteks halaman',
                content: String(payload.content).slice(0, 5000),
            };
            renderContextCard(activePageContext);
            messages.push({
                role: 'system-context',
                source: activePageContext.source,
                title: activePageContext.title,
                content: activePageContext.content,
            });
            saveSessionHistory();
        }

        if (payload.preQuestion) {
            setTimeout(() => {
                input.value = payload.preQuestion;
                autoResize(input);
                input.focus();
            }, 220);
        }

        scrollToBottom();
    }

    window.addEventListener('open-ai-chat', (e) => {
        if (window.rsRequireAiConfig && !window.rsRequireAiConfig('Tanya AI / Chat AI')) {
            return;
        }
        open();
        if (e.detail) {
            setTimeout(() => injectContext(e.detail), 220);
        }
    });

    window.addEventListener('rs-chat-page-updated', () => {
        restoreSessionHistory();
    });

    if (modelSelect.options.length > 0) {
        const txt = modelSelect.options[0]?.text || '';
        modelBadge.textContent = txt.split(' (')[0].slice(-22) || '—';
    }

    restoreSessionHistory();

    return {
        open, close, toggle, sendMessage, clearChat, handleKeydown, autoResize, changeModel,
        handleFileSelect, removeAttachment, clearAttachment, quickAsk, injectContext
    };
})();
</script>
