<?php

namespace App\Filament\Resources\TaxSchemes\Pages;

use App\Filament\Resources\TaxSchemes\TaxSchemeResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ListTaxSchemes extends ManageRecords
{
    protected static string $resource = TaxSchemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Skema Pajak',
                'Konfigurasi tarif PPN dan PPh yang digunakan pada perhitungan invoice.',
                [
                    'Rumus CR Resmi' => 'PPN 11% dihitung dari DPP = Subtotal + Biaya Admin − Diskon.',
                    'Pemakaian' => 'Pilih skema pajak yang sesuai pada tiap invoice sebelum menghitung ulang total.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
