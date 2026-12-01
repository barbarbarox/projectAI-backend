{{-- ═══════════════════════════════════════════════════
     RESIZABLE CHAT AI SIDEBAR — RIGHT PANEL
     Theme-aware (Dark & Light via --rs-* tokens)
════════════════════════════════════════════════════ --}}

<style>
/* ── Chat Sidebar Container ── */
#ai-sidebar {
    position: fixed;
    top: 0;
    right: 0;
    height: 100dvh;
    width: 390px;
    min-width: 300px;
    max-width: 720px;
    background: var(--rs-surface-1);
    color: var(--rs-text);
    border-left: 1px solid var(--rs-border);
    display: flex;
    flex-direction: column;
    z-index: 60;
    transform: translateX(100%);
    transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s ease;
    box-shadow: none;
    will-change: transform;
}
#ai-sidebar.is-open {
    transform: translateX(0);
    box-shadow: -8px 0 32px rgba(0, 0, 0, 0.28);
}

/* ── Resize Handle ── */
#ai-resize-handle {
    position: absolute;
    left: -4px;
    top: 0;
    width: 8px;
    height: 100%;
    cursor: ew-resize;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.2s;
}
#ai-sidebar:hover #ai-resize-handle,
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
    overflow-y: auto;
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
}

/* ── Chat Input Footer ── */
#ai-chat-footer {
    flex-shrink: 0;
    padding: 10px 14px calc(12px + env(safe-area-inset-bottom, 0px));
    border-top: 1px solid var(--rs-border-subtle);
    background: var(--rs-surface-2);
}

