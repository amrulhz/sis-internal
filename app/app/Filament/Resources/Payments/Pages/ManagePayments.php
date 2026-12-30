<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use App\Support\UiHelper;
use Filament\Resources\Pages\ManageRecords;

class ManagePayments extends ManageRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Pembayaran',
                'Rekam jejak seluruh pembayaran yang telah diterima dan terhubung ke invoice.',
                [
                    'Sumber Data' => 'Pembayaran tercatat otomatis ketika konfirmasi pembayaran diverifikasi dan diterima.',
                    'Pencarian' => 'Cari berdasarkan nomor invoice atau nomor referensi transfer.',
                ],
            ),
        ];
    }
}
