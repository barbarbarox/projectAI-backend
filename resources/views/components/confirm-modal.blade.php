{{--
    ╔══════════════════════════════════════════════════════╗
    ║  rs-confirm-modal — Global Confirmation Modal        ║
    ║  Mengganti window.confirm() native browser           ║
    ║                                                      ║
    ║  Cara pakai di Blade:                               ║
    ║  <button @click="rsConfirm({                        ║
    ║      title: 'Hapus pengguna?',                      ║
    ║      message: 'Tindakan ini tidak bisa dibatalkan.',║
    ║      type: 'danger',   // 'danger'|'warning'|'info' ║
    ║      confirmText: 'Ya, hapus',                      ║
    ║      onConfirm() { $el.closest('form').submit() }   ║
    ║  })">Hapus</button>                                 ║
    ║                                                      ║
    ║  Cara pakai di <form onsubmit>:                     ║
    ║  Tambahkan data-confirm="Pesan konfirmasi"           ║
    ║  data-confirm-title="Judul (opsional)"              ║
    ║  data-confirm-type="danger" (opsional)              ║
    ╚══════════════════════════════════════════════════════╝
--}}

{{-- ── Global Confirm Modal ─────────────────────────── --}}
<div
    x-data="rsConfirmModal()"
    x-on:rs-confirm.window="open($event.detail)"
    x-on:keydown.escape.window="cancel()"
    id="rs-confirm-modal"
    role="alertdialog"
    aria-modal="true"
    :aria-labelledby="'rcm-title'"
    :aria-describedby="'rcm-desc'"
    x-show="isOpen"
    x-cloak
    class="fixed inset-0 z-[9999] flex items-end sm:items-center justify-center p-4 sm:p-6"
>
    {{-- Backdrop --}}
    <div
        x-show="isOpen"
        x-transition:enter="transition-opacity duration-200 ease-out"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-150 ease-in"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="cancel()"
        class="absolute inset-0"
        style="background: rgba(0,0,0,0.65); backdrop-filter: blur(4px);"
        aria-hidden="true"
    ></div>

    {{-- Panel --}}
    <div
        x-show="isOpen"
        x-transition:enter="transition duration-200 ease-out"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition duration-150 ease-in"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        class="relative w-full sm:max-w-md rounded-2xl sm:rounded-xl overflow-hidden"
        style="
            background: var(--rs-surface-2);
            border: 1px solid var(--rs-border);
            box-shadow: 0 20px 60px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.04);
        "
        @click.stop
    >
        {{-- Top accent bar --}}
        <div
            class="h-0.5 w-full"
            :style="type === 'danger'
                ? 'background: linear-gradient(90deg, var(--rs-red-400), var(--rs-red-500))'
                : type === 'warning'
                ? 'background: linear-gradient(90deg, var(--rs-warning), #d97706)'
                : 'background: linear-gradient(90deg, var(--rs-sev-info), #6366f1)'"
        ></div>

        <div class="p-6">
            {{-- Icon + Title --}}
            <div class="flex items-start gap-4">
                {{-- Icon --}}
                <div
                    class="shrink-0 w-10 h-10 rounded-xl flex items-center justify-center"
                    :style="type === 'danger'
                        ? 'background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.25)'
                        : type === 'warning'
                        ? 'background: rgba(234,179,8,0.12); border: 1px solid rgba(234,179,8,0.25)'
                        : 'background: rgba(99,102,241,0.12); border: 1px solid rgba(99,102,241,0.25)'"
                >
                    {{-- Danger icon --}}
                    <template x-if="type === 'danger'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             style="color: var(--rs-sev-critical)">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </template>
                    {{-- Warning icon --}}
                    <template x-if="type === 'warning'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             style="color: var(--rs-warning)">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                  d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                        </svg>
                    </template>
                    {{-- Info icon --}}
                    <template x-if="type === 'info'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             style="color: var(--rs-sev-info)">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                  d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                        </svg>
                    </template>
                </div>

                <div class="flex-1 min-w-0">
                    <h2 id="rcm-title" class="text-base font-semibold leading-snug"
                        style="color: var(--rs-text)" x-text="title"></h2>
                    <p id="rcm-desc" class="mt-1.5 text-sm leading-relaxed"
                       style="color: var(--rs-text-3)" x-text="message"></p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3 mt-6">
                {{-- Batal --}}
                <button
                    type="button"
                    @click="cancel()"
                    x-ref="cancelBtn"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                    style="
                        background: var(--rs-surface-3);
                        color: var(--rs-text-2);
                        border: 1px solid var(--rs-border);
                        focus-visible:ring-color: var(--rs-border-strong);
                    "
                    onmouseover="this.style.background='var(--rs-surface-1)'"
                    onmouseout="this.style.background='var(--rs-surface-3)'"
                >
                    Batal
                </button>

                {{-- Konfirmasi --}}
                <button
                    type="button"
                    @click="confirm()"
                    x-ref="confirmBtn"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 flex items-center gap-2"
                    :style="type === 'danger'
                        ? 'background: var(--rs-red-400); color: var(--rs-on-red); border: 1px solid transparent;'
                        : type === 'warning'
                        ? 'background: var(--rs-warning); color: #000; border: 1px solid transparent;'
                        : 'background: var(--rs-sev-info); color: #fff; border: 1px solid transparent;'"
                    x-text="confirmText"
                ></button>
            </div>
        </div>
    </div>
