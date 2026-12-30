<?php

namespace App\Support;

class IndonesianTerbilang
{
    private const UNITS = [
        '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
        'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas',
    ];

    public static function convert(int|float $amount): string
    {
        $n = (int) round(abs($amount));
        if ($n === 0) {
            return 'Nol Rupiah';
        }

        $words = trim(preg_replace('/\s+/', ' ', self::spell($n)) ?? '');

        return $words.' Rupiah';
    }

    /**
     * Fixes legacy Odoo billion-modulo bug (was `% 100000000` instead of `% 1000000000`).
     */
    private static function spell(int $n): string
    {
        if ($n < 12) {
            return self::UNITS[$n];
        }
        if ($n < 20) {
            return self::spell($n - 10).' Belas';
        }
        if ($n < 100) {
            return self::spell(intdiv($n, 10)).' Puluh '.self::spell($n % 10);
        }
        if ($n < 200) {
            return 'Seratus '.self::spell($n - 100);
        }
        if ($n < 1000) {
            return self::spell(intdiv($n, 100)).' Ratus '.self::spell($n % 100);
        }
        if ($n < 2000) {
            return 'Seribu '.self::spell($n - 1000);
        }
        if ($n < 1_000_000) {
            return self::spell(intdiv($n, 1000)).' Ribu '.self::spell($n % 1000);
        }
        if ($n < 1_000_000_000) {
            return self::spell(intdiv($n, 1_000_000)).' Juta '.self::spell($n % 1_000_000);
        }
        if ($n < 1_000_000_000_000) {
            return self::spell(intdiv($n, 1_000_000_000)).' Miliar '.self::spell($n % 1_000_000_000);
        }

        return self::spell(intdiv($n, 1_000_000_000_000)).' Triliun '.self::spell($n % 1_000_000_000_000);
    }
}
