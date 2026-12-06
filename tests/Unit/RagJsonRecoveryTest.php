<?php

namespace Tests\Unit;

use App\Services\RAGService;
use ReflectionMethod;

class RagJsonRecoveryTest extends \PHPUnit\Framework\TestCase
{
    public function test_repair_truncated_json_recovers_partial_scan_payloads(): void
    {
        $rag = (new \ReflectionClass(RAGService::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(RAGService::class, 'repairTruncatedJson');
        $method->setAccessible(true);

        // Case 1: Truncated inside a string value in the second temuan
        $truncString = '{"skor_keamanan":65,"verdict":"perhatian","temuan":[{"judul":"CSP Hilang","tingkat_keparahan":"sedang"},{"judul":"HSTS Hilang","deskripsi":"Header tidak ditem';
        $res1 = $method->invoke($rag, $truncString);
        $this->assertIsArray($res1);
        $this->assertSame(65, $res1['skor_keamanan']);
        $this->assertCount(2, $res1['temuan']);
        $this->assertSame('CSP Hilang', $res1['temuan'][0]['judul']);

        // Case 2: Truncated right after an incomplete key-colon without value
        $truncColon = '{"skor_keamanan":55,"temuan":[{"judul":"XSS"},{"judul":"CORS","remediasi":';
        $res2 = $method->invoke($rag, $truncColon);
        $this->assertIsArray($res2);
        $this->assertSame(55, $res2['skor_keamanan']);
        $this->assertNotEmpty($res2['temuan']);

        // Case 3: Truncated inside boolean/literal token
        $truncLiteral = '{"skor_keamanan":45,"temuan":[{"judul":"SQLi"},{"judul":"Broken","valid":tru';
        $res3 = $method->invoke($rag, $truncLiteral);
        $this->assertIsArray($res3);
        $this->assertSame(45, $res3['skor_keamanan']);
        $this->assertSame('SQLi', $res3['temuan'][0]['judul']);
    }
}
