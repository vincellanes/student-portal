<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Pure honors math (mirrors public/assets/js/lib/honors.js).
 * Proposed assumptions (confirm with school): equal subject weighting,
 * GWA rounded half-up to a whole number for tier display.
 */
final class HonorsCalculator
{
    public const TIERS = [
        ['min' => 98, 'max' => 100, 'key' => 'highest', 'label' => 'With Highest Honors'],
        ['min' => 95, 'max' => 97,  'key' => 'high',    'label' => 'With High Honors'],
        ['min' => 90, 'max' => 94,  'key' => 'honors',  'label' => 'With Honors'],
    ];

    /** Integer half-up rounding of sum/count without floating-point error. */
    public static function roundDiv(int $sum, int $count): int
    {
        if ($count <= 0) {
            throw new \InvalidArgumentException('count must be positive');
        }
        return intdiv(2 * $sum + $count, 2 * $count);
    }

    /** @param array<int,int|null> $quarters four values; null = missing */
    public static function finalRating(array $quarters): ?int
    {
        if (count($quarters) !== 4) {
            return null;
        }
        foreach ($quarters as $q) {
            if ($q === null || !is_int($q) || $q < 0 || $q > 100) {
                return null;
            }
        }
        return self::roundDiv(array_sum($quarters), 4);
    }

    /** @param array<int,int|null> $finals one per required subject; null = incomplete */
    public static function gwa(array $finals): ?int
    {
        if ($finals === [] || in_array(null, $finals, true)) {
            return null;
        }
        return self::roundDiv(array_sum($finals), count($finals));
    }

    /** @return array{key:string,label:string}|null */
    public static function tier(?int $gwa): ?array
    {
        if ($gwa === null) {
            return null;
        }
        foreach (self::TIERS as $t) {
            if ($gwa >= $t['min'] && $gwa <= $t['max']) {
                return ['key' => $t['key'], 'label' => $t['label']];
            }
        }
        return ['key' => 'none', 'label' => 'No projected honors tier'];
    }
}
