<?php

namespace Tests\Unit;

use App\Services\InvoiceTaxCalculator;
use PHPUnit\Framework\TestCase;

class InvoiceTaxCalculatorTest extends TestCase
{
    public function test_official_cr_example_with_ppn_11_percent(): void
    {
        $calculator = new InvoiceTaxCalculator;

        // Official CR example:
        // Biaya uji: 3 x 6.000.000 = 18.000.000
        // Biaya admin: 2 x 2.000.000 = 4.000.000
        // Diskon: 3 x 500.000 = 1.500.000
        // DPP: 20.500.000, PPN 11%: 2.255.000, Total: 22.755.000
        $result = $calculator->calculate(
            subtotal: 18_000_000,
            adminFee: 4_000_000,
            discount: 1_500_000,
            ppnRate: 11.0,
            pphRate: 0.0,
        );

        $this->assertSame(20_500_000, $result['tax_base']);
        $this->assertSame(2_255_000, $result['ppn_amount']);
        $this->assertSame(22_755_000, $result['total_amount']);
        $this->assertSame(0.0, $result['pph_amount']);
        $this->assertSame(22_755_000, $result['net_received_amount']);
    }

    public function test_with_pph_2_percent_scheme(): void
    {
        $calculator = new InvoiceTaxCalculator;

        $result = $calculator->calculate(
            subtotal: 10_000_000,
            adminFee: 500_000,
            discount: 500_000,
            ppnRate: 11.0,
            pphRate: 2.0,
        );

        $this->assertSame(10_000_000, $result['tax_base']);
        $this->assertSame(1_100_000, $result['ppn_amount']);
        $this->assertSame(11_100_000, $result['total_amount']);
        $this->assertSame(200_000.0, $result['pph_amount']);
        $this->assertSame(10_900_000, $result['net_received_amount']);
    }

    public function test_without_discount_and_zero_tax_scheme(): void
    {
        $calculator = new InvoiceTaxCalculator;

        $result = $calculator->calculate(
            subtotal: 5_000_000,
            adminFee: 0,
            discount: 0,
            ppnRate: 0.0,
            pphRate: 0.0,
        );

        $this->assertSame(5_000_000, $result['tax_base']);
        $this->assertSame(0, $result['ppn_amount']);
        $this->assertSame(5_000_000, $result['total_amount']);
        $this->assertSame(5_000_000, $result['net_received_amount']);
    }

    public function test_discount_greater_than_subtotal_clamps_tax_base_to_zero(): void
    {
        $calculator = new InvoiceTaxCalculator;

        $result = $calculator->calculate(
            subtotal: 1_000_000,
            adminFee: 0,
            discount: 2_000_000,
            ppnRate: 11.0,
            pphRate: 2.0,
        );

        $this->assertSame(0, $result['tax_base']);
        $this->assertSame(0, $result['ppn_amount']);
        $this->assertSame(0, $result['total_amount']);
        $this->assertSame(0.0, $result['pph_amount']);
    }
}
