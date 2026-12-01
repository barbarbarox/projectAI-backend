<?php

namespace App\Support;

class RsUi
{
    /**
     * Satu sumber kebenaran warna, ikon, dan kata penilaian untuk Skor Keamanan (0–100).
     */
    public static function getScoreTone(mixed $score): array
    {
        if ($score === null || $score === '' || !is_numeric($score)) {
            return [
                'tone'   => 'neutral',
                'band'   => 'none',
                'color'  => 'var(--rs-text-3)',
                'bg'     => 'var(--rs-surface-2)',
                'border' => 'var(--rs-border)',
                'label'  => 'Belum ada data',
                'icon'   => 'minus',
                'score'  => null,
            ];
        }

        $val = max(0, min(100, (float) $score));

        if ($val >= 90) {
            return [
                'tone'   => 'success',
                'band'   => 'excellent',
                'color'  => 'var(--rs-success)',
                'bg'     => 'var(--rs-success-bg)',
                'border' => 'var(--rs-success-border)',
                'label'  => 'Sangat baik',
                'icon'   => 'shield-check',
                'score'  => $val,
            ];
        }

        if ($val >= 75) {
            return [
                'tone'   => 'success',
                'band'   => 'good',
                'color'  => 'var(--rs-success)',
                'bg'     => 'var(--rs-success-bg)',
                'border' => 'var(--rs-success-border)',
                'label'  => 'Baik',
                'icon'   => 'check-circle',
                'score'  => $val,
            ];
        }

        if ($val >= 50) {
            return [
                'tone'   => 'warning',
                'band'   => 'warning',
                'color'  => 'var(--rs-warning)',
                'bg'     => 'var(--rs-warning-bg)',
                'border' => 'var(--rs-warning-border)',
                'label'  => 'Perlu perhatian',
                'icon'   => 'circle-alert',
                'score'  => $val,
            ];
        }

        if ($val >= 25) {
            return [
                'tone'   => 'high',
                'band'   => 'risk',
                'color'  => 'var(--rs-sev-high)',
                'bg'     => 'var(--rs-sev-high-bg)',
                'border' => 'var(--rs-sev-high-border)',
                'label'  => 'Berisiko',
                'icon'   => 'triangle-alert',
                'score'  => $val,
            ];
        }

        return [
            'tone'   => 'danger',
            'band'   => 'critical',
            'color'  => 'var(--rs-danger)',
            'bg'     => 'var(--rs-danger-bg)',
            'border' => 'var(--rs-danger-border)',
            'label'  => 'Kritis',
            'icon'   => 'octagon-alert',
            'score'  => $val,
        ];
    }

    /**
     * Satu sumber kebenaran warna, ikon, dan kata untuk Tingkat Keparahan (Severity).
     */
    public static function getSeverityTone(?string $severity): array
    {
        $key = strtolower(trim((string) $severity));

        return match ($key) {
            'kritis', 'critical' => [
                'tone'   => 'critical',
                'color'  => 'var(--rs-sev-critical)',
                'bg'     => 'var(--rs-sev-critical)',
                'text'   => 'var(--rs-on-sev-critical)',
                'border' => 'var(--rs-sev-critical)',
                'label'  => 'Kritis',
                'icon'   => 'octagon-alert',
                'solid'  => true,
            ],
            'tinggi', 'high' => [
                'tone'   => 'high',
                'color'  => 'var(--rs-sev-high)',
                'bg'     => 'var(--rs-sev-high-bg)',
                'text'   => 'var(--rs-sev-high)',
                'border' => 'var(--rs-sev-high-border)',
                'label'  => 'Tinggi',
                'icon'   => 'triangle-alert',
                'solid'  => false,
            ],
            'sedang', 'medium', 'moderate' => [
                'tone'   => 'medium',
                'color'  => 'var(--rs-sev-medium)',
                'bg'     => 'var(--rs-sev-medium-bg)',
                'text'   => 'var(--rs-sev-medium)',
                'border' => 'var(--rs-sev-medium-border)',
                'label'  => 'Sedang',
                'icon'   => 'circle-alert',
                'solid'  => false,
            ],
            'rendah', 'low' => [
                'tone'   => 'low',
                'color'  => 'var(--rs-sev-low)',
                'bg'     => 'var(--rs-sev-low-bg)',
                'text'   => 'var(--rs-sev-low)',
                'border' => 'var(--rs-sev-low-border)',
                'label'  => 'Rendah',
                'icon'   => 'shield-check',
                'solid'  => false,
            ],
            default => [
                'tone'   => 'info',
                'color'  => 'var(--rs-sev-info)',
                'bg'     => 'var(--rs-sev-info-bg)',
                'text'   => 'var(--rs-sev-info)',
                'border' => 'var(--rs-sev-info-border)',
                'label'  => 'Info',
                'icon'   => 'info',
                'solid'  => false,
            ],
        };
    }

