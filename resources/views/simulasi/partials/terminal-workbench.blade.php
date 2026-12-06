{{-- Terminal CLI & PoC Script Workbench Berskala Besar --}}
<div class="space-y-4">
    <div class="rounded-xl overflow-hidden border shadow-sm" style="border-color:var(--rs-border-strong);background:#0d1117;">
        {{-- Terminal Window Bar --}}
        <div class="px-4 py-2.5 flex items-center justify-between gap-3 border-b"
             style="background:#161b22;border-color:#2b313a;">
            <div class="flex items-center gap-3 min-w-0">
                <div class="flex items-center gap-1.5 shrink-0">
                    <span class="w-3 h-3 rounded-full" style="background:#f85149;"></span>
                    <span class="w-3 h-3 rounded-full" style="background:#d29922;"></span>
                    <span class="w-3 h-3 rounded-full" style="background:#3fb950;"></span>
                </div>
                <span class="font-mono text-xs truncate" style="color:#c9d1d9;"
                      x-text="'redsim@kali: ~/simulasi/' + (activeStageData()?.tipe || 'tahap-' + activeStep)"></span>
            </div>
            <button type="button"
                    @click="copyTerminalCommands(activeStageData())"
                    class="px-2.5 py-1 rounded text-[11px] font-medium border cursor-pointer shrink-0"
                    style="background:#21262d;border-color:#30363d;color:#e6edf3;">
                <span x-text="terminalCopied ? '✓ Tersalin' : 'Salin Perintah'">Salin Perintah</span>
            </button>
        </div>

        {{-- Terminal Body: Lebar penuh & sangat jelas (font 13px) --}}
        <div class="p-4 sm:p-5 font-mono text-[13px] leading-6 overflow-y-auto custom-scrollbar"
             style="min-height:420px;max-height:560px;background:#0d1117;color:#e6edf3;"
             id="sim-terminal-scroll">

            <div class="mb-3 text-xs" style="color:#8b949e;">
                # Sesi Terminal Simulasi RedSim — Tahap <span x-text="activeStep"></span>:
                <span x-text="activeStageData()?.judul || currentPlanStage()?.judul"></span>
            </div>

            <template x-if="!activeStageData() || (activeStageData()?.baris_terminal || []).length === 0">
                <div class="py-12 text-center space-y-2" style="color:#8b949e;">
                    <div class="text-sm font-semibold" style="color:#c9d1d9;">Terminal Menunggu Eksekusi Tahap</div>
                    <div class="text-xs">Klik tombol jalankan tahap untuk meminta AI menghasilkan perintah &amp; output simulasi yang spesifik untuk tahap ini.</div>
                </div>
            </template>

            <template x-for="(baris, bi) in (activeStageData()?.baris_terminal || [])" :key="'tb-'+bi">
                <div class="mb-1 break-words whitespace-pre-wrap"
                     :style="terminalLineStyle(baris.tipe)">
                    <template x-if="baris.tipe === 'command'">
                        <span>
                            <span style="color:#3fb950;font-weight:600;">redsim@kali</span><span style="color:#8b949e;">:~$ </span><span style="color:#ffffff;font-weight:600;" x-text="baris.teks"></span>
                        </span>
                    </template>
                    <template x-if="baris.tipe !== 'command'">
                        <span x-text="baris.teks"></span>
                    </template>
                </div>
            </template>

            <div x-show="isRunningStep" class="mt-2 flex items-center gap-2 text-xs" style="color:#e3b341;">
                <span class="inline-block w-2 h-4 animate-pulse" style="background:#3fb950;"></span>
                <span>Meminta skenario &amp; keluaran CLI khusus tahap ini dari AI...</span>
            </div>
        </div>
    </div>

    {{-- Opsional: PoC Script / Kode Uji ketika tersedia pada tahap --}}
    <template x-if="activeStageData()?.kode_poc?.code">
        <div class="rounded-xl overflow-hidden border" style="border-color:var(--rs-border);background:#0d1117;">
            <div class="px-4 py-2 border-b flex items-center justify-between text-xs"
                 style="background:#161b22;border-color:#2b313a;color:#c9d1d9;">
                <div class="flex items-center gap-2">
                    <span class="px-1.5 py-0.5 rounded font-mono text-[10px]" style="background:#1f6feb;color:#fff;" x-text="activeStageData().kode_poc.language || 'code'"></span>
                    <span class="font-mono font-semibold" x-text="activeStageData().kode_poc.filename || 'poc_simulasi.py'"></span>
                </div>
                <span class="text-[11px]" style="color:#8b949e;">Cuplikan PoC Edukatif</span>
            </div>
            <pre class="p-4 font-mono text-[12.5px] leading-6 overflow-x-auto m-0 max-h-[340px]" style="color:#7ee787;" x-text="activeStageData().kode_poc.code"></pre>
        </div>
    </template>
</div>