/* ── Floating Trigger Button (RedSim Clean Pill — Dark & Light Ready) ── */
#ai-trigger-btn {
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
    transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease, right 0.25s cubic-bezier(0.4, 0, 0.2, 1);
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
#ai-trigger-btn.sidebar-open {
    right: calc(var(--sidebar-w, 390px) + 16px);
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
    max-width: 86%;
    min-width: 0;
    padding: 10px 12px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.55;
    word-break: break-word;
    overflow-wrap: anywhere;
}
.ai-bubble.from-ai {
    background: var(--rs-surface-2);
    border: 1px solid var(--rs-border-subtle);
    border-top-left-radius: 4px;
    color: var(--rs-text);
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
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 10px;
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
#ai-chat-input::placeholder {
    color: var(--rs-text-3);
}
#ai-chat-input:focus {
    border-color: var(--rs-border-strong);
}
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
#ai-model-select:focus {
    border-color: var(--rs-border-strong);
}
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
        max-width: 100vw;
    }
    #ai-resize-handle {
        display: none;
    }
    #ai-trigger-btn {
        bottom: calc(68px + env(safe-area-inset-bottom, 0px));
        right: 16px;
        height: 44px;
        padding: 0 14px;
    }
    #ai-trigger-btn.sidebar-open {
        display: none;
    }
    #ai-chat-input {
        font-size: 16px;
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
            <div class="ai-bubble from-ai" style="padding:10px 14px;">
                <div class="typing-dots">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Footer: Attachment Preview + Toolbar + Input + Model Selector --}}
    <div id="ai-chat-footer">
        {{-- Preview lampiran (gambar/PDF) sebelum dikirim --}}
        <div id="ai-image-preview-bar" style="display:none;margin-bottom:8px;padding:7px 9px;border-radius:9px;background:var(--rs-surface-1);border:1px solid var(--rs-border);align-items:center;justify-content:space-between;gap:8px;">
            <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                <img id="ai-image-preview-thumb" src="" alt="Preview" style="width:36px;height:36px;border-radius:6px;object-fit:cover;border:1px solid var(--rs-border);flex-shrink:0;display:none;">
                <div id="ai-attachment-preview-icon" style="width:36px;height:36px;border-radius:6px;background:var(--rs-info-bg);border:1px solid var(--rs-info-border);color:var(--rs-info);display:none;align-items:center;justify-content:center;font-size:14px;font-weight:700;flex-shrink:0;">PDF</div>
                <div style="min-width:0;">
                    <div id="ai-image-preview-name" style="font-size:11px;font-weight:600;color:var(--rs-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">lampiran</div>
                    <div id="ai-image-preview-desc" style="font-size:10px;color:var(--rs-text-3);">Siap dikirim ke AI</div>
                </div>
            </div>
            <button type="button" onclick="aiSidebar.clearAttachment()"
                    style="background:var(--rs-danger-bg);border:1px solid var(--rs-danger-border);color:var(--rs-danger);font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;cursor:pointer;flex-shrink:0;">
                Hapus
            </button>
        </div>

        <div id="ai-image-error" style="display:none;margin-bottom:8px;padding:6px 9px;border-radius:7px;font-size:11px;background:var(--rs-danger-bg);border:1px solid var(--rs-danger-border);color:var(--rs-danger);"></div>

        {{-- Toolbar: Kirim Gambar / PDF --}}
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:8px;">
            <input type="file" id="ai-image-file-input" accept="image/png,image/jpeg,image/webp,image/gif,application/pdf" style="display:none;" onchange="aiSidebar.handleFileSelect(event)">
            <button type="button" id="ai-upload-img-btn" onclick="document.getElementById('ai-image-file-input').click()"
                    title="Unggah Gambar atau Dokumen PDF (atau tekan Ctrl+V untuk paste gambar)">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                </svg>
                <span>Gambar / PDF</span>
            </button>
            <span style="margin-left:auto;font-size:10px;color:var(--rs-text-3);">Tempel gambar: Ctrl+V</span>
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
            <option value="">{{ $defaultModelName ?? 'Gunakan Model Default' }}</option>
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

    let isOpen = false;
    let isLoading = false;
    let messages = [];
    let selectedModel = '';
    let attachedImageDataUrl = null;
    let attachedImageMime = null;
    let attachedPdfBase64 = null;
    let attachedFileName = '';
    let attachedFileType = null; // 'image' | 'pdf' | null
    let activePageContext = null; // { source, title, content }
    let sidebarWidth = parseInt(localStorage.getItem('aiSidebarWidth') || '390', 10);
    if (isNaN(sidebarWidth) || sidebarWidth < 300 || sidebarWidth > 720) sidebarWidth = 390;

    const previewBar = document.getElementById('ai-image-preview-bar');
    const previewThumb = document.getElementById('ai-image-preview-thumb');
    const previewIcon = document.getElementById('ai-attachment-preview-icon');
    const previewName = document.getElementById('ai-image-preview-name');
    const previewDesc = document.getElementById('ai-image-preview-desc');
    const imageErrorEl = document.getElementById('ai-image-error');
    const uploadImgBtn = document.getElementById('ai-upload-img-btn');

    // Apply saved width
    sidebar.style.width = sidebarWidth + 'px';

    function updateSidebarWidthVar(w) {
        document.documentElement.style.setProperty('--sidebar-w', w + 'px');
    }
    updateSidebarWidthVar(sidebarWidth);

    // ── Open / Close ──
    function open() {
        isOpen = true;
        sidebar.classList.add('is-open');
        triggerBtn.classList.add('sidebar-open');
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
        scrollToBottom();
    }

    function close() {
        isOpen = false;
        sidebar.classList.remove('is-open');
        triggerBtn.classList.remove('sidebar-open');
        triggerBtn.setAttribute('aria-expanded', 'false');
        triggerBtn.style.right = '';
        iconOpen.style.display = 'block';
        iconClose.style.display = 'none';
        if (triggerLabel) triggerLabel.textContent = 'Tanya AI';
        mobileOverlay.classList.remove('visible');
    }

    function toggle() { isOpen ? close() : open(); }

    // Close on Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) close();
    });

    // ── Resize Logic ──
    const handle = document.getElementById('ai-resize-handle');
    let resizing = false, startX = 0, startW = 0;

    handle.addEventListener('mousedown', (e) => {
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
        const newW = Math.max(300, Math.min(720, startW + delta));
        sidebar.style.width = newW + 'px';
        updateSidebarWidthVar(newW);
        if (triggerBtn.classList.contains('sidebar-open') && window.innerWidth > 767) {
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

    // ── Scroll ──
    function scrollToBottom() {
        setTimeout(() => { chatBody.scrollTop = chatBody.scrollHeight; }, 60);
    }

    // ── Model vision capability map (providers that do NOT support vision) ──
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

    // ── Image Attachment (read/analyze only) ──
    function processImageFile(file) {
        if (!file) return;
        imageErrorEl.style.display = 'none';

        if (!currentModelSupportsVision()) {
            const sel = modelSelect.options[modelSelect.selectedIndex];
            const modelName = sel ? sel.text.split(' (')[0] : 'model yang dipilih';
            imageErrorEl.textContent = 'Maaf, model AI yang Anda gunakan (' + modelName + ') tidak dirancang untuk membaca gambar. Ganti ke model Gemini atau model multimodal lain.';
            imageErrorEl.style.display = 'block';
            return;
        }

        const allowedImages = ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/gif'];
        if (!allowedImages.includes(file.type)) {
            imageErrorEl.textContent = 'Format gambar tidak didukung (gunakan PNG, JPG, WEBP, atau GIF).';
            imageErrorEl.style.display = 'block';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            imageErrorEl.textContent = 'Ukuran gambar terlalu besar (maksimal 5 MB).';
            imageErrorEl.style.display = 'block';
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            attachedImageDataUrl = ev.target.result;
            attachedImageMime = file.type === 'image/jpg' ? 'image/jpeg' : file.type;
            attachedPdfBase64 = null;
            attachedFileName = file.name || 'gambar.png';
            attachedFileType = 'image';
            previewThumb.src = attachedImageDataUrl;
            previewThumb.style.display = 'block';
            previewIcon.style.display = 'none';
            previewName.textContent = attachedFileName;
            previewDesc.textContent = 'Gambar siap dianalisis oleh AI';
            previewBar.style.display = 'flex';
            uploadImgBtn.style.borderColor = 'var(--rs-info)';
            uploadImgBtn.style.color = 'var(--rs-info)';
        };
        reader.readAsDataURL(file);
    }

    // ── PDF Attachment ──
    function processPdfFile(file) {
        if (!file) return;
        imageErrorEl.style.display = 'none';
        if (file.type !== 'application/pdf') {
            imageErrorEl.textContent = 'Format file tidak didukung. Gunakan gambar (PNG, JPG, WEBP, GIF) atau PDF.';
            imageErrorEl.style.display = 'block';
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            imageErrorEl.textContent = 'Ukuran PDF terlalu besar (maksimal 10 MB).';
            imageErrorEl.style.display = 'block';
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            attachedPdfBase64 = ev.target.result;
            attachedImageDataUrl = null;
            attachedImageMime = null;
            attachedFileName = file.name;
            attachedFileType = 'pdf';
            previewThumb.style.display = 'none';
            previewIcon.style.display = 'flex';
            previewIcon.textContent = 'PDF';
            previewName.textContent = file.name;
            previewDesc.textContent = 'Dokumen PDF — AI akan membaca isinya';
            previewBar.style.display = 'flex';
            uploadImgBtn.style.borderColor = 'var(--rs-warning)';
            uploadImgBtn.style.color = 'var(--rs-warning)';
        };
        reader.readAsDataURL(file);
    }

    function handleFileSelect(e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        if (file.type === 'application/pdf') {
            processPdfFile(file);
        } else {
            processImageFile(file);
        }
        e.target.value = '';
    }

    function clearAttachment() {
        attachedImageDataUrl = null;
        attachedImageMime = null;
        attachedPdfBase64 = null;
        attachedFileName = '';
        attachedFileType = null;
        previewThumb.src = '';
        previewBar.style.display = 'none';
        imageErrorEl.style.display = 'none';
        uploadImgBtn.style.borderColor = '';
        uploadImgBtn.style.color = '';
    }

    // Paste gambar (Ctrl+V) & Drag-Drop di sidebar
    window.addEventListener('paste', (e) => {
        if (!isOpen) return;
        const items = (e.clipboardData || window.clipboardData)?.items;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image') !== -1) {
                const file = items[i].getAsFile();
                if (file) {
                    processImageFile(file);
                    e.preventDefault();
                    break;
                }
            }
        }
    });

    sidebar.addEventListener('dragover', (e) => { e.preventDefault(); });
    sidebar.addEventListener('drop', (e) => {
        e.preventDefault();
        const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (!file) return;
        if (file.type === 'application/pdf') {
            processPdfFile(file);
        } else if (file.type.startsWith('image/')) {
            processImageFile(file);
        }
    });

    // ── Render Context Card ──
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

    // ── Render Message ──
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

        if (extras.imagePreview) {
            const imgWrap = document.createElement('div');
            imgWrap.style.marginBottom = '6px';
            const imgEl = document.createElement('img');
            imgEl.src = extras.imagePreview;
            imgEl.alt = 'Lampiran gambar';
            imgEl.style.cssText = 'max-width:100%;max-height:180px;border-radius:8px;border:1px solid var(--rs-border);object-fit:contain;display:block;';
            imgWrap.appendChild(imgEl);
            bubble.appendChild(imgWrap);
        }

        if (extras.pdfName) {
            const pdfChip = document.createElement('div');
            pdfChip.style.cssText = 'display:inline-flex;align-items:center;gap:5px;background:var(--rs-info-bg);border:1px solid var(--rs-info-border);border-radius:6px;padding:3px 8px;margin-bottom:6px;font-size:11px;color:var(--rs-info);font-weight:500;';
            pdfChip.textContent = 'PDF: ' + extras.pdfName;
            bubble.appendChild(pdfChip);
        }

        if (role === 'ai') {
            const contentDiv = document.createElement('div');
            contentDiv.className = 'chat-md-content md-content';
            if (window.MarkdownRenderer && typeof window.MarkdownRenderer.parse === 'function') {
                contentDiv.innerHTML = window.MarkdownRenderer.parse(content);
            } else if (typeof marked !== 'undefined') {
                try {
                    let html = marked.parse(content);
                    if (typeof DOMPurify !== 'undefined') html = DOMPurify.sanitize(html);
                    contentDiv.innerHTML = html;
                } catch (e) {
                    contentDiv.textContent = content;
                }
            } else {
                contentDiv.textContent = content;
            }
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
            p.className = 'chat-md-content';
            p.textContent = content;
            bubble.appendChild(p);
        }

        row.appendChild(avatar);
        row.appendChild(bubble);
        messagesContainer.appendChild(row);
        scrollToBottom();
    }

    // ── Auto Resize Textarea ──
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

    // ── Send Message ──
    async function sendMessage(e) {
        if (e) e.preventDefault();
        const rawText = input.value.trim();
        if ((!rawText && !attachedImageDataUrl && !attachedPdfBase64) || isLoading) return;

        const text = rawText || '(Melampirkan berkas untuk dianalisis)';
        const currentImgData = attachedImageDataUrl;
        const currentImgMime = attachedImageMime;
        const currentPdfData = attachedPdfBase64;
        const currentFileName = attachedFileName;
        const currentFileType = attachedFileType;

        // Vision capability check before sending image
        if (currentImgData && !currentModelSupportsVision()) {
            const sel = modelSelect.options[modelSelect.selectedIndex];
            const modelName = sel ? sel.text.split(' (')[0] : 'Model yang dipilih';
            renderMessage('ai', `Maaf, **${modelName}** tidak dirancang untuk membaca gambar. Silakan ganti ke model yang mendukung input gambar (misalnya Gemini), atau hapus lampiran gambar dan kirim pesan teks saja.`);
            return;
        }

        // Build recent conversation history BEFORE pushing current message
        const recentHistory = messages
            .filter(m => m.role === 'user' || m.role === 'ai')
            .slice(-10)
            .map(m => ({
                role: m.role,
                content: String(m.content || '').slice(0, 1200),
            }));

        messages.push({ role: 'user', content: text });
        renderMessage('user', text, false, {
            imagePreview: currentFileType === 'image' ? currentImgData : null,
            pdfName: currentFileType === 'pdf' ? currentFileName : null,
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
            if (currentImgData) {
                payload.image_base64 = currentImgData;
                payload.image_mime = currentImgMime;
            }
            if (currentPdfData) {
                payload.pdf_base64 = currentPdfData;
                payload.pdf_name = currentFileName;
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
                    ragUsed: data.rag_used,
                    contextUsed: data.context_used || false,
                });
                renderMessage('ai', data.message, data.rag_used, {
                    imageUsed: data.image_used || false,
                    pdfUsed: data.pdf_used || false,
                    contextUsed: data.context_used || false,
                    ragDetails: data.rag_details || null,
                });
                saveSessionHistory();
            } else {
                renderMessage('ai', data.message || 'Terjadi kesalahan. Silakan coba lagi.');
            }
        } catch (err) {
            typingIndicator.style.display = 'none';
            renderMessage('ai', 'Gagal terhubung ke server. Periksa koneksi Anda.');
        }
        isLoading = false;
    }

    // ── Model change ──
    function changeModel(modelId) {
        selectedModel = modelId;
        const opt = modelSelect.options[modelSelect.selectedIndex];
        modelBadge.textContent = opt ? opt.text.split(' (')[0].split(' ').slice(-2).join(' ') : '—';
    }

    // ── Clear Chat ──
    function clearChat() {
        messages = [];
        activePageContext = null;
        messagesContainer.innerHTML = '';
        try {
            sessionStorage.removeItem('rs_chat_history');
            sessionStorage.removeItem('rs_chat_context');
        } catch (e) {}
    }

    // ── Session Memory ──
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
                        contextUsed: msg.contextUsed || false,
                    });
                }
            });
        } catch (e) {}
    }

    // ── Context Injection (from "Tanya AI" buttons on Encyclopedia / Scan Result pages) ──
    function injectContext(payload) {
        if (!payload || !payload.content) return;

        // Allow switching context when user asks about a different topic/scan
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
            }, 250);
        }

        scrollToBottom();
    }

    // ── Listen for open event from other pages ──
    window.addEventListener('open-ai-chat', (e) => {
        open();
        if (e.detail) {
            setTimeout(() => injectContext(e.detail), 250);
        }
    });

    // ── Init model badge & restore session ──
    if (modelSelect.options.length > 0) {
        const txt = modelSelect.options[0]?.text || '';
        modelBadge.textContent = txt.split(' (')[0].slice(-22) || '—';
    }

    restoreSessionHistory();

    return {
        open, close, toggle, sendMessage, clearChat, handleKeydown, autoResize, changeModel,
        handleFileSelect, clearAttachment, quickAsk, injectContext
    };
})();
</script>
