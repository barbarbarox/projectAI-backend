<?php

namespace Tests\Unit;

use App\Support\RsUi;

if (!class_exists(\PHPUnit\Framework\TestCase::class)) {
    abstract class BaseRsUiTestCase
    {
        public function __construct(string $name = '') {}
        protected function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
        {
            if ($expected !== $actual) {
                throw new \RuntimeException($msg ?: "Expected " . var_export($expected, true) . ", got " . var_export($actual, true));
            }
        }
        protected function assertNotSame(mixed $expected, mixed $actual, string $msg = ''): void
        {
            if ($expected === $actual) {
                throw new \RuntimeException($msg ?: "Expected value not to be " . var_export($expected, true));
            }
        }
        protected function assertTrue(bool $cond, string $msg = ''): void
        {
            if (!$cond) {
                throw new \RuntimeException($msg ?: "Expected true, got false");
            }
        }
        protected function assertFalse(bool $cond, string $msg = ''): void
        {
            if ($cond) {
                throw new \RuntimeException($msg ?: "Expected false, got true");
            }
        }
        protected function assertNotEmpty(mixed $val, string $msg = ''): void
        {
            if (empty($val)) {
                throw new \RuntimeException($msg ?: "Expected non-empty value");
            }
        }
    }
} else {
    abstract class BaseRsUiTestCase extends \PHPUnit\Framework\TestCase {}
}

class RsUiTest extends BaseRsUiTestCase
{
    public function test_score_tones_match_semantic_bands_with_icon_and_label(): void
    {
        // Skor 95 -> Sangat baik (Hijau / success)
        $s95 = RsUi::getScoreTone(95);
        $this->assertSame('success', $s95['tone']);
        $this->assertSame('var(--rs-success)', $s95['color']);
        $this->assertSame('Sangat baik', $s95['label']);
        $this->assertNotEmpty($s95['icon']);

        // Skor 78 -> Baik (Hijau / success)
        $s78 = RsUi::getScoreTone(78);
        $this->assertSame('success', $s78['tone']);
        $this->assertSame('Baik', $s78['label']);

        // Skor 72 -> Perlu perhatian (Kuning-amber / warning)
        $s72 = RsUi::getScoreTone(72);
        $this->assertSame('warning', $s72['tone']);
        $this->assertSame('var(--rs-warning)', $s72['color']);
        $this->assertSame('Perlu perhatian', $s72['label']);

        // Skor 45 -> Berisiko (Oranye / high)
        $s45 = RsUi::getScoreTone(45);
        $this->assertSame('high', $s45['tone']);
        $this->assertSame('var(--rs-sev-high)', $s45['color']);
        $this->assertSame('Berisiko', $s45['label']);

        // Skor 20 -> Kritis (Merah-bahaya / danger)
        $s20 = RsUi::getScoreTone(20);
        $this->assertSame('danger', $s20['tone']);
        $this->assertSame('var(--rs-danger)', $s20['color']);
        $this->assertSame('Kritis', $s20['label']);

        // Skor kosong -> Netral
        $sNull = RsUi::getScoreTone(null);
        $this->assertSame('neutral', $sNull['tone']);
        $this->assertSame('Belum ada data', $sNull['label']);
    }

    public function test_status_tones_never_use_brand_red_for_healthy_states(): void
    {
        foreach (['selesai', 'aman', 'valid', 'active', 'ok', 'available', 'terhubung'] as $goodStatus) {
            $t = RsUi::getStatusTone($goodStatus);
            $this->assertSame('success', $t['tone'], "Status {$goodStatus} harus success");
            $this->assertSame('var(--rs-success)', $t['color']);
        }

        $running = RsUi::getStatusTone('berjalan');
        $this->assertSame('info', $running['tone']);
        $this->assertSame('var(--rs-info)', $running['color']);
        $this->assertTrue($running['pulse']);

        $partial = RsUi::getStatusTone('sebagian');
        $this->assertSame('warning', $partial['tone']);
        $this->assertSame('var(--rs-warning)', $partial['color']);

        $failed = RsUi::getStatusTone('gagal');
        $this->assertSame('danger', $failed['tone']);
        $this->assertSame('var(--rs-danger)', $failed['color']);
    }

    public function test_count_tones_follow_value_not_category_name(): void
    {
        // "0 temuan kritis" -> safe/neutral, BUKAN merah
        $zeroCrit = RsUi::getCountTone(0, 'danger');
        $this->assertSame('safe', $zeroCrit['tone']);
        $this->assertFalse($zeroCrit['has_issue']);
        $this->assertNotSame('var(--rs-danger)', $zeroCrit['color']);

        // "12 temuan kritis" -> danger (merah-bahaya)
        $twelveCrit = RsUi::getCountTone(12, 'danger');
        $this->assertSame('danger', $twelveCrit['tone']);
        $this->assertTrue($twelveCrit['has_issue']);
        $this->assertSame('var(--rs-danger)', $twelveCrit['color']);
    }

    public function test_trend_tones_follow_impact_not_arrow_direction(): void
    {
        // Temuan turun (-5, higherIsBetter=false) -> Hijau (success)
        $findingsDown = RsUi::getTrendTone(-5, false);
        $this->assertSame('success', $findingsDown['tone']);
        $this->assertSame('down', $findingsDown['arrow']);

        // Temuan naik (+5, higherIsBetter=false) -> Merah (danger)
        $findingsUp = RsUi::getTrendTone(5, false);
        $this->assertSame('danger', $findingsUp['tone']);
        $this->assertSame('up', $findingsUp['arrow']);

        // Skor naik (+10, higherIsBetter=true) -> Hijau (success)
        $scoreUp = RsUi::getTrendTone(10, true);
        $this->assertSame('success', $scoreUp['tone']);

        // Skor turun (-10, higherIsBetter=true) -> Merah (danger)
        $scoreDown = RsUi::getTrendTone(-10, true);
        $this->assertSame('danger', $scoreDown['tone']);
    }
}
