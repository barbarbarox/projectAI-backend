<?php

namespace Tests\Unit;

use App\Models\Temuan;
use App\Services\CvssCalculatorService;
use PHPUnit\Framework\TestCase;

class CvssCalculatorServiceTest extends TestCase
{
    public function test_parse_and_calculate_user_example_vector_matches_first_v31_spec(): void
    {
        $vector = 'CVSS:3.1/AV:N/AC:H/PR:L/UI:R/S:U/C:L/I:N/A:L';
        $res    = CvssCalculatorService::parseVector($vector);

        $this->assertNotNull($res);
        $this->assertSame(3.7, $res['score']);
        $this->assertSame('3.7', $res['score_formatted']);
        $this->assertSame('LOW', $res['severity']);
        $this->assertSame('Rendah', $res['severity_id']);
        $this->assertSame($vector, $res['vector_string']);
        $this->assertCount(8, $res['components']);
        $this->assertSame('Vektor Serangan', $res['components']['AV']['name_id']);
        $this->assertSame('High', $res['components']['AC']['label']);
        $this->assertSame('Required', $res['components']['UI']['label']);
        $this->assertSame('None', $res['components']['I']['label']);
    }

    public function test_official_first_v31_reference_vectors(): void
    {
        // Critical RCE: 9.8
        $rce = CvssCalculatorService::parseVector('CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H');
        $this->assertSame(9.8, $rce['score']);
        $this->assertSame('CRITICAL', $rce['severity']);

        // Reflected XSS (Scope Changed): 6.1
        $xss = CvssCalculatorService::parseVector('CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N');
        $this->assertSame(6.1, $xss['score']);
        $this->assertSame('MEDIUM', $xss['severity']);

        // Informational (Zero CIA impact): 0.0
        $info = CvssCalculatorService::parseVector('CVSS:3.1/AV:N/AC:H/PR:N/UI:R/S:U/C:N/I:N/A:N');
        $this->assertSame(0.0, $info['score']);
        $this->assertSame('NONE', $info['severity']);
    }

    public function test_resolve_from_raw_finding_recalculates_score_from_vector(): void
    {
        // Even if LLM hallucinated score 9.5 for a 3.7 vector, FIRST formula overrides it accurately
        $resolved = CvssCalculatorService::resolveFromRawFinding([
            'judul'             => 'Keterbatasan Proteksi Konten',
            'tingkat_keparahan' => 'rendah',
            'cvss_score'        => 9.5,
            'cvss_vector'       => 'CVSS:3.1/AV:N/AC:H/PR:L/UI:R/S:U/C:L/I:N/A:L',
            'cvss_penjelasan'   => 'Eksploitasi butuh akun dasar dan klik korban.',
        ]);

        $this->assertSame(3.7, $resolved['cvss_score']);
        $this->assertSame('CVSS:3.1/AV:N/AC:H/PR:L/UI:R/S:U/C:L/I:N/A:L', $resolved['cvss_vector']);
        $this->assertSame('Eksploitasi butuh akun dasar dan klik korban.', $resolved['cvss_penjelasan']);
    }

    public function test_resolve_for_legacy_temuan_without_stored_cvss_generates_valid_vector_and_explanation(): void
    {
        $temuan = new Temuan([
            'tipe'              => 'missing_security_header',
            'tingkat_keparahan' => 'sedang',
            'judul'             => 'Ketiadaan Header Content-Security-Policy (CSP)',
            'deskripsi'         => 'Header Content-Security-Policy tidak ditemukan pada response HTTP.',
            'lokasi'            => 'Header: Content-Security-Policy',
            'cwe_id'            => 'CWE-693',
        ]);

        $detail = CvssCalculatorService::resolveForTemuan($temuan);

        $this->assertMatchesRegularExpression('/^CVSS:3\.1\/AV:[NALP]\/AC:[LH]\/PR:[NLH]\/UI:[NR]\/S:[UC]\/C:[NLH]\/I:[NLH]\/A:[NLH]$/', $detail['vector_string']);
        $this->assertSame(4.7, $detail['score']);
        $this->assertSame('MEDIUM', $detail['severity']);
        $this->assertSame('estimated', $detail['source']);
        $this->assertNotEmpty($detail['penjelasan']);
        $this->assertArrayHasKey('tone', $detail);
        $this->assertSame('medium', $detail['tone']['tone']);
    }

    public function test_infer_vector_prioritizes_title_and_cwe_over_secondary_description_keywords(): void
    {
        // X-Powered-By misclassified as exposed_sensitive_file should still score Low (3.7), not High (7.5)
        $xPowered = new Temuan([
            'tipe'              => 'exposed_sensitive_file',
            'tingkat_keparahan' => 'rendah',
            'judul'             => 'Eksposur Informasi Versi Server (X-Powered-By)',
            'deskripsi'         => 'Server mengungkapkan versi PHP melalui header X-Powered-By.',
            'cwe_id'            => 'CWE-200',
        ]);
        $xDetail = CvssCalculatorService::resolveForTemuan($xPowered);
        $this->assertSame(3.7, $xDetail['score']);
        $this->assertSame('LOW', $xDetail['severity']);

        // Missing Security Headers whose description mentions XSS should score Medium (4.2), not XSS (6.1)
        $headers = new Temuan([
            'tipe'              => 'missing_security_header',
            'tingkat_keparahan' => 'sedang',
            'judul'             => 'Ketiadaan Header Keamanan HTTP (Security Headers)',
            'deskripsi'         => 'Situs tidak menerapkan CSP dan X-Frame-Options sehingga berisiko XSS.',
            'cwe_id'            => 'CWE-693',
        ]);
        $hDetail = CvssCalculatorService::resolveForTemuan($headers);
        $this->assertSame(4.2, $hDetail['score']);
        $this->assertSame('MEDIUM', $hDetail['severity']);
    }
}
