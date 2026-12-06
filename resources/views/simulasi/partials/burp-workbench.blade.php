{{-- Burp Suite Workbench: 8 menu lengkap dari desain burpsuite (Target, Proxy, Intruder, Repeater, Decoder, Comparer, Logger, Organizer) --}}
<div class="burp-shell rounded-xl overflow-hidden border flex flex-col"
     style="border-color:var(--rs-border-strong);background:var(--rs-surface-1);min-height:580px;">

    {{-- 1. Window Chrome & Menu Bar --}}
    <div class="px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 border-b"
         style="background:var(--rs-surface-3);border-color:var(--rs-border);">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-4 h-4 rounded-[3px] flex items-center justify-center shrink-0"
                  style="background:#E75719;color:#ffffff;font-size:10px;font-weight:800;line-height:1;">B</span>
            <span class="text-xs font-semibold truncate" style="color:var(--rs-text)">Burp Suite Professional — Workbench Simulasi RedSim</span>
            <span class="text-[11px] font-mono hidden sm:inline truncate" style="color:var(--rs-text-3)" x-text="'— ' + (burp.host || targetHost)"></span>
        </div>
        <div class="flex items-center gap-3 text-[11px]" style="color:var(--rs-text-3)">
            <span class="hidden md:inline">Burp · Project · Intruder · Repeater · Window · Help</span>
            <span class="px-2 py-0.5 rounded text-[10px] font-semibold"
                  style="background:var(--rs-warning-bg);color:var(--rs-warning);border:1px solid var(--rs-warning-border);">
                Sandbox Edukatif
            </span>
        </div>
    </div>

    {{-- 2. Main Tool Tabs (Target · Proxy · Intruder · Repeater · Decoder · Comparer · Logger · Organizer) --}}
    <div class="flex items-center overflow-x-auto border-b custom-scrollbar"
         style="background:var(--rs-surface-2);border-color:var(--rs-border);"
         role="tablist"
         aria-label="Menu Burp Suite">
        <template x-for="tab in burpToolTabs" :key="tab.id">
            <button type="button"
                    role="tab"
                    :aria-selected="activeBurpTab === tab.id"
                    @click="selectBurpTab(tab.id)"
                    class="relative px-3.5 py-2.5 text-xs font-medium whitespace-nowrap flex items-center gap-1.5 transition-colors shrink-0 min-h-[42px] cursor-pointer"
                    :style="activeBurpTab === tab.id
                        ? 'color:var(--rs-text);font-weight:600;background:var(--rs-surface-1);'
                        : 'color:var(--rs-text-3);'">
                <span x-text="tab.label"></span>
                <span x-show="getBurpTabCount(tab.id) > 0"
                      class="px-1.5 py-0.5 rounded text-[10px] font-mono rs-tabular"
                      :style="activeBurpTab === tab.id
                          ? 'background:rgba(231,87,25,0.16);color:#E75719;'
                          : 'background:var(--rs-surface-3);color:var(--rs-text-3);'"
                      x-text="getBurpTabCount(tab.id)"></span>
                <span x-show="activeBurpTab === tab.id"
                      class="absolute bottom-0 left-0 right-0 h-[2.5px]"
                      style="background:#E75719;"></span>
            </button>
        </template>
    </div>

    {{-- 3. Secondary Sub-Tab Strip (sesuai masing-masing tool di desain burpsuite) --}}
    <div x-show="getSubTabs(activeBurpTab).length > 0"
         class="flex items-center overflow-x-auto px-2 border-b custom-scrollbar"
         style="background:var(--rs-surface-1);border-color:var(--rs-border-subtle);">
        <template x-for="sub in getSubTabs(activeBurpTab)" :key="sub.id">
            <button type="button"
                    @click="activeBurpSubTab[activeBurpTab] = sub.id"
                    class="relative px-3 py-2 text-[11.5px] whitespace-nowrap min-h-[36px] shrink-0 cursor-pointer"
                    :style="activeBurpSubTab[activeBurpTab] === sub.id
                        ? 'color:var(--rs-text);font-weight:600;'
                        : 'color:var(--rs-text-3);'">
                <span x-text="sub.label"></span>
                <span x-show="activeBurpSubTab[activeBurpTab] === sub.id"
                      class="absolute bottom-0 left-2 right-2 h-[2px] rounded-full"
                      style="background:#E75719;"></span>
            </button>
        </template>
    </div>

    {{-- =====================================================================
         4. MAIN BURP WORKSPACE BODY (8 TOOLS)
         ===================================================================== --}}
    <div class="flex-1 flex flex-col min-h-[450px]" style="background:var(--rs-surface-1);">

        {{-- ──────────────────── TAB 1: TARGET ──────────────────── --}}
        <div x-show="activeBurpTab === 'target'" class="flex-1 flex flex-col">

            {{-- Sub-tab: Site map --}}
            <div x-show="activeBurpSubTab.target === 'sitemap'" class="flex-1 flex flex-col">
                {{-- Filter bar --}}
                <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2 text-xs"
                     style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text-2);">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded border text-[11px] font-medium"
                              style="background:var(--rs-surface-1);border-color:var(--rs-border);">☰ Filter settings</span>
                        <span class="px-2.5 py-1 rounded border text-[11px]"
                              style="background:var(--rs-surface-1);border-color:var(--rs-border);">Show all hosts</span>
                        <span class="text-[11px]" style="color:var(--rs-text-3)" x-text="'Menampilkan ' + filteredSitemap().length + ' item'"></span>
                    </div>
                    <input type="text" x-model="burpSearch.target"
                           placeholder="Cari path di Site map..."
                           class="rs-input text-xs py-1 px-2.5 w-full sm:w-56"
                           style="min-height:32px;font-size:12px;">
                </div>

                <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 min-h-[420px]">
                    {{-- Left: Site map Tree --}}
                    <div class="lg:col-span-4 border-b lg:border-b-0 lg:border-r p-3 overflow-y-auto max-h-[340px] lg:max-h-[470px]"
                         style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                        <div class="text-xs font-semibold mb-2.5" style="color:var(--rs-text)">Site map</div>
                        <div class="space-y-1 font-mono text-[12px]">
                            <div class="flex items-center gap-1.5 px-2 py-1.5 rounded font-semibold"
                                 style="background:var(--rs-surface-3);color:var(--rs-text);">
                                <span>⌄</span>
                                <span class="truncate" x-text="(burp.scheme || 'https') + '://' + (burp.host || targetHost)"></span>
                            </div>
                            <template x-for="(node, idx) in filteredSitemap()" :key="node.id || idx">
                                <button type="button"
                                        @click="selectedSitemapIdx = idx"
                                        class="w-full text-left pl-6 pr-2.5 py-1.5 rounded flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                        :style="selectedSitemapIdx === idx
                                            ? 'background:rgba(231,87,25,0.14);color:var(--rs-text);font-weight:600;'
                                            : 'color:var(--rs-text-2);'">
                                    <span class="truncate" x-text="'· ' + node.path"></span>
                                    <span class="text-[10px] px-1.5 py-0.5 rounded shrink-0"
                                          :style="statusChipStyle(node.status)"
                                          x-text="node.status"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Right: Contents Table + Request/Response Preview --}}
                    <div class="lg:col-span-8 flex flex-col min-w-0">
                        <div class="px-3.5 py-2 border-b flex items-center justify-between text-xs"
                             style="border-color:var(--rs-border-subtle);color:var(--rs-text-2);">
                            <span class="font-semibold">Contents</span>
                            <span class="font-mono text-[11px]" style="color:var(--rs-text-3)" x-text="filteredSitemap().length + ' items'"></span>
                        </div>
                        <div class="overflow-x-auto border-b max-h-[190px]" style="border-color:var(--rs-border-subtle);">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr style="background:var(--rs-surface-2);color:var(--rs-text-3);border-bottom:1px solid var(--rs-border-subtle);">
                                        <th class="py-1.5 px-3 font-medium">Method</th>
                                        <th class="py-1.5 px-3 font-medium">URL</th>
                                        <th class="py-1.5 px-3 font-medium">Status</th>
                                        <th class="py-1.5 px-3 font-medium">Length</th>
                                        <th class="py-1.5 px-3 font-medium">MIME</th>
                                        <th class="py-1.5 px-3 font-medium">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(node, idx) in filteredSitemap()" :key="'tbl-' + (node.id || idx)">
                                        <tr @click="selectedSitemapIdx = idx"
                                            class="cursor-pointer border-b transition-colors"
                                            :style="selectedSitemapIdx === idx ? 'background:rgba(231,87,25,0.10);' : ''"
                                            style="border-color:var(--rs-border-subtle);color:var(--rs-text);">
                                            <td class="py-1.5 px-3 font-mono font-semibold" x-text="node.method"></td>
                                            <td class="py-1.5 px-3 font-mono max-w-[220px] truncate" x-text="node.path"></td>
                                            <td class="py-1.5 px-3"><span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :style="statusChipStyle(node.status)" x-text="node.status"></span></td>
                                            <td class="py-1.5 px-3 font-mono rs-tabular" x-text="node.length"></td>
                                            <td class="py-1.5 px-3" x-text="node.mime"></td>
                                            <td class="py-1.5 px-3 max-w-[240px] truncate" style="color:var(--rs-text-3)" x-text="node.note"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        {{-- Selected Sitemap Item Detail --}}
                        <div class="p-3.5 flex-1 grid grid-cols-1 md:grid-cols-2 gap-3 bg-[var(--rs-surface-2)]/30">
                            <div class="rounded-lg border flex flex-col overflow-hidden" style="border-color:var(--rs-border);background:var(--rs-canvas);">
                                <div class="px-3 py-1.5 border-b text-[11px] font-semibold flex justify-between" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text-2);">
                                    <span>Request</span>
                                    <span class="font-mono" x-text="(selectedSitemapNode()?.method || 'GET') + ' ' + (selectedSitemapNode()?.path || '/')"></span>
                                </div>
                                <pre class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[210px] m-0" style="color:var(--rs-text)" x-text="buildRequestFromNode(selectedSitemapNode())"></pre>
                            </div>
                            <div class="rounded-lg border flex flex-col overflow-hidden" style="border-color:var(--rs-border);background:var(--rs-canvas);">
                                <div class="px-3 py-1.5 border-b text-[11px] font-semibold flex justify-between" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text-2);">
                                    <span>Response Preview</span>
                                    <span class="font-mono" x-text="'HTTP ' + (selectedSitemapNode()?.status || 200)"></span>
                                </div>
                                <pre class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[210px] m-0" style="color:var(--rs-text-2)" x-text="buildResponseFromNode(selectedSitemapNode())"></pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sub-tab: Scope --}}
            <div x-show="activeBurpSubTab.target === 'scope'" class="p-4 space-y-3">
                <div class="text-xs font-semibold" style="color:var(--rs-text)">Target Scope Simulasi</div>
                <div class="overflow-x-auto rounded-lg border" style="border-color:var(--rs-border);">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr style="background:var(--rs-surface-2);color:var(--rs-text-3);border-bottom:1px solid var(--rs-border);">
                                <th class="py-2 px-3">Aktif</th>
                                <th class="py-2 px-3">Protokol</th>
                                <th class="py-2 px-3">Host / Prefix Domain</th>
                                <th class="py-2 px-3">Port</th>
                                <th class="py-2 px-3">File Regex</th>
                                <th class="py-2 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(sc, i) in (burp.scope || [])" :key="i">
                                <tr style="color:var(--rs-text)">
                                    <td class="py-2 px-3"><span style="color:var(--rs-success)">✓</span></td>
                                    <td class="py-2 px-3 font-mono" x-text="sc.protocol"></td>
                                    <td class="py-2 px-3 font-mono" x-text="sc.host"></td>
                                    <td class="py-2 px-3 font-mono" x-text="sc.port"></td>
                                    <td class="py-2 px-3 font-mono" x-text="sc.file"></td>
                                    <td class="py-2 px-3" style="color:var(--rs-text-2)" x-text="sc.status"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Sub-tab: Issue definitions --}}
            <div x-show="activeBurpSubTab.target === 'issues'" class="p-4 space-y-3">
                <div class="rounded-lg border p-4 space-y-2.5" style="background:var(--rs-surface-2);border-color:var(--rs-border);">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold"
                              style="background:var(--rs-warning-bg);color:var(--rs-warning);border:1px solid var(--rs-warning-border);"
                              x-text="burp.issue_definition?.severity || 'TEMUAN'"></span>
                        <h4 class="text-sm font-semibold m-0" style="color:var(--rs-text)" x-text="burp.issue_definition?.judul"></h4>
                    </div>
                    <div class="flex flex-wrap gap-3 text-xs font-mono" style="color:var(--rs-text-3)">
                        <span>CWE: <strong style="color:var(--rs-text)" x-text="burp.issue_definition?.cwe || '-'"></strong></span>
                        <span>CVE: <strong style="color:var(--rs-text)" x-text="burp.issue_definition?.cve || '-'"></strong></span>
                        <span>MITRE ATT&amp;CK: <strong style="color:var(--rs-text)" x-text="burp.issue_definition?.attck || '-'"></strong></span>
                    </div>
                    <p class="text-xs leading-relaxed" style="color:var(--rs-text-2)" x-text="burp.issue_definition?.deskripsi"></p>
                    <div class="p-3 rounded border text-xs" style="background:var(--rs-surface-1);border-color:var(--rs-border-subtle);color:var(--rs-text-2);">
                        <strong style="color:var(--rs-success)">Remediasi Standar:</strong>
                        <p class="mt-1 whitespace-pre-line m-0" x-text="burp.issue_definition?.remediasi"></p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ──────────────────── TAB 2: PROXY ──────────────────── --}}
        <div x-show="activeBurpTab === 'proxy'" class="flex-1 flex flex-col">
            {{-- Sub-tab: HTTP history --}}
            <div x-show="activeBurpSubTab.proxy === 'http_history'" class="flex-1 flex flex-col">
                <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2 text-xs"
                     style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded border text-[11px] font-medium" style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2)">☰ Filter settings</span>
                        <span class="px-2.5 py-1 rounded border text-[11px]" style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2)">All traffic ▾</span>
                        <span class="text-[11px]" style="color:var(--rs-text-3)" x-text="'Menampilkan ' + filteredProxyHistory().length + ' transaksi HTTP'"></span>
                    </div>
                    <input type="text" x-model="burpSearch.proxy"
                           placeholder="Cari URL / method / status di Proxy..."
                           class="rs-input text-xs py-1 px-2.5 w-full sm:w-64"
                           style="min-height:32px;font-size:12px;">
                </div>

                {{-- Table --}}
                <div class="overflow-x-auto border-b max-h-[210px]" style="border-color:var(--rs-border-subtle);">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr style="background:var(--rs-surface-2);color:var(--rs-text-3);border-bottom:1px solid var(--rs-border-subtle);">
                                <th class="py-1.5 px-3 font-medium">#</th>
                                <th class="py-1.5 px-3 font-medium">Host</th>
                                <th class="py-1.5 px-3 font-medium">Method</th>
                                <th class="py-1.5 px-3 font-medium">URL</th>
                                <th class="py-1.5 px-3 font-medium">Status</th>
                                <th class="py-1.5 px-3 font-medium">Length</th>
                                <th class="py-1.5 px-3 font-medium">MIME</th>
                                <th class="py-1.5 px-3 font-medium">Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, idx) in filteredProxyHistory()" :key="'px-' + item.id + '-' + idx">
                                <tr @click="selectedProxyIdx = idx"
                                    class="cursor-pointer border-b transition-colors"
                                    :style="selectedProxyIdx === idx ? 'background:rgba(231,87,25,0.12);' : ''"
                                    style="border-color:var(--rs-border-subtle);color:var(--rs-text);">
                                    <td class="py-1.5 px-3 font-mono rs-tabular" x-text="item.id"></td>
                                    <td class="py-1.5 px-3 font-mono" x-text="item.host"></td>
                                    <td class="py-1.5 px-3 font-mono font-semibold" x-text="item.method"></td>
                                    <td class="py-1.5 px-3 font-mono max-w-[260px] truncate" x-text="item.url"></td>
                                    <td class="py-1.5 px-3"><span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :style="statusChipStyle(item.status)" x-text="item.status"></span></td>
                                    <td class="py-1.5 px-3 font-mono rs-tabular" x-text="item.length"></td>
                                    <td class="py-1.5 px-3" x-text="item.mime"></td>
                                    <td class="py-1.5 px-3 font-mono" style="color:var(--rs-text-3)" x-text="item.time"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Selected Item Inspector Bar + Quick Actions --}}
                <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2 text-xs"
                     style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <span class="font-mono font-bold" style="color:var(--rs-text-3)" x-text="'#' + (selectedProxyItem()?.id || 1)"></span>
                        <span class="font-mono font-semibold truncate" style="color:var(--rs-text)" x-text="(selectedProxyItem()?.method || 'GET') + ' ' + (selectedProxyItem()?.url || '/')"></span>
                        <span class="px-2 py-0.5 rounded text-[10.5px] font-mono" :style="statusChipStyle(selectedProxyItem()?.status)" x-text="selectedProxyItem()?.status || 200"></span>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="sendHttpToRepeater(selectedProxyItem())"
                                class="px-2.5 py-1 rounded text-[11px] font-semibold cursor-pointer border"
                                style="background:rgba(231,87,25,0.14);color:#E75719;border-color:rgba(231,87,25,0.35);">
                            Send to Repeater
                        </button>
                        <button type="button" @click="sendHttpToComparer(selectedProxyItem(), 'a')"
                                class="px-2.5 py-1 rounded text-[11px] font-medium cursor-pointer border"
                                style="background:var(--rs-surface-1);color:var(--rs-text-2);border-color:var(--rs-border);">
                            Set Comparer A
                        </button>
                        <button type="button" @click="sendHttpToComparer(selectedProxyItem(), 'b')"
                                class="px-2.5 py-1 rounded text-[11px] font-medium cursor-pointer border"
                                style="background:var(--rs-surface-1);color:var(--rs-text-2);border-color:var(--rs-border);">
                            Set Comparer B
                        </button>
                        <button type="button" @click="saveHttpToOrganizer(selectedProxyItem())"
                                class="px-2.5 py-1 rounded text-[11px] font-medium cursor-pointer border"
                                style="background:var(--rs-surface-1);color:var(--rs-text-2);border-color:var(--rs-border);">
                            Save to Organizer
                        </button>
                    </div>
                </div>

                {{-- Request & Response Side-by-Side (Pretty / Raw / Hex) --}}
                <div class="flex-1 grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x"
                     style="border-color:var(--rs-border-subtle);">
                    {{-- Request Pane --}}
                    <div class="flex flex-col min-w-0">
                        <div class="px-3 py-1.5 border-b flex items-center justify-between gap-2"
                             style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                            <span class="text-xs font-semibold" style="color:var(--rs-text)">Request</span>
                            <div class="flex items-center gap-1">
                                <template x-for="fmt in ['pretty','raw','hex']" :key="'pxreq-'+fmt">
                                    <button type="button" @click="proxyReqFormat = fmt"
                                            class="px-2 py-0.5 rounded text-[11px] uppercase cursor-pointer"
                                            :style="proxyReqFormat === fmt ? 'background:var(--rs-surface-1);color:var(--rs-text);font-weight:600;border:1px solid var(--rs-border);' : 'color:var(--rs-text-3);'"
                                            x-text="fmt"></button>
                                </template>
                            </div>
                        </div>
                        <div class="p-3 font-mono text-[12.5px] leading-relaxed overflow-auto flex-1 max-h-[260px]"
                             style="background:var(--rs-canvas);color:var(--rs-text);">
                            <template x-if="proxyReqFormat === 'hex'">
                                <pre class="m-0 whitespace-pre-wrap break-all text-[12px]" x-text="toHexDump(selectedProxyItem()?.request_raw || '')"></pre>
                            </template>
                            <template x-if="proxyReqFormat !== 'hex'">
                                <div class="space-y-0.5">
                                    <template x-for="(line, li) in splitLines(selectedProxyItem()?.request_raw || '')" :key="'prql-'+li">
                                        <div class="flex gap-3">
                                            <span class="w-6 text-right select-none shrink-0" style="color:var(--rs-text-disabled)" x-text="li + 1"></span>
                                            <span class="break-all" x-text="line"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Response Pane --}}
                    <div class="flex flex-col min-w-0">
                        <div class="px-3 py-1.5 border-b flex items-center justify-between gap-2"
                             style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                            <span class="text-xs font-semibold" style="color:var(--rs-text)">Response</span>
                            <div class="flex items-center gap-1">
                                <template x-for="fmt in ['pretty','raw','hex']" :key="'pxres-'+fmt">
                                    <button type="button" @click="proxyResFormat = fmt"
                                            class="px-2 py-0.5 rounded text-[11px] uppercase cursor-pointer"
                                            :style="proxyResFormat === fmt ? 'background:var(--rs-surface-1);color:var(--rs-text);font-weight:600;border:1px solid var(--rs-border);' : 'color:var(--rs-text-3);'"
                                            x-text="fmt"></button>
                                </template>
                            </div>
                        </div>
                        <div class="p-3 font-mono text-[12.5px] leading-relaxed overflow-auto flex-1 max-h-[260px]"
                             style="background:var(--rs-canvas);color:var(--rs-text);">
                            <template x-if="proxyResFormat === 'hex'">
                                <pre class="m-0 whitespace-pre-wrap break-all text-[12px]" x-text="toHexDump(selectedProxyItem()?.response_raw || '')"></pre>
                            </template>
                            <template x-if="proxyResFormat !== 'hex'">
                                <div class="space-y-0.5">
                                    <template x-for="(line, li) in splitLines(formatBodyIfPretty(selectedProxyItem()?.response_raw || '', proxyResFormat === 'pretty'))" :key="'prsl-'+li">
                                        <div class="flex gap-3">
                                            <span class="w-6 text-right select-none shrink-0" style="color:var(--rs-text-disabled)" x-text="li + 1"></span>
                                            <span class="break-all" x-text="line"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sub-tab: Intercept --}}
            <div x-show="activeBurpSubTab.proxy === 'intercept'" class="p-4 space-y-3 flex-1 flex flex-col">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="burp.intercept.enabled = !burp.intercept.enabled"
                            class="px-3 py-1.5 rounded text-xs font-semibold cursor-pointer border"
                            :style="burp.intercept?.enabled ? 'background:rgba(231,87,25,0.16);color:#E75719;border-color:rgba(231,87,25,0.4);' : 'background:var(--rs-surface-2);color:var(--rs-text-2);border-color:var(--rs-border);'"
                            x-text="burp.intercept?.enabled ? 'Intercept is on (Simulasi)' : 'Intercept is off'"></button>
                    <button type="button" @click="sendRawToRepeater(burp.intercept?.request_raw)"
                            class="px-3 py-1.5 rounded text-xs font-medium cursor-pointer border"
                            style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">
                        Send to Repeater
                    </button>
                    <span class="text-xs" style="color:var(--rs-text-3)" x-text="burp.intercept?.status_label"></span>
                </div>
                <textarea x-model="burp.intercept.request_raw"
                          rows="10"
                          class="rs-input font-mono text-[12.5px] leading-relaxed w-full flex-1"
                          style="background:var(--rs-canvas);"></textarea>
            </div>

            {{-- Sub-tab: WebSockets history --}}
            <div x-show="activeBurpSubTab.proxy === 'websockets'" class="p-6 text-center text-xs" style="color:var(--rs-text-3)">
                Tidak ada frame WebSocket aktif pada skenario ini — seluruh pertukaran data target berlangsung melalui transaksi HTTP/HTTPS (lihat sub-tab HTTP history).
            </div>

            {{-- Sub-tab: Match and replace --}}
            <div x-show="activeBurpSubTab.proxy === 'match_replace'" class="p-4">
                <div class="overflow-x-auto rounded-lg border" style="border-color:var(--rs-border);">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr style="background:var(--rs-surface-2);color:var(--rs-text-3);border-bottom:1px solid var(--rs-border);">
                                <th class="py-2 px-3">Aktif</th>
                                <th class="py-2 px-3">Tipe</th>
                                <th class="py-2 px-3">Match</th>
                                <th class="py-2 px-3">Replace</th>
                                <th class="py-2 px-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(mr, i) in (burp.match_replace || [])" :key="i">
                                <tr style="color:var(--rs-text)">
                                    <td class="py-2 px-3"><span style="color:var(--rs-success)">✓</span></td>
                                    <td class="py-2 px-3" x-text="mr.type"></td>
                                    <td class="py-2 px-3 font-mono" x-text="mr.match"></td>
                                    <td class="py-2 px-3 font-mono" x-text="mr.replace"></td>
                                    <td class="py-2 px-3" style="color:var(--rs-text-2)" x-text="mr.comment"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Sub-tab: Proxy settings --}}
            <div x-show="activeBurpSubTab.proxy === 'settings'" class="p-4 text-xs space-y-2" style="color:var(--rs-text-2)">
                <div class="p-3 rounded-lg border" style="background:var(--rs-surface-2);border-color:var(--rs-border);">
                    <strong>Listener Simulasi RedSim:</strong> Terisolasi penuh di browser (127.0.0.1:8080 virtual) · Tidak menyadap trafik jaringan lokal maupun mengirim serangan ke server asli.
                </div>
            </div>
        </div>

        {{-- ──────────────────── TAB 3: INTRUDER ──────────────────── --}}
        <div x-show="activeBurpTab === 'intruder'" class="flex-1 flex flex-col">
            <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2 text-xs"
                 style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold" style="color:var(--rs-text)" x-text="burp.intruder?.attack_name || 'Intruder Results'"></span>
                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold"
                          :style="(burp.intruder?.cases?.length || 0) > 0 ? 'background:var(--rs-success-bg);color:var(--rs-success);border:1px solid var(--rs-success-border);' : 'background:var(--rs-surface-1);color:var(--rs-text-3);border:1px solid var(--rs-border);'"
                          x-text="burp.intruder?.status || 'Siap'"></span>
                    <span class="text-[11px] font-mono" style="color:var(--rs-text-3)" x-text="(burp.intruder?.cases?.length || 0) + ' recorded cases'"></span>
                </div>
                <span class="text-[11px] font-mono" style="color:var(--rs-text-3)" x-text="burp.intruder?.target_url"></span>
            </div>

            <template x-if="(burp.intruder?.cases?.length || 0) === 0">
                <div class="p-10 text-center space-y-2">
                    <p class="text-sm font-medium" style="color:var(--rs-text-2)">Belum ada daftar payload Intruder yang dihasilkan.</p>
                    <p class="text-xs" style="color:var(--rs-text-3)">Jalankan <strong>Tahap 3 (Eksploitasi / Uji Payload)</strong> untuk mengisi tabel pengujian payload otomatis di sini.</p>
                </div>
            </template>

            <template x-if="(burp.intruder?.cases?.length || 0) > 0">
                <div class="flex-1 flex flex-col">
                    <div class="overflow-x-auto border-b max-h-[210px]" style="border-color:var(--rs-border-subtle);">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr style="background:var(--rs-surface-2);color:var(--rs-text-3);border-bottom:1px solid var(--rs-border-subtle);">
                                    <th class="py-1.5 px-3 font-medium">#</th>
                                    <th class="py-1.5 px-3 font-medium">Payload / Sample value</th>
                                    <th class="py-1.5 px-3 font-medium">Status</th>
                                    <th class="py-1.5 px-3 font-medium">Length</th>
                                    <th class="py-1.5 px-3 font-medium">Response time</th>
                                    <th class="py-1.5 px-3 font-medium">Observation</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(c, idx) in burp.intruder.cases" :key="'int-'+idx">
                                    <tr @click="selectedIntruderIdx = idx"
                                        class="cursor-pointer border-b"
                                        :style="selectedIntruderIdx === idx ? 'background:rgba(231,87,25,0.12);' : ''"
                                        style="border-color:var(--rs-border-subtle);color:var(--rs-text);">
                                        <td class="py-1.5 px-3 font-mono rs-tabular" x-text="c.idx"></td>
                                        <td class="py-1.5 px-3 font-mono font-medium max-w-[260px] truncate" x-text="c.payload"></td>
                                        <td class="py-1.5 px-3"><span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :style="statusChipStyle(c.status)" x-text="c.status"></span></td>
                                        <td class="py-1.5 px-3 font-mono rs-tabular" x-text="c.length"></td>
                                        <td class="py-1.5 px-3 font-mono rs-tabular" x-text="c.duration_ms + ' ms'"></td>
                                        <td class="py-1.5 px-3" style="color:var(--rs-text-2)" x-text="c.observation"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2 text-xs"
                         style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-bold" style="color:var(--rs-text-3)" x-text="'Result #' + (selectedIntruderCase()?.idx ?? 0)"></span>
                            <span class="font-mono font-semibold truncate" style="color:var(--rs-text)" x-text="selectedIntruderCase()?.payload"></span>
                            <span class="px-2 py-0.5 rounded text-[10.5px] font-mono" :style="statusChipStyle(selectedIntruderCase()?.status)" x-text="selectedIntruderCase()?.status"></span>
                        </div>
                        <span class="font-mono text-[11px]" style="color:var(--rs-text-3)" x-text="(selectedIntruderCase()?.duration_ms || 0) + ' ms · ' + (selectedIntruderCase()?.length || 0) + ' bytes'"></span>
                    </div>

                    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x" style="border-color:var(--rs-border-subtle);">
                        <div class="lg:col-span-5 flex flex-col min-w-0">
                            <div class="px-3 py-1.5 border-b text-xs font-semibold" style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text);">Request</div>
                            <pre class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[240px] m-0" style="background:var(--rs-canvas);color:var(--rs-text);" x-text="selectedIntruderCase()?.request_raw"></pre>
                        </div>
                        <div class="lg:col-span-4 flex flex-col min-w-0">
                            <div class="px-3 py-1.5 border-b text-xs font-semibold" style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text);">Response</div>
                            <pre class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[240px] m-0" style="background:var(--rs-canvas);color:var(--rs-text-2);" x-text="selectedIntruderCase()?.response_raw"></pre>
                        </div>
                        <div class="lg:col-span-3 p-3 space-y-2.5 text-xs" style="background:var(--rs-surface-2);">
                            <div class="font-semibold pb-1.5 border-b" style="border-color:var(--rs-border-subtle);color:var(--rs-text)">Result details</div>
                            <div class="flex justify-between gap-2"><span style="color:var(--rs-text-3)">Payload</span><span class="font-mono text-right break-all" style="color:var(--rs-text)" x-text="selectedIntruderCase()?.payload"></span></div>
                            <div class="flex justify-between gap-2"><span style="color:var(--rs-text-3)">HTTP status</span><span class="font-mono" style="color:var(--rs-text)" x-text="selectedIntruderCase()?.status"></span></div>
                            <div class="flex justify-between gap-2"><span style="color:var(--rs-text-3)">Response time</span><span class="font-mono" style="color:var(--rs-text)" x-text="(selectedIntruderCase()?.duration_ms || 0) + ' ms'"></span></div>
                            <div class="flex justify-between gap-2"><span style="color:var(--rs-text-3)">Length</span><span class="font-mono" style="color:var(--rs-text)" x-text="(selectedIntruderCase()?.length || 0) + ' bytes'"></span></div>
                            <div class="pt-2 border-t text-[11.5px]" style="border-color:var(--rs-border-subtle);color:var(--rs-text-2);" x-text="selectedIntruderCase()?.observation"></div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- ──────────────────── TAB 4: REPEATER (INTERACTIVE SEND) ──────────────────── --}}
        <div x-show="activeBurpTab === 'repeater'" class="flex-1 flex flex-col">
            {{-- Repeater Tabs + + button --}}
            <div class="px-3 pt-1.5 border-b flex items-center gap-1 overflow-x-auto"
                 style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                <template x-for="(rt, idx) in (burp.repeater_tabs || [])" :key="'rt-'+idx">
                    <button type="button"
                            @click="activeRepeaterIdx = idx"
                            class="px-3 py-1.5 text-xs rounded-t-md border-t border-l border-r shrink-0 cursor-pointer"
                            :style="activeRepeaterIdx === idx
                                ? 'background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text);font-weight:600;'
                                : 'background:transparent;border-color:transparent;color:var(--rs-text-3);'"
                            x-text="rt.title"></button>
                </template>
                <button type="button" @click="addRepeaterTab()"
                        class="px-2.5 py-1 text-xs rounded hover:bg-[var(--rs-surface-3)] cursor-pointer"
                        style="color:var(--rs-text-2)" title="Tambah tab Repeater">+</button>
            </div>

            {{-- Action bar: Send | Target --}}
            <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2"
                 style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="sendRepeaterRequest()"
                            :disabled="isRepeaterSending"
                            class="px-4 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 cursor-pointer transition-opacity"
                            style="background:#E75719;color:#ffffff;min-height:34px;"
                            :style="isRepeaterSending ? 'opacity:0.65;background:#E75719;color:#ffffff;min-height:34px;' : 'background:#E75719;color:#ffffff;min-height:34px;'">
                        <svg x-show="isRepeaterSending" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="isRepeaterSending ? 'Mengirim (AI)...' : 'Send (Simulasi)'">Send (Simulasi)</span>
                    </button>
                    <button type="button" @click="sendHttpToComparer(currentRepeaterAsEntry(), 'b')"
                            class="px-2.5 py-1.5 rounded text-xs border cursor-pointer"
                            style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2);">
                        Send to Comparer B
                    </button>
                    <button type="button" @click="saveHttpToOrganizer(currentRepeaterAsEntry())"
                            class="px-2.5 py-1.5 rounded text-xs border cursor-pointer"
                            style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text-2);">
                        Save to Organizer
                    </button>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <span style="color:var(--rs-text-3)">Target:</span>
                    <span class="px-2.5 py-1 rounded border font-mono text-[11.5px]"
                          style="background:var(--rs-surface-1);border-color:var(--rs-border);color:var(--rs-text);"
                          x-text="activeRepeater()?.target_host || (burp.host + ':' + burp.port)"></span>
                </div>
            </div>

            {{-- 3-Column Split: Request | Response | Inspector --}}
            <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x min-h-[380px]"
                 style="border-color:var(--rs-border-subtle);">
                {{-- Request Editor --}}
                <div class="lg:col-span-5 flex flex-col min-w-0">
                    <div class="px-3 py-1.5 border-b flex items-center justify-between gap-2"
                         style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                        <span class="text-xs font-semibold" style="color:var(--rs-text)">Request (Dapat Diedit)</span>
                        <div class="flex items-center gap-1">
                            <template x-for="fmt in ['pretty','raw','hex']" :key="'rpreq-'+fmt">
                                <button type="button" @click="repeaterReqFormat = fmt"
                                        class="px-2 py-0.5 rounded text-[11px] uppercase cursor-pointer"
                                        :style="repeaterReqFormat === fmt ? 'background:var(--rs-surface-1);color:var(--rs-text);font-weight:600;border:1px solid var(--rs-border);' : 'color:var(--rs-text-3);'"
                                        x-text="fmt"></button>
                            </template>
                        </div>
                    </div>
                    <div class="flex-1 flex flex-col" style="background:var(--rs-canvas);">
                        <template x-if="repeaterReqFormat !== 'hex' && activeRepeater()">
                            <textarea x-model="activeRepeater().request_raw"
                                      spellcheck="false"
                                      class="w-full h-full min-h-[300px] p-3 font-mono text-[12.5px] leading-relaxed bg-transparent border-0 outline-none resize-y"
                                      style="color:var(--rs-text);"></textarea>
                        </template>
                        <template x-if="repeaterReqFormat === 'hex'">
                            <pre class="p-3 font-mono text-[12px] overflow-auto flex-1 m-0" style="color:var(--rs-text-2)" x-text="toHexDump(activeRepeater()?.request_raw || '')"></pre>
                        </template>
                    </div>
                    <div class="px-3 py-1.5 border-t text-[11px] flex items-center justify-between"
                         style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text-3);">
                        <span>Edit header/parameter lalu klik Send (Simulasi)</span>
                        <span class="font-mono" x-text="(activeRepeater()?.request_raw || '').length + ' chars'"></span>
                    </div>
                </div>

                {{-- Response Viewer --}}
                <div class="lg:col-span-4 flex flex-col min-w-0">
                    <div class="px-3 py-1.5 border-b flex items-center justify-between gap-2"
                         style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-xs font-semibold" style="color:var(--rs-text)">Response</span>
                            <span class="text-[11px] font-mono truncate" style="color:var(--rs-text-3)"
                                  x-text="(activeRepeater()?.duration_ms || 92) + ' ms · ' + (activeRepeater()?.bytes || 0) + ' bytes'"></span>
                        </div>
                        <div class="flex items-center gap-1">
                            <template x-for="fmt in ['pretty','raw','hex']" :key="'rpres-'+fmt">
                                <button type="button" @click="repeaterResFormat = fmt"
                                        class="px-2 py-0.5 rounded text-[11px] uppercase cursor-pointer"
                                        :style="repeaterResFormat === fmt ? 'background:var(--rs-surface-1);color:var(--rs-text);font-weight:600;border:1px solid var(--rs-border);' : 'color:var(--rs-text-3);'"
                                        x-text="fmt"></button>
                            </template>
                        </div>
                    </div>
                    <div class="p-3 font-mono text-[12.5px] leading-relaxed overflow-auto flex-1 max-h-[340px]"
                         style="background:var(--rs-canvas);color:var(--rs-text-2);">
                        <template x-if="repeaterResFormat === 'hex'">
                            <pre class="m-0 whitespace-pre-wrap break-all text-[12px]" x-text="toHexDump(activeRepeater()?.response_raw || '')"></pre>
                        </template>
                        <template x-if="repeaterResFormat !== 'hex'">
                            <div class="space-y-0.5">
                                <template x-for="(line, li) in splitLines(formatBodyIfPretty(activeRepeater()?.response_raw || '', repeaterResFormat === 'pretty'))" :key="'rprsl-'+li">
                                    <div class="flex gap-3">
                                        <span class="w-6 text-right select-none shrink-0" style="color:var(--rs-text-disabled)" x-text="li + 1"></span>
                                        <span class="break-all" x-text="line"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                    <div x-show="activeRepeater()?.note" class="px-3 py-1.5 border-t text-[11.5px]"
                         style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text-2);"
                         x-text="activeRepeater()?.note"></div>
                </div>

                {{-- Inspector Panel --}}
                <div class="lg:col-span-3 p-3 space-y-2.5 text-xs overflow-y-auto max-h-[410px]"
                     style="background:var(--rs-surface-2);">
                    <div class="flex items-center justify-between pb-1.5 border-b" style="border-color:var(--rs-border-subtle);">
                        <span class="font-semibold" style="color:var(--rs-text)">Inspector</span>
                        <span class="px-2 py-0.5 rounded font-mono text-[10.5px]" :style="statusChipStyle(parseStatusCode(activeRepeater()?.status_text))"
                              x-text="activeRepeater()?.status_text || '200 OK'"></span>
                    </div>

                    <div class="space-y-1.5">
                        <div class="font-semibold text-[11px]" style="color:var(--rs-text-2)">▾ Request attributes</div>
                        <div class="rounded border p-2 space-y-1 text-[11.5px]" style="background:var(--rs-surface-1);border-color:var(--rs-border-subtle);">
                            <div class="flex justify-between"><span style="color:var(--rs-text-3)">Method</span><span class="font-mono font-semibold" style="color:var(--rs-text)" x-text="inspectRepeater().method"></span></div>
                            <div class="flex justify-between"><span style="color:var(--rs-text-3)">Protocol</span><span class="font-mono" style="color:var(--rs-text)" x-text="inspectRepeater().protocol"></span></div>
                            <div class="flex justify-between gap-2"><span style="color:var(--rs-text-3)">Path</span><span class="font-mono truncate" style="color:var(--rs-text)" x-text="inspectRepeater().path"></span></div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-[11px] font-semibold" style="color:var(--rs-text-2)">
                            <span>▾ Query parameters</span>
                            <span class="font-mono" x-text="inspectRepeater().params.length"></span>
                        </div>
                        <div class="rounded border p-2 space-y-1 text-[11px] font-mono" style="background:var(--rs-surface-1);border-color:var(--rs-border-subtle);">
                            <template x-if="inspectRepeater().params.length === 0">
                                <span style="color:var(--rs-text-3)">Tidak ada parameter query</span>
                            </template>
                            <template x-for="(p, pi) in inspectRepeater().params" :key="'qp-'+pi">
                                <div class="flex justify-between gap-2 break-all">
                                    <span style="color:var(--rs-info)" x-text="p.k"></span>
                                    <span style="color:var(--rs-text)" x-text="p.v"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-[11px] font-semibold" style="color:var(--rs-text-2)">
                            <span>▾ Request headers</span>
                            <span class="font-mono" x-text="inspectRepeater().reqHeaders.length"></span>
                        </div>
                        <div class="rounded border p-2 space-y-1 text-[11px] font-mono max-h-[120px] overflow-y-auto"
                             style="background:var(--rs-surface-1);border-color:var(--rs-border-subtle);">
                            <template x-for="(h, hi) in inspectRepeater().reqHeaders" :key="'rh-'+hi">
                                <div class="truncate" style="color:var(--rs-text-2)" x-text="h"></div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ──────────────────── TAB 5: DECODER (100% LIVE JS) ──────────────────── --}}
        <div x-show="activeBurpTab === 'decoder'" class="flex-1 flex flex-col p-4 space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold" style="color:var(--rs-text)">Decoder / Encoder Utilitas</span>
                    <span class="px-2 py-0.5 rounded text-[11px] font-mono"
                          style="background:var(--rs-info-bg);color:var(--rs-info);border:1px solid var(--rs-info-border);"
                          x-text="burp.decoder?.encoding_hint || 'AUTO'"></span>
                </div>
                <button type="button" @click="decoderReset()"
                        class="px-3 py-1 rounded border text-xs cursor-pointer"
                        style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text-2);">
                    Reset
                </button>
            </div>

            {{-- Input Box + Buttons --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
                <div class="lg:col-span-9 rounded-lg border flex flex-col overflow-hidden" style="border-color:var(--rs-border);background:var(--rs-canvas);">
                    <div class="px-3 py-1.5 border-b flex items-center justify-between text-xs"
                         style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                        <span class="font-semibold" style="color:var(--rs-text)">Input</span>
                        <div class="flex gap-1">
                            <button type="button" @click="decoderInMode = 'text'" class="px-2 py-0.5 rounded text-[11px] cursor-pointer" :style="decoderInMode==='text' ? 'background:var(--rs-surface-1);color:var(--rs-text);font-weight:600;' : 'color:var(--rs-text-3);'">Text</button>
                            <button type="button" @click="decoderInMode = 'hex'" class="px-2 py-0.5 rounded text-[11px] cursor-pointer" :style="decoderInMode==='hex' ? 'background:var(--rs-surface-1);color:var(--rs-text);font-weight:600;' : 'color:var(--rs-text-3);'">Hex</button>
                        </div>
                    </div>
                    <template x-if="decoderInMode === 'text'">
                        <textarea x-model="burp.decoder.input" rows="5"
                                  class="w-full p-3 font-mono text-[13px] bg-transparent border-0 outline-none resize-y"
                                  style="color:var(--rs-text);"
                                  placeholder="Tempel Base64, URL-encoded string, JWT, HTML entities, atau hex..."></textarea>
                    </template>
                    <template x-if="decoderInMode === 'hex'">
                        <pre class="p-3 font-mono text-[12px] m-0 overflow-auto max-h-[150px]" style="color:var(--rs-text-2)" x-text="toHexDump(burp.decoder?.input || '')"></pre>
                    </template>
                    <div class="px-3 py-1 border-t text-[11px] flex justify-between" style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text-3);">
                        <span x-text="(burp.decoder?.input || '').length + ' characters'"></span>
                        <span x-text="burp.decoder?.note || ''"></span>
                    </div>
                </div>

                <div class="lg:col-span-3 flex flex-col gap-1.5 text-xs">
                    <button type="button" @click="decoderSmart()" class="px-3 py-2 rounded font-semibold cursor-pointer text-left" style="background:#E75719;color:#fff;">✨ Smart decode</button>
                    <div class="grid grid-cols-2 gap-1.5">
                        <button type="button" @click="decoderRun('b64_dec')" class="px-2 py-1.5 rounded border text-left cursor-pointer" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">Decode Base64</button>
                        <button type="button" @click="decoderRun('b64_enc')" class="px-2 py-1.5 rounded border text-left cursor-pointer" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">Encode Base64</button>
                        <button type="button" @click="decoderRun('url_dec')" class="px-2 py-1.5 rounded border text-left cursor-pointer" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">Decode URL</button>
                        <button type="button" @click="decoderRun('url_enc')" class="px-2 py-1.5 rounded border text-left cursor-pointer" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">Encode URL</button>
                        <button type="button" @click="decoderRun('hex_dec')" class="px-2 py-1.5 rounded border text-left cursor-pointer" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">Decode Hex</button>
                        <button type="button" @click="decoderRun('hex_enc')" class="px-2 py-1.5 rounded border text-left cursor-pointer" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">Encode Hex</button>
                        <button type="button" @click="decoderRun('html_dec')" class="px-2 py-1.5 rounded border text-left cursor-pointer" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">Decode HTML</button>
                        <button type="button" @click="decoderHashSha256()" class="px-2 py-1.5 rounded border text-left cursor-pointer" style="background:var(--rs-surface-2);border-color:var(--rs-border);color:var(--rs-text);">SHA-256 Hash</button>
                    </div>
                </div>
            </div>

            {{-- Output Box --}}
            <div class="rounded-lg border flex flex-col overflow-hidden" style="border-color:var(--rs-border);background:var(--rs-canvas);">
                <div class="px-3 py-1.5 border-b flex items-center justify-between text-xs"
                     style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold" style="color:var(--rs-text)">Output</span>
                        <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold" style="background:var(--rs-success-bg);color:var(--rs-success);" x-text="decoderActionLabel">DECODED</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="burp.decoder.input = burp.decoder.decoded" class="text-[11px] underline cursor-pointer" style="color:var(--rs-text-2)">Naikkan ke Input</button>
                        <button type="button" @click="decoderOutMode = 'text'" class="px-2 py-0.5 rounded text-[11px] cursor-pointer" :style="decoderOutMode==='text' ? 'background:var(--rs-surface-1);color:var(--rs-text);font-weight:600;' : 'color:var(--rs-text-3);'">Text</button>
                        <button type="button" @click="decoderOutMode = 'hex'" class="px-2 py-0.5 rounded text-[11px] cursor-pointer" :style="decoderOutMode==='hex' ? 'background:var(--rs-surface-1);color:var(--rs-text);font-weight:600;' : 'color:var(--rs-text-3);'">Hex</button>
                    </div>
                </div>
                <pre class="p-3 font-mono text-[13px] leading-relaxed overflow-auto max-h-[190px] m-0 whitespace-pre-wrap break-all"
                     style="color:var(--rs-success);"
                     x-text="decoderOutMode === 'hex' ? toHexDump(burp.decoder?.decoded || '') : (burp.decoder?.decoded || '')"></pre>
            </div>
        </div>

        {{-- ──────────────────── TAB 6: COMPARER (100% LIVE DIFF) ──────────────────── --}}
        <div x-show="activeBurpTab === 'comparer'" class="flex-1 flex flex-col">
            <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2 text-xs"
                 style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                <div class="flex items-center gap-2">
                    <span class="font-semibold" style="color:var(--rs-text)">Compare responses</span>
                    <button type="button" @click="comparerMode = 'words'" class="px-2.5 py-1 rounded text-[11px] cursor-pointer"
                            :style="comparerMode === 'words' ? 'background:#E75719;color:#fff;font-weight:600;' : 'background:var(--rs-surface-1);color:var(--rs-text-2);border:1px solid var(--rs-border);'">Words</button>
                    <button type="button" @click="comparerMode = 'bytes'" class="px-2.5 py-1 rounded text-[11px] cursor-pointer"
                            :style="comparerMode === 'bytes' ? 'background:#E75719;color:#fff;font-weight:600;' : 'background:var(--rs-surface-1);color:var(--rs-text-2);border:1px solid var(--rs-border);'">Bytes (Hex)</button>
                </div>
                <div class="flex items-center gap-3 text-[11.5px]">
                    <span class="font-mono font-semibold" style="color:var(--rs-text)" x-text="computeDiffStats().changed + ' baris berbeda'"></span>
                    <span class="px-2 py-0.5 rounded" style="background:var(--rs-danger-bg);color:var(--rs-danger);">− Baseline A</span>
                    <span class="px-2 py-0.5 rounded" style="background:var(--rs-success-bg);color:var(--rs-success);">+ Uji B</span>
                </div>
            </div>

            {{-- Metadata Table --}}
            <div class="overflow-x-auto border-b" style="border-color:var(--rs-border-subtle);">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr style="background:var(--rs-surface-2);color:var(--rs-text-3);border-bottom:1px solid var(--rs-border-subtle);">
                            <th class="py-1.5 px-3">Item</th>
                            <th class="py-1.5 px-3">Sumber</th>
                            <th class="py-1.5 px-3">Deskripsi</th>
                            <th class="py-1.5 px-3">Ukuran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b" style="border-color:var(--rs-border-subtle);color:var(--rs-text);">
                            <td class="py-1.5 px-3 font-mono font-bold">A</td>
                            <td class="py-1.5 px-3 font-mono" x-text="burp.comparer?.pair_a?.source || 'Proxy'"></td>
                            <td class="py-1.5 px-3" x-text="burp.comparer?.pair_a?.description || 'Baseline'"></td>
                            <td class="py-1.5 px-3 font-mono" x-text="(burp.comparer?.pair_a?.raw || '').length + ' bytes'"></td>
                        </tr>
                        <tr style="color:var(--rs-text);">
                            <td class="py-1.5 px-3 font-mono font-bold">B</td>
                            <td class="py-1.5 px-3 font-mono" x-text="burp.comparer?.pair_b?.source || 'Repeater'"></td>
                            <td class="py-1.5 px-3" x-text="burp.comparer?.pair_b?.description || 'Follow-up'"></td>
                            <td class="py-1.5 px-3 font-mono" x-text="(burp.comparer?.pair_b?.raw || '').length + ' bytes'"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Side by Side Diff --}}
            <div class="flex-1 grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x" style="border-color:var(--rs-border-subtle);">
                <div class="flex flex-col min-w-0">
                    <div class="px-3 py-1.5 border-b text-xs font-semibold flex justify-between" style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text);">
                        <span x-text="burp.comparer?.pair_a?.label || 'A · Baseline'"></span>
                        <span class="font-mono" style="color:var(--rs-text-3)" x-text="burp.comparer?.pair_a?.source"></span>
                    </div>
                    <div class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[290px]" style="background:var(--rs-canvas);">
                        <template x-for="(row, di) in computeComparerRows()" :key="'cmpa-'+di">
                            <div class="flex gap-2 px-1.5 py-0.5 rounded-sm"
                                 :style="row.diff ? 'background:var(--rs-danger-bg);color:var(--rs-danger);' : 'color:var(--rs-text-2);'">
                                <span class="w-6 text-right select-none shrink-0" style="color:var(--rs-text-disabled)" x-text="di + 1"></span>
                                <span class="w-3 shrink-0 font-bold" x-text="row.diff ? '−' : ' '"></span>
                                <span class="break-all" x-text="row.a"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="flex flex-col min-w-0">
                    <div class="px-3 py-1.5 border-b text-xs font-semibold flex justify-between" style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text);">
                        <span x-text="burp.comparer?.pair_b?.label || 'B · Follow-up'"></span>
                        <span class="font-mono" style="color:var(--rs-text-3)" x-text="burp.comparer?.pair_b?.source"></span>
                    </div>
                    <div class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[290px]" style="background:var(--rs-canvas);">
                        <template x-for="(row, di) in computeComparerRows()" :key="'cmpb-'+di">
                            <div class="flex gap-2 px-1.5 py-0.5 rounded-sm"
                                 :style="row.diff ? 'background:var(--rs-success-bg);color:var(--rs-success);' : 'color:var(--rs-text-2);'">
                                <span class="w-6 text-right select-none shrink-0" style="color:var(--rs-text-disabled)" x-text="di + 1"></span>
                                <span class="w-3 shrink-0 font-bold" x-text="row.diff ? '+' : ' '"></span>
                                <span class="break-all" x-text="row.b"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- ──────────────────── TAB 7: LOGGER ──────────────────── --}}
        <div x-show="activeBurpTab === 'logger'" class="flex-1 flex flex-col">
            <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2 text-xs"
                 style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                <div class="flex flex-wrap items-center gap-2">
                    <select x-model="loggerToolFilter" class="rs-input text-xs py-1 px-2" style="min-height:32px;font-size:12px;">
                        <option value="all">All tools</option>
                        <option value="Proxy">Proxy</option>
                        <option value="Repeater">Repeater</option>
                        <option value="Intruder">Intruder</option>
                    </select>
                    <span class="text-[11px]" style="color:var(--rs-text-3)" x-text="'Showing ' + filteredLogger().length + ' entries'"></span>
                </div>
                <input type="text" x-model="burpSearch.logger"
                       placeholder="Cari URL atau catatan di HTTP log..."
                       class="rs-input text-xs py-1 px-2.5 w-full sm:w-64"
                       style="min-height:32px;font-size:12px;">
            </div>

            <div class="overflow-x-auto border-b max-h-[210px]" style="border-color:var(--rs-border-subtle);">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr style="background:var(--rs-surface-2);color:var(--rs-text-3);border-bottom:1px solid var(--rs-border-subtle);">
                            <th class="py-1.5 px-3">#</th>
                            <th class="py-1.5 px-3">Time</th>
                            <th class="py-1.5 px-3">Tool</th>
                            <th class="py-1.5 px-3">Host</th>
                            <th class="py-1.5 px-3">Method</th>
                            <th class="py-1.5 px-3">URL</th>
                            <th class="py-1.5 px-3">Status</th>
                            <th class="py-1.5 px-3">Length</th>
                            <th class="py-1.5 px-3">Duration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(lg, idx) in filteredLogger()" :key="'lg-'+idx">
                            <tr @click="selectedLoggerIdx = idx" class="cursor-pointer border-b"
                                :style="selectedLoggerIdx === idx ? 'background:rgba(231,87,25,0.12);' : ''"
                                style="border-color:var(--rs-border-subtle);color:var(--rs-text);">
                                <td class="py-1.5 px-3 font-mono rs-tabular" x-text="lg.id"></td>
                                <td class="py-1.5 px-3 font-mono" style="color:var(--rs-text-3)" x-text="lg.time"></td>
                                <td class="py-1.5 px-3 font-semibold" x-text="lg.tool"></td>
                                <td class="py-1.5 px-3 font-mono" x-text="lg.host"></td>
                                <td class="py-1.5 px-3 font-mono font-semibold" x-text="lg.method"></td>
                                <td class="py-1.5 px-3 font-mono max-w-[230px] truncate" x-text="lg.url"></td>
                                <td class="py-1.5 px-3"><span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :style="statusChipStyle(lg.status)" x-text="lg.status"></span></td>
                                <td class="py-1.5 px-3 font-mono rs-tabular" x-text="lg.length"></td>
                                <td class="py-1.5 px-3 font-mono rs-tabular" x-text="(lg.duration_ms || 95) + ' ms'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex-1 grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x" style="border-color:var(--rs-border-subtle);">
                <div class="flex flex-col min-w-0">
                    <div class="px-3 py-1.5 border-b text-xs font-semibold" style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text);">Request</div>
                    <pre class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[220px] m-0" style="background:var(--rs-canvas);color:var(--rs-text);" x-text="selectedLoggerEntry()?.request_raw"></pre>
                </div>
                <div class="flex flex-col min-w-0">
                    <div class="px-3 py-1.5 border-b text-xs font-semibold" style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text);">Response</div>
                    <pre class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[220px] m-0" style="background:var(--rs-canvas);color:var(--rs-text-2);" x-text="selectedLoggerEntry()?.response_raw"></pre>
                </div>
            </div>
        </div>

        {{-- ──────────────────── TAB 8: ORGANIZER ──────────────────── --}}
        <div x-show="activeBurpTab === 'organizer'" class="flex-1 flex flex-col">
            <div class="px-3.5 py-2 border-b flex flex-wrap items-center justify-between gap-2 text-xs"
                 style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);">
                <span class="font-semibold" style="color:var(--rs-text)" x-text="(burp.organizer || []).length + ' saved evidence items'"></span>
                <span class="text-[11px]" style="color:var(--rs-text-3)">Simpan bukti HTTP dari Proxy / Repeater untuk audit &amp; catatan</span>
            </div>

            <div class="overflow-x-auto border-b max-h-[200px]" style="border-color:var(--rs-border-subtle);">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr style="background:var(--rs-surface-2);color:var(--rs-text-3);border-bottom:1px solid var(--rs-border-subtle);">
                            <th class="py-1.5 px-3">#</th>
                            <th class="py-1.5 px-3">Source</th>
                            <th class="py-1.5 px-3">Method</th>
                            <th class="py-1.5 px-3">URL</th>
                            <th class="py-1.5 px-3">Status</th>
                            <th class="py-1.5 px-3">Review</th>
                            <th class="py-1.5 px-3">Comment</th>
                            <th class="py-1.5 px-3">Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(org, idx) in (burp.organizer || [])" :key="'org-'+idx">
                            <tr @click="selectedOrganizerIdx = idx" class="cursor-pointer border-b"
                                :style="selectedOrganizerIdx === idx ? 'background:rgba(231,87,25,0.12);' : ''"
                                style="border-color:var(--rs-border-subtle);color:var(--rs-text);">
                                <td class="py-1.5 px-3 font-mono rs-tabular" x-text="org.id"></td>
                                <td class="py-1.5 px-3" x-text="org.source"></td>
                                <td class="py-1.5 px-3 font-mono font-semibold" x-text="org.method"></td>
                                <td class="py-1.5 px-3 font-mono max-w-[210px] truncate" x-text="org.url"></td>
                                <td class="py-1.5 px-3"><span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :style="statusChipStyle(org.status)" x-text="org.status"></span></td>
                                <td class="py-1.5 px-3"><span class="px-2 py-0.5 rounded text-[10.5px] font-semibold" style="background:var(--rs-info-bg);color:var(--rs-info);" x-text="org.review_status"></span></td>
                                <td class="py-1.5 px-3 max-w-[230px] truncate" style="color:var(--rs-text-2)" x-text="org.comment"></td>
                                <td class="py-1.5 px-3 font-mono" style="color:var(--rs-text-3)" x-text="org.time"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x" style="border-color:var(--rs-border-subtle);">
                <div class="lg:col-span-7 flex flex-col min-w-0">
                    <div class="px-3 py-1.5 border-b text-xs font-semibold" style="background:var(--rs-surface-2);border-color:var(--rs-border-subtle);color:var(--rs-text);">Response Bukti Tersimpan</div>
                    <pre class="p-3 font-mono text-[12px] leading-relaxed overflow-auto flex-1 max-h-[240px] m-0" style="background:var(--rs-canvas);color:var(--rs-text-2);" x-text="selectedOrganizerItem()?.response_raw"></pre>
                </div>
                <div class="lg:col-span-5 p-3.5 space-y-3 text-xs" style="background:var(--rs-surface-2);">
                    <div class="font-semibold pb-1.5 border-b flex justify-between" style="border-color:var(--rs-border-subtle);color:var(--rs-text);">
                        <span>Notes (Dapat Diedit)</span>
                        <span class="font-mono" style="color:var(--rs-text-3)" x-text="selectedOrganizerItem()?.time"></span>
                    </div>
                    <template x-if="selectedOrganizerItem()">
                        <div class="space-y-2.5">
                            <div>
                                <label class="block text-[11px] mb-1" style="color:var(--rs-text-3)">Status Tinjauan</label>
                                <select x-model="selectedOrganizerItem().review_status" class="rs-input text-xs w-full" style="min-height:36px;">
                                    <option value="Unreviewed">Unreviewed</option>
                                    <option value="Reviewed">Reviewed</option>
                                    <option value="Follow-up">Follow-up</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] mb-1" style="color:var(--rs-text-3)">Catatan Analis</label>
                                <textarea x-model="selectedOrganizerItem().note" rows="4" class="rs-input text-xs w-full leading-relaxed"></textarea>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

    </div>

    {{-- 5. Burp Bottom Status Bar --}}
    <div class="px-3.5 py-2 border-t flex flex-wrap items-center justify-between gap-2 text-[11.5px]"
         style="background:var(--rs-surface-3);border-color:var(--rs-border);color:var(--rs-text-3);">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full" style="background:var(--rs-success);"></span>
            <span style="color:var(--rs-text-2)">Simulasi Burp Suite Workbench siap — berbasis bukti pemindaian target</span>
        </div>
        <span class="font-mono" x-text="'Proyek: ' + (burp.host || targetHost) + ' · Lingkungan Terisolasi RedSim'"></span>
    </div>
</div>