    /**
     * Satu sumber kebenaran warna, ikon, dan label untuk Status Sistem / Scan / Layanan.
     */
    public static function getStatusTone(?string $status): array
    {
        $key = strtolower(trim((string) $status));

        return match ($key) {
            'selesai', 'completed', 'resolved', 'closed' => [
                'tone'   => 'success',
                'color'  => 'var(--rs-success)',
                'bg'     => 'var(--rs-success-bg)',
                'border' => 'var(--rs-success-border)',
                'label'  => 'Selesai',
                'icon'   => 'check-circle',
                'pulse'  => false,
            ],
            'aman', 'clean', 'safe' => [
                'tone'   => 'success',
                'color'  => 'var(--rs-success)',
                'bg'     => 'var(--rs-success-bg)',
                'border' => 'var(--rs-success-border)',
                'label'  => 'Aman',
                'icon'   => 'shield-check',
                'pulse'  => false,
            ],
            'valid' => [
                'tone'   => 'success',
                'color'  => 'var(--rs-success)',
                'bg'     => 'var(--rs-success-bg)',
                'border' => 'var(--rs-success-border)',
                'label'  => 'Valid',
                'icon'   => 'check-circle',
                'pulse'  => false,
            ],
            'active', 'aktif', 'ok', 'online', 'available', 'connected', 'terhubung', 'verified', 'disetujui' => [
                'tone'   => 'success',
                'color'  => 'var(--rs-success)',
                'bg'     => 'var(--rs-success-bg)',
                'border' => 'var(--rs-success-border)',
                'label'  => match ($key) {
                    'connected', 'terhubung' => 'Terhubung',
                    'available'              => 'Tersedia',
                    'online'                 => 'Online',
                    'verified', 'disetujui'  => 'Terverifikasi',
                    default                  => 'Aktif',
                },
                'icon'   => 'check-circle',
                'pulse'  => false,
            ],
            'berjalan', 'running', 'memproses', 'processing', 'scanning', 'checking', 'memeriksa' => [
                'tone'   => 'info',
                'color'  => 'var(--rs-info)',
                'bg'     => 'var(--rs-info-bg)',
                'border' => 'var(--rs-info-border)',
                'label'  => match ($key) {
                    'memproses', 'processing' => 'Memproses',
                    'checking', 'memeriksa'   => 'Memeriksa',
                    default                   => 'Berjalan',
                },
                'icon'   => 'loader',
                'pulse'  => true,
            ],
            'sebagian', 'partial', 'mencurigakan', 'suspicious', 'self_signed', 'warning', 'peringatan', 'menunggu', 'pending_verification', 'investigating', 'dalam_penanganan', 'baru', 'open' => [
                'tone'   => 'warning',
                'color'  => 'var(--rs-warning)',
                'bg'     => 'var(--rs-warning-bg)',
                'border' => 'var(--rs-warning-border)',
                'label'  => match ($key) {
                    'sebagian', 'partial'               => 'Sebagian',
                    'mencurigakan', 'suspicious'        => 'Perlu perhatian',
                    'self_signed'                       => 'Self-Signed',
                    'menunggu', 'pending_verification'  => 'Menunggu',
                    'investigating', 'dalam_penanganan' => 'Dalam penanganan',
                    'baru', 'open'                      => 'Perlu ditangani',
                    default                             => 'Perlu perhatian',
                },
                'icon'   => 'circle-alert',
                'pulse'  => false,
            ],
            'gagal', 'failed', 'error', 'berbahaya', 'malicious', 'defaced', 'compromised', 'expired', 'tidak_https', 'offline', 'disconnected', 'terputus', 'unavailable', 'ditolak' => [
                'tone'   => 'danger',
                'color'  => 'var(--rs-danger)',
                'bg'     => 'var(--rs-danger-bg)',
                'border' => 'var(--rs-danger-border)',
                'label'  => match ($key) {
                    'berbahaya', 'malicious', 'defaced', 'compromised' => 'Berbahaya',
                    'expired'                                          => 'Kedaluwarsa',
                    'tidak_https'                                      => 'Tidak HTTPS',
                    'offline', 'disconnected', 'terputus'              => 'Terputus',
                    'unavailable'                                      => 'Tidak tersedia',
                    'ditolak'                                          => 'Ditolak',
                    'error'                                            => 'Gangguan',
                    default                                            => 'Gagal',
                },
                'icon'   => 'octagon-alert',
                'pulse'  => false,
            ],
            default => [
                'tone'   => 'neutral',
                'color'  => 'var(--rs-text-3)',
                'bg'     => 'var(--rs-surface-2)',
                'border' => 'var(--rs-border)',
                'label'  => match ($key) {
                    'antrean', 'pending', 'queued'   => 'Antrean',
                    'dibatalkan', 'cancelled'        => 'Dibatalkan',
                    'paused', 'jeda'                 => 'Dijeda',
                    'inactive', 'nonaktif', 'draft'  => 'Nonaktif',
                    default                          => $status ? ucfirst($key) : 'Netral',
                },
                'icon'   => 'minus',
                'pulse'  => false,
            ],
        };
    }

