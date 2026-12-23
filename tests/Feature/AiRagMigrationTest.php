<?php

namespace Tests\Feature;

use App\Models\Scan;
use App\Models\Temuan;
use App\Models\User;
use App\Services\CisaKevService;
use App\Services\CveTriageService;
use App\Services\CvssCalculatorService;
use App\Services\NvdApiService;
use App\Services\RAGService;
use App\Services\ThreatHuntService;
use App\Services\WhatsappService;
use App\Traits\NotifyScanComplete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiRagMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(string $tier = 'gratis'): User
    {
        static $seq = 100;
        $seq++;

        return User::create([
            'name'         => $tier === 'admin' ? 'Admin RedSim' : 'Analis RedSim',
            'nama_lengkap' => $tier === 'admin' ? 'Admin RedSim' : 'Analis RedSim',
            'email'        => $tier . '_rag_' . $seq . '@redsim.test',
            'password'     => bcrypt('Password123!'),
            'tier'         => $tier,
            'is_verified'  => true,
            'phone'        => '62899000' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
        ]);
    }

    public function test_cve_intel_page_loads_without_ml_service_and_runs_triage_with_nvd_kev_rag_cvss(): void
    {
        $user = $this->makeUser('gratis');

        $this->actingAs($user)
            ->get(route('analisis.cve-intel'))
            ->assertOk()
            ->assertSee('CVE Intelligence')
            ->assertSee('Mulai Triage AI + RAG')
            ->assertDontSee('ML Service Offline')
            ->assertDontSee('Random Forest')
            ->assertDontSee('XGBoost');

        // Mock NVD API v2.0 + CISA KEV + RAGService
        $mockNvd = $this->mock(NvdApiService::class);
        $mockNvd->shouldReceive('fetchCve')
            ->once()
            ->with('CVE-2024-4577')
            ->andReturn([
                'id'                => 'CVE-2024-4577',
                'description'       => 'PHP CGI Argument Injection allows remote code execution on Windows servers.',
                'published'         => '2024-06-09',
                'modified'          => '2024-06-15',
                'status'            => 'Analyzed',
                'cvss_score'        => 9.8,
                'cvss_severity'     => 'CRITICAL',
                'cvss_vector'       => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H',
                'cwe'               => 'CWE-78',
                'cwes'              => ['CWE-78'],
                'affected_products' => [
                    ['part' => 'a', 'vendor' => 'php', 'product' => 'php', 'version' => null, 'version_end_excluding' => '8.3.8'],
                ],
                'cisa_kev'          => [
                    'is_kev'          => true,
                    'date_added'      => '2024-06-12',
                    'due_date'        => '2024-07-03',
                    'required_action' => 'Perbarui PHP ke versi aman atau nonaktifkan PHP-CGI.',
                    'ransomware_use'  => 'Known',
                    'source'          => 'nvd_api',
                ],
                'references'        => ['https://nvd.nist.gov/vuln/detail/CVE-2024-4577'],
            ]);

        $mockKev = $this->mock(CisaKevService::class);
        $mockKev->shouldReceive('lookup')
            ->once()
            ->andReturn([
                'is_kev'             => true,
                'date_added'         => '2024-06-12',
                'due_date'           => '2024-07-03',
                'required_action'    => 'Perbarui PHP ke versi aman atau nonaktifkan PHP-CGI.',
                'ransomware_use'     => 'Known',
                'vulnerability_name' => 'PHP CGI OS Command Injection',
                'vendor_project'     => 'PHP Group',
                'product'            => 'PHP',
                'source'             => 'cisa_feed',
            ]);

        $mockRag = $this->mock(RAGService::class);
        $mockRag->shouldReceive('getKonteks')
            ->once()
            ->andReturn([
                'konteks'        => 'CWE-78 OS Command Injection mitigation guidance.',
                'chunks'         => [
                    [
                        'id'          => 'cwe-78',
                        'source'      => 'cwe',
                        'source_id'   => 'CWE-78',
                        'title'       => 'CWE-78: OS Command Injection',
                        'content'     => 'Neutralize special elements used in an OS command.',
                        'final_score' => 0.89,
                    ],
                ],
                'chunks_used'    => 1,
                'avg_similarity' => 0.89,
            ]);

        $response = $this->actingAs($user)->postJson(route('analisis.cve-intel.proses'), [
            'mode'   => 'cve_id',
            'cve_id' => 'CVE-2024-4577',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'mode'    => 'cve_id',
                'cve_id'  => 'CVE-2024-4577',
                'cisa_kev' => [
                    'is_kev' => true,
                ],
                'cvss' => [
                    'score'    => 9.8,
                    'severity' => 'CRITICAL',
                ],
                'patch_deadline' => [
                    'urgency' => 'DARURAT',
                    'label'   => '24 jam',
                ],
            ]);

        $this->assertCount(1, $response->json('rag_sources'));
        $this->assertEquals('CWE', $response->json('rag_sources.0.source_label'));
    }

    public function test_cve_intel_manual_mode_calculates_deterministic_cvss_vector(): void
    {
        $user = $this->makeUser('gratis');

        $mockKev = $this->mock(CisaKevService::class);
        $mockKev->shouldReceive('lookup')->once()->andReturn(['is_kev' => false, 'source' => 'none']);

        $mockRag = $this->mock(RAGService::class);
        $mockRag->shouldReceive('getKonteks')->once()->andReturn([
            'konteks'        => '',
            'chunks'         => [],
            'chunks_used'    => 0,
            'avg_similarity' => null,
        ]);

        $response = $this->actingAs($user)->postJson(route('analisis.cve-intel.proses'), [
            'mode'        => 'manual',
            'tipe'        => 'injeksi',
            'tingkat'     => 'kritis',
            'cwe_id'      => 'CWE-89',
            'cvss_vector' => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H',
            'deskripsi'   => 'SQL Injection pada parameter id.',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'mode'    => 'manual',
                'cvss'    => [
                    'score'         => 9.8,
                    'severity'      => 'CRITICAL',
                    'vector_string' => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H',
                ],
            ]);
    }

    public function test_threat_hunt_uses_ai_rag_cvss_fallback_when_nvd_awaiting_analysis(): void
    {
        $user = $this->makeUser('gratis');

        $mockNvd = $this->mock(NvdApiService::class);
        $mockNvd->shouldReceive('fetchCve')
            ->once()
            ->with('CVE-2026-99999')
            ->andReturn([
                'id'                => 'CVE-2026-99999',
                'description'       => 'Remote code execution in ExampleWeb 1.0 via unauthenticated command injection.',
                'published'         => '2026-12-10',
                'modified'          => '2026-12-10',
                'status'            => 'Awaiting Analysis',
                'cvss_score'        => null,
                'cvss_severity'     => null,
                'cvss_vector'       => null,
                'cwe'               => 'CWE-78',
                'cwes'              => ['CWE-78'],
                'affected_products' => [],
                'cisa_kev'          => null,
                'references'        => [],
            ]);

        $mockKev = $this->mock(CisaKevService::class);
        $mockKev->shouldReceive('lookup')->once()->andReturn(['is_kev' => false, 'source' => 'none']);

        $mockTriage = $this->mock(CveTriageService::class);
        $mockTriage->shouldReceive('estimateCvssWithAiAndRag')
            ->once()
            ->andReturn([
                'score'         => 9.8,
                'severity'      => 'CRITICAL',
                'severity_id'   => 'Kritis',
                'vector_string' => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H',
                'source'        => 'ai_rag_cvss',
                'source_label'  => 'Analisis AI + RAG · CVSS v3.1',
                'explanation'   => 'Celah RCE tanpa autentikasi.',
            ]);

        $service = app(ThreatHuntService::class);
        $res     = $service->hunt('CVE-2026-99999', $user->id);

        $this->assertEquals('CRITICAL', $res['cve_info']['severity']);
        $this->assertEquals(9.8, $res['cve_info']['cvss']);
        $this->assertEquals('ai_rag_cvss', $res['cve_info']['cvss_source']);
        $this->assertArrayNotHasKey('ml_prediction', $res['cve_info']);
    }

    public function test_finding_card_and_hub_show_cvss_and_rag_sources_without_ml_badges(): void
    {
        $user = $this->makeUser('gratis');

        $scan = Scan::create([
            'user_id'            => $user->id,
            'tipe_scan'          => 'url',
            'mode_scan'          => 'biasa',
            'mode_ai'            => 'dengan_ai',
            'mode_rag'           => 'dengan_rag',
            'model_ai'           => 'gemini-2.5-flash',
            'target'             => 'https://contoh.test',
            'status'             => 'selesai',
            'skor_keamanan'      => 35,
            'verdict'            => 'berbahaya',
            'rag_chunks_used'    => 2,
            'rag_avg_similarity' => 0.86,
            'rag_references'     => [
                [
                    'source'      => 'owasp-cheatsheet',
                    'source_id'   => 'OWASP-SQLI',
                    'title'       => 'SQL Injection Prevention Cheat Sheet',
                    'final_score' => 0.88,
                    'content'     => 'Use parameterized queries for all SQL execution.',
                ],
            ],
            'selesai_at'         => now(),
        ]);

        Temuan::create([
            'scan_id'           => $scan->id,
            'tipe'              => 'sqli',
            'tingkat_keparahan' => 'kritis',
            'cvss_score'        => 9.8,
            'cvss_vector'       => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H',
            'judul'             => 'SQL Injection pada Endpoint Pencarian',
            'deskripsi'         => 'Input pengguna tidak disanitasi pada kueri SQL.',
            'cwe_id'            => 'CWE-89',
            'cve_id'            => 'CVE-2024-4577',
            'capec_id'          => 'CAPEC-66',
        ]);

        // Detail laporan (menggunakan x-finding-card)
        $this->actingAs($user)
            ->get(route('laporan.detail', $scan->id))
            ->assertOk()
            ->assertSee('CVSS 9.8')
            ->assertSee('Rujukan Standar &amp; Sumber Pengetahuan (RAG)', false)
            ->assertSee('CWE-89')
            ->assertSee('CAPEC-66')
            ->assertSee('OWASP')
            ->assertDontSee('Hybrid AI Verdict')
            ->assertDontSee('Ensemble ML (RF+XGB)');

        // Hub Temuan
        $this->actingAs($user)
            ->get(route('temuan.index'))
            ->assertOk()
            ->assertSee('CVSS 9.8')
            ->assertSee('CAPEC-66')
            ->assertDontSee('ML: CRITICAL');
    }

    public function test_whatsapp_critical_alert_triggers_on_kritis_or_cvss_9_plus(): void
    {
        $user = $this->makeUser('gratis');
        $scan = Scan::create([
            'user_id'       => $user->id,
            'tipe_scan'     => 'url',
            'mode_scan'     => 'biasa',
            'target'        => 'https://kritis.test',
            'status'        => 'selesai',
            'skor_keamanan' => 20,
            'selesai_at'    => now(),
        ]);

        $tCritical = Temuan::create([
            'scan_id'           => $scan->id,
            'tipe'              => 'rce',
            'tingkat_keparahan' => 'tinggi', // Sengaja tinggi tapi CVSS >= 9.0 harus tetap memicu alert!
            'cvss_score'        => 9.8,
            'cvss_vector'       => 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H',
            'judul'             => 'Remote Code Execution via CGI',
            'cwe_id'            => 'CWE-78',
        ]);

        $waMock = $this->mock(WhatsappService::class);
        $waMock->shouldReceive('sendCriticalFindingAlert')
            ->atLeast()->once()
            ->withArgs(function ($phone, $target, $tipe, $findings) use ($user) {
                return $phone === $user->phone
                    && $target === 'https://kritis.test'
                    && count($findings) === 1;
            })
            ->andReturn(true);

        $notifier = new class {
            use NotifyScanComplete;
            public function trigger(Scan $scan, iterable $items): void
            {
                $this->notifyCriticalFindingsViaWa($scan, $items);
            }
        };

        $notifier->trigger($scan, [$tCritical]);
    }

    public function test_admin_benchmark_monitors_ai_and_rag_quality_and_exports_csv(): void
    {
        $admin = $this->makeUser('admin');

        $scan = Scan::create([
            'user_id'            => $admin->id,
            'tipe_scan'          => 'url',
            'mode_scan'          => 'intens',
            'mode_ai'            => 'dengan_ai',
            'mode_rag'           => 'dengan_rag',
            'model_ai'           => 'gemini-2.5-flash',
            'target'             => 'https://rag-audit.test',
            'status'             => 'selesai',
            'skor_keamanan'      => 78,
            'rag_chunks_used'    => 4,
            'rag_avg_similarity' => 0.84,
            'rag_references'     => [
                ['source' => 'nvd-cve', 'source_id' => 'CVE-2024-4577', 'final_score' => 0.86],
                ['source' => 'cwe', 'source_id' => 'CWE-78', 'final_score' => 0.82],
            ],
            'selesai_at'         => now()->addSeconds(15),
        ]);

        Temuan::create([
            'scan_id'           => $scan->id,
            'tipe'              => 'missing_security_header',
            'tingkat_keparahan' => 'sedang',
            'cvss_score'        => 5.4,
            'cvss_vector'       => 'CVSS:3.1/AV:N/AC:H/PR:N/UI:R/S:U/C:L/I:L/A:N',
            'judul'             => 'Header CSP Tidak Dikonfigurasi',
            'cwe_id'            => 'CWE-693',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.benchmark'))
            ->assertOk()
            ->assertSee('Monitoring Kualitas AI &amp; RAG', false)
            ->assertSee('Rata-rata relevansi chunk RAG')
            ->assertSee('gemini-2.5-flash')
            ->assertDontSee('Ensemble ML: Random Forest')
            ->assertDontSee('Agreement Matrix (LLM vs ML)');

        $csvResp = $this->actingAs($admin)->get(route('admin.benchmark.csv'));
        $csvResp->assertOk();
        $csvContent = $csvResp->streamedContent();
        $this->assertStringContainsString('rag_chunks_used,rag_avg_similarity_pct,rag_sources,response_time_sec', $csvContent);
        $this->assertStringContainsString('https://rag-audit.test', $csvContent);
        $this->assertStringNotContainsString('ml_severity', $csvContent);
    }

    public function test_admin_system_health_shows_no_ml_service_panel(): void
    {
        $admin = $this->makeUser('admin');
        Http::fake(['*' => Http::response([], 503)]);

        $this->actingAs($admin)
            ->get(route('admin.kesehatan-sistem'))
            ->assertOk()
            ->assertSee('Layanan Embedding Lokal (RAG #2)')
            ->assertDontSee('ML Prediction Service (Python FastAPI)')
            ->assertDontSee('Ensemble: Random Forest + XGBoost');
    }
}