</div>

<script>
/**
 * rsConfirmModal — Alpine.js global confirm modal component
 */
function rsConfirmModal() {
    return {
        isOpen: false,
        title: 'Konfirmasi',
        message: 'Apakah Anda yakin?',
        type: 'danger',          // 'danger' | 'warning' | 'info'
        confirmText: 'Ya, lanjutkan',
        _resolve: null,

        open(detail) {
            this.title       = detail.title       ?? 'Konfirmasi';
            this.message     = detail.message     ?? 'Apakah Anda yakin?';
            this.type        = detail.type        ?? 'danger';
            this.confirmText = detail.confirmText ?? (this.type === 'danger' ? 'Ya, hapus' : 'Ya, lanjutkan');
            this._resolve    = detail.onConfirm   ?? null;
            this.isOpen      = true;

            // Focus cancel button after transition
            this.$nextTick(() => {
                setTimeout(() => this.$refs.cancelBtn?.focus(), 220);
            });
        },

        confirm() {
            this.isOpen = false;
            if (typeof this._resolve === 'function') {
                setTimeout(() => this._resolve(), 150);
            }
        },

        cancel() {
            this.isOpen = false;
            this._resolve = null;
        },
    };
}

/**
 * Global helper — gunakan rsConfirm({...}) dari mana saja.
 */
window.rsConfirm = function(options) {
    window.dispatchEvent(new CustomEvent('rs-confirm', { detail: options }));
};

/**
 * Auto-intercept forms dengan data-confirm attribute.
 * Ini menggantikan onsubmit="return confirm('...')" di seluruh halaman.
 */
document.addEventListener('DOMContentLoaded', function () {
    document.body.addEventListener('submit', function (e) {
        const form = e.target;
        const msg  = form.getAttribute('data-confirm');
        if (!msg) return; // tidak ada data-confirm, biarkan submit normal

        e.preventDefault();
        e.stopImmediatePropagation();

        rsConfirm({
            title:       form.getAttribute('data-confirm-title')   ?? 'Konfirmasi',
            message:     msg,
            type:        form.getAttribute('data-confirm-type')    ?? 'danger',
            confirmText: form.getAttribute('data-confirm-text')    ?? 'Ya, lanjutkan',
            onConfirm()  { form.submit(); },
        });
    }, true); // capture phase agar intercept sebelum handler lain
});
</script>

