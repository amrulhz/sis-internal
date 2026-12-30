<?php

namespace Tests\Unit;

use App\Support\IndonesianTerbilang;
use PHPUnit\Framework\TestCase;

class IndonesianTerbilangTest extends TestCase
{
    public function test_converts_amounts_including_official_cr_and_fixed_billion_modulo(): void
    {
        $this->assertSame('Nol Rupiah', IndonesianTerbilang::convert(0));
        $this->assertSame('Dua Belas Rupiah', IndonesianTerbilang::convert(12));
        $this->assertSame('Seratus Dua Puluh Lima Ribu Rupiah', IndonesianTerbilang::convert(125_000));
        $this->assertSame(
            'Dua Puluh Dua Juta Tujuh Ratus Lima Puluh Lima Ribu Rupiah',
            IndonesianTerbilang::convert(22_755_000),
        );
        // Legacy Odoo had `% 100000000` bug here instead of `% 1000000000`!
        $this->assertSame(
            'Satu Miliar Dua Ratus Tiga Puluh Empat Juta Lima Ratus Enam Puluh Tujuh Ribu Delapan Ratus Sembilan Puluh Rupiah',
            IndonesianTerbilang::convert(1_234_567_890),
        );
    }
}
