<?php

namespace Tests\Unit;

use App\Models\Scan;
use App\Models\Temuan;
use App\Services\CisaKevService;
use App\Services\CveTriageService;
use App\Services\GeminiService;
use App\Services\NvdApiService;
use App\Services\NVDPineconeService;
use App\Services\NVDRAGService;
use App\Services\ThreatHuntService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use ReflectionMethod;
use Tests\TestCase;

class ThreatHuntServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function makeStubNvdRag(array $lookupChunks = [], array $searchChunks = []): NVDRAGService
    {
        $pinecone = $this->createMock(NVDPineconeService::class);
        return new class($pinecone, $lookupChunks, $searchChunks) extends NVDRAGService {
            public function __construct(
                NVDPineconeService $pinecone,
                private array $lookupChunks,
                private array $searchChunks
            ) {
                parent::__construct($pinecone);
            }

            public function lookupCVEIds(array $cveIds): array
            {
                return ['konteks' => '', 'chunks' => $this->lookupChunks];
            }

            public function searchCVE(string $query, int $topK = 5, ?string $severity = null, array $techContext = []): array
            {
                return ['konteks' => '', 'chunks' => $this->searchChunks, 'total' => count($this->searchChunks)];
            }
        };
    }

    private function makeStubTriageService(?array $cvssEstimation = null): CveTriageService
    {
        $triage = $this->createMock(CveTriageService::class);
        $triage->method('estimateCvssWithAiAndRag')->willReturn($cvssEstimation ?? [
            'score'         => 6.1,
            'severity'      => 'MEDIUM',
            'severity_id'   => 'Sedang',
            'vector_string' => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N',
            'source'        => 'ai_rag_cvss',
            'source_label'  => 'Analisis AI + RAG · CVSS v3.1',
            'explanation'   => 'Estimasi vektor CVSS v3.1 berbasis AI + RAG.',
        ]);

        return $triage;
    }

    private function makeStubKevService(bool $isKev = false): CisaKevService
    {
        $kev = $this->createMock(CisaKevService::class);
        $kev->method('lookup')->willReturn([
            'is_kev'             => $isKev,
            'date_added'         => null,
            'due_date'           => null,
            'required_action'    => null,
            'ransomware_use'     => null,
            'vulnerability_name' => null,
            'vendor_project'     => null,
            'product'            => null,
            'source'             => 'none',
        ]);

        return $kev;
    }

    private function makeScanWithFindings(array $attrs, array $findingsData = []): Scan
    {
        $scan = new Scan();
        $scan->forceFill(array_merge([
            'id'                   => '00000000-0000-0000-0000-000000000001',
            'target'               => 'https://contoh-kampus.test',
            'status'               => 'selesai',
            'tech_stack'           => [],
            'data_mentah'          => [],
            'teknologi_terdeteksi' => [],
        ], $attrs));

        $findings = collect(array_map(function ($row) {
            $t = new Temuan();
            $t->forceFill($row);
            return $t;
        }, $findingsData));

        $scan->setRelation('temuan', $findings);
        return $scan;
    }

    public function test_explicit_new_cve_uses_live_nvd_api_and_ai_rag_cvss_fallback_when_awaiting_analysis(): void
    {
        Http::fake([
            'services.nvd.nist.gov/rest/json/cves/2.0*' => Http::response([
                'vulnerabilities' => [
                    [
                        'cve' => [
                            'id'           => 'CVE-2026-119977',
                            'published'    => '2026-12-03T10:15:00.000',
                            'lastModified' => '2026-12-03T10:15:00.000',
                            'vulnStatus'   => 'Awaiting Analysis',
                            'descriptions' => [
                                ['lang' => 'en', 'value' => 'Cross-site scripting vulnerability in WordPress FooPlugin before 2.1.0 allows remote attackers to inject arbitrary script.'],
                            ],
                            'metrics'      => [],
                            'weaknesses'   => [
                                ['description' => [['lang' => 'en', 'value' => 'CWE-79']]],
                            ],
                            'configurations' => [
                                [
                                    'nodes' => [
                                        [
                                            'cpeMatch' => [
                                                [
                                                    'vulnerable'          => true,
                                                    'criteria'            => 'cpe:2.3:a:foo_vendor:wordpress:*:*:*:*:*:*:*:*',
                                                    'versionEndExcluding' => '2.1.0',
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            'references'   => [
                                ['url' => 'https://example.com/advisory'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $triage = $this->makeStubTriageService([
            'score'         => 7.5,
            'severity'      => 'HIGH',
            'severity_id'   => 'Tinggi',
            'vector_string' => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N',
            'source'        => 'ai_rag_cvss',
            'source_label'  => 'Analisis AI + RAG · CVSS v3.1',
            'explanation'   => 'Dihitung via AI + RAG dan rumus FIRST CVSS v3.1.',
        ]);

        $service = new ThreatHuntService($this->makeStubNvdRag(), new NvdApiService(), $triage, null, $this->makeStubKevService());
        $method  = new ReflectionMethod(ThreatHuntService::class, 'resolveCveIntelligence');
        $method->setAccessible(true);

        $info = $method->invoke($service, 'cve-2026-119977');

        $this->assertSame('CVE-2026-119977', $info['cve_id']);
        $this->assertTrue($info['found']);
        $this->assertSame('nvd_api', $info['source']);
        $this->assertSame('HIGH', $info['severity']);
        $this->assertSame(7.5, $info['cvss']);
        $this->assertSame('ai_rag_cvss', $info['cvss_source']);
        $this->assertArrayNotHasKey('ml_prediction', $info);
        $this->assertContains('wordpress', $info['keywords']);
        $this->assertNotContains('cve', $info['keywords']);
        $this->assertNotContains('2026', $info['keywords']);
        $this->assertNotContains('119977', $info['keywords']);
    }

    public function test_explicit_cve_missing_in_nvd_never_returns_neighbor_cve_from_pinecone(): void
    {
        Http::fake([
            'services.nvd.nist.gov/rest/json/cves/2.0*' => Http::response([
                'vulnerabilities' => [],
            ], 200),
        ]);

        $wrongNeighborChunk = [
            'id'        => 'cve_2026_109618',
            'source_id' => 'CVE-2026-109618',
            'content'   => "CVE ID: CVE-2026-109618\nSeverity: CRITICAL\nDescription: PHP core vulnerability.",
            'metadata'  => ['severity' => 'CRITICAL', 'cvss_score' => 9.8, 'cwe_id' => 'CWE-94'],
            'sem_score' => 0.72,
        ];

        $service = new ThreatHuntService(
            $this->makeStubNvdRag(lookupChunks: [$wrongNeighborChunk], searchChunks: [$wrongNeighborChunk]),
            new NvdApiService(),
            $this->makeStubTriageService(),
            null,
            $this->makeStubKevService()
        );

        $resolve = new ReflectionMethod(ThreatHuntService::class, 'resolveCveIntelligence');
        $resolve->setAccessible(true);
        $info = $resolve->invoke($service, 'CVE-2026-119977');

        $this->assertSame('CVE-2026-119977', $info['cve_id']);
        $this->assertFalse($info['found']);
        $this->assertSame('not_found', $info['source']);
        $this->assertSame([], $info['keywords']);

        // Pastikan tidak memicu false positive pada scan yang punya kata 'CVE' / '2026' atau CVE lain
        $scan = $this->makeScanWithFindings(
            [
                'tech_stack'           => ['server' => 'nginx/1.26.0', 'language' => ['PHP/8.3.10']],
                'teknologi_terdeteksi' => ['PHP', 'Nginx'],
            ],
            [
                ['judul' => 'Potensi Kerentanan CVE 2026 pada PHP', 'cve_id' => 'CVE-2026-109618', 'tipe' => 'kerentanan'],
            ]
        );

        $eval = new ReflectionMethod(ThreatHuntService::class, 'evaluateAssetAgainstCve');
        $eval->setAccessible(true);
        $result = $eval->invoke($service, $scan, $info);

        $this->assertFalse($result['is_affected']);
        $this->assertSame(0, $result['confidence_score']);
    }

    public function test_cpe_version_matching_detects_vulnerable_and_excludes_patched_versions(): void
    {
        $service = new ThreatHuntService($this->makeStubNvdRag(), new NvdApiService(), $this->makeStubTriageService(), null, $this->makeStubKevService());
        $eval    = new ReflectionMethod(ThreatHuntService::class, 'evaluateAssetAgainstCve');
        $eval->setAccessible(true);

        $cveInfo = [
            'cve_id'            => 'CVE-2021-41773',
            'component'         => 'Apache Http Server',
            'keywords'          => ['apache'],
            'ports'             => [80, 443],
            'found'             => true,
            'is_explicit_cve'   => true,
            'affected_products' => [
                [
                    'part'                    => 'a',
                    'vendor'                  => 'apache',
                    'product'                 => 'http_server',
                    'version'                 => null,
                    'version_start_including' => '2.4.49',
                    'version_end_including'   => '2.4.50',
                ],
            ],
        ];

        $vulnerableScan = $this->makeScanWithFindings([
            'tech_stack'  => ['server' => 'Apache/2.4.49 (Ubuntu)'],
            'data_mentah' => ['port_scan' => ['ports' => [['port' => 80], ['port' => 443]]]],
        ]);
        $vulnResult = $eval->invoke($service, $vulnerableScan, $cveInfo);

        $this->assertTrue($vulnResult['is_affected']);
        $this->assertSame('Tinggi', $vulnResult['confidence']);
        $this->assertGreaterThanOrEqual(85, $vulnResult['confidence_score']);

        $patchedScan = $this->makeScanWithFindings([
            'tech_stack'  => ['server' => 'Apache/2.4.58 (Ubuntu)'],
            'data_mentah' => ['port_scan' => ['ports' => [['port' => 80], ['port' => 443]]]],
        ]);
        $patchedResult = $eval->invoke($service, $patchedScan, $cveInfo);

        $this->assertFalse($patchedResult['is_affected']);
        $this->assertSame(0, $patchedResult['confidence_score']);
    }

    public function test_word_boundary_prevents_java_matching_javascript_or_port_80_alone(): void
    {
        $service = new ThreatHuntService($this->makeStubNvdRag(), new NvdApiService(), $this->makeStubTriageService(), null, $this->makeStubKevService());
        $eval    = new ReflectionMethod(ThreatHuntService::class, 'evaluateAssetAgainstCve');
        $eval->setAccessible(true);

        $cveInfo = [
            'cve_id'            => 'CVE-2026-99999',
            'component'         => 'Oracle Java SE',
            'keywords'          => ['java'],
            'ports'             => [80, 443],
            'found'             => true,
            'is_explicit_cve'   => true,
            'affected_products' => [],
        ];

        $scan = $this->makeScanWithFindings([
            'tech_stack'           => ['server' => 'nginx/1.26.0', 'js_libs' => ['JavaScript', 'jQuery']],
            'teknologi_terdeteksi' => ['JavaScript'],
            'data_mentah'          => ['port_scan' => ['ports' => [['port' => 80], ['port' => 443]]]],
        ]);

        $result = $eval->invoke($service, $scan, $cveInfo);
        $this->assertFalse($result['is_affected']);
    }

    public function test_enrich_with_indonesian_translation_caches_and_gracefully_falls_back(): void
    {
        $calls = 0;
        $fakeGemini = new class($calls) extends GeminiService {
            public int $calls;
            public function __construct(int &$calls)
            {
                $this->calls = &$calls;
            }
            public function generate(string $prompt, ?string $modelOverride = null, bool $isJson = true, ?int $userId = null, ?array $image = null, array $options = []): string
            {
                $this->calls++;
                return 'File sesi yang tertimpa sebagian dapat menyebabkan eksekusi kode jarak jauh (Remote Code Execution).';
            }
        };

        $service = new ThreatHuntService(
            $this->makeStubNvdRag(),
            new NvdApiService(),
            $this->makeStubTriageService(),
            $fakeGemini,
            $this->makeStubKevService()
        );

        $enrich = new ReflectionMethod(ThreatHuntService::class, 'enrichWithIndonesianTranslation');
        $enrich->setAccessible(true);

        $cveInfo = [
            'cve_id'      => 'CVE-2026-126714',
            'source'      => 'nvd_api',
            'description' => 'Partially overwritten session files can lead to remote code execution.',
        ];

        // Panggilan pertama hit AI dan menyimpan ke cache
        $res1 = $enrich->invoke($service, $cveInfo, 1);
        $this->assertSame('File sesi yang tertimpa sebagian dapat menyebabkan eksekusi kode jarak jauh (Remote Code Execution).', $res1['description_id']);
        $this->assertSame(1, $calls);

        // Panggilan kedua membaca dari cache tanpa memanggil AI lagi
        $res2 = $enrich->invoke($service, $cveInfo, 1);
        $this->assertSame($res1['description_id'], $res2['description_id']);
        $this->assertSame(1, $calls);

        // Preset (sudah Bahasa Indonesia) tidak diterjemahkan
        $presetInfo = $enrich->invoke($service, [
            'cve_id'      => 'CVE-2024-4577',
            'source'      => 'preset',
            'description' => 'Kerentanan bypass validasi karakter pada PHP-CGI.',
        ], 1);
        $this->assertNull($presetInfo['description_id']);
    }
}