    /**
     * Warna mengikuti NILAI, bukan nama kategori!
     * Contoh: "0 temuan kritis" = hijau/netral (bukan merah); "12 temuan kritis" = merah-bahaya.
     */
    public static function getCountTone(int|float $count, string $negativeSeverity = 'danger'): array
    {
        if ($count <= 0) {
            return [
                'tone'      => 'safe',
                'color'     => 'var(--rs-text)',
                'subColor'  => 'var(--rs-success)',
                'bg'        => 'var(--rs-surface-1)',
                'border'    => 'var(--rs-border-subtle)',
                'label'     => 'Aman · Tidak ada',
                'icon'      => 'check-circle',
                'has_issue' => false,
            ];
        }

        return match ($negativeSeverity) {
            'warning' => [
                'tone'      => 'warning',
                'color'     => 'var(--rs-warning)',
                'subColor'  => 'var(--rs-warning)',
                'bg'        => 'var(--rs-warning-bg)',
                'border'    => 'var(--rs-warning-border)',
                'label'     => 'Perlu perhatian',
                'icon'      => 'circle-alert',
                'has_issue' => true,
            ],
            'high' => [
                'tone'      => 'high',
                'color'     => 'var(--rs-sev-high)',
                'subColor'  => 'var(--rs-sev-high)',
                'bg'        => 'var(--rs-sev-high-bg)',
                'border'    => 'var(--rs-sev-high-border)',
                'label'     => 'Berisiko',
                'icon'      => 'triangle-alert',
                'has_issue' => true,
            ],
            default => [
                'tone'      => 'danger',
                'color'     => 'var(--rs-danger)',
                'subColor'  => 'var(--rs-danger)',
                'bg'        => 'var(--rs-danger-bg)',
                'border'    => 'var(--rs-danger-border)',
                'label'     => 'Perlu tindakan segera',
                'icon'      => 'octagon-alert',
                'has_issue' => true,
            ],
        };
    }

    /**
     * Tren mengikuti dampak, bukan arah panah:
     * - Skor naik (+delta, higherIsBetter=true) = hijau (success)
     * - Skor turun (-delta, higherIsBetter=true) = merah (danger)
     * - Temuan turun (-delta, higherIsBetter=false) = hijau (success)
     * - Temuan naik (+delta, higherIsBetter=false) = merah (danger)
     */
    public static function getTrendTone(int|float $delta, bool $higherIsBetter = true): array
    {
        if ($delta == 0) {
            return [
                'tone'   => 'neutral',
                'color'  => 'var(--rs-text-3)',
                'bg'     => 'var(--rs-surface-2)',
                'border' => 'var(--rs-border)',
                'label'  => 'Stabil',
                'icon'   => 'minus',
                'arrow'  => 'flat',
            ];
        }

        $isGood = ($delta > 0 && $higherIsBetter) || ($delta < 0 && !$higherIsBetter);
        $arrow  = $delta > 0 ? 'up' : 'down';

        if ($isGood) {
            return [
                'tone'   => 'success',
                'color'  => 'var(--rs-success)',
                'bg'     => 'var(--rs-success-bg)',
                'border' => 'var(--rs-success-border)',
                'label'  => $delta > 0 ? 'Meningkat (Baik)' : 'Menurun (Baik)',
                'icon'   => $arrow === 'up' ? 'trending-up' : 'trending-down',
                'arrow'  => $arrow,
            ];
        }

        return [
            'tone'   => 'danger',
            'color'  => 'var(--rs-danger)',
            'bg'     => 'var(--rs-danger-bg)',
            'border' => 'var(--rs-danger-border)',
            'label'  => $delta > 0 ? 'Meningkat (Perlu perhatian)' : 'Menurun (Perlu perhatian)',
            'icon'   => $arrow === 'up' ? 'trending-up' : 'trending-down',
            'arrow'  => $arrow,
        ];
    }

    /**
     * Render SVG icon kecil (12px / 14px) sesuai tipe ikon semantik.
     */
    public static function renderIcon(string $icon, int $size = 13): string
    {
        return match ($icon) {
            'shield-check', 'check-circle' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
            'circle-alert'                 => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
            'triangle-alert'               => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
            'octagon-alert'                => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
            'info'                         => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
            default                        => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        };
    }
}
