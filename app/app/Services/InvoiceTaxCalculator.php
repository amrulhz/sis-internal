<?php

namespace App\Services;

class InvoiceTaxCalculator
{
    /**
     * Calculate invoice totals following the official office CR formula:
     *   DPP (tax_base) = max(0, subtotal + admin_fee - discount)
     *   PPN            = ceil(DPP * ppn_rate / 100)
     *   Total Tagihan  = DPP + PPN
     *   PPh            = round(DPP * pph_rate / 100, 2)
     *   Net Received   = ceil(Total Tagihan - PPh)
     *
     * Example (CR):
     *   subtotal = 18_000_000 (3 x 6_000_000)
     *   adminFee =  4_000_000 (2 x 2_000_000)
     *   discount =  1_500_000 (3 x   500_000)
     *   -> tax_base     = 20_500_000
     *   -> ppn_amount   =  2_255_000 (11%)
     *   -> total_amount = 22_755_000
     *
     * @return array{
     *   subtotal: int|float,
     *   admin_fee: int|float,
     *   discount: int|float,
     *   tax_base: int|float,
     *   ppn_rate: float,
     *   ppn_amount: int,
     *   total_amount: int,
     *   pph_rate: float,
     *   pph_amount: float,
     *   net_received_amount: int,
     * }
     */
    public function calculate(
        float|int $subtotal,
        float|int $adminFee = 0,
        float|int $discount = 0,
        float $ppnRate = 11.0,
        float $pphRate = 0.0,
    ): array {
        $taxBase = max(0, $subtotal + $adminFee - $discount);
        $ppnAmount = (int) ceil(($taxBase * $ppnRate) / 100);
        $totalAmount = (int) ceil($taxBase + $ppnAmount);
        $pphAmount = round(($taxBase * $pphRate) / 100, 2);
        $netReceivedAmount = (int) ceil($totalAmount - $pphAmount);

        return [
            'subtotal' => $subtotal,
            'admin_fee' => $adminFee,
            'discount' => $discount,
            'tax_base' => $taxBase,
            'ppn_rate' => $ppnRate,
            'ppn_amount' => $ppnAmount,
            'total_amount' => $totalAmount,
            'pph_rate' => $pphRate,
            'pph_amount' => $pphAmount,
            'net_received_amount' => $netReceivedAmount,
        ];
    }
}
