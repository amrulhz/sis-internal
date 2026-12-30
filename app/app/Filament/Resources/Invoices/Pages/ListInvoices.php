<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'draft' => Tab::make('Draf')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'draft')),
            'open' => Tab::make('Tagihan Terkirim')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'open')),
            'paid' => Tab::make('Lunas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'paid')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            UiHelper::pageHelpAction(
                'Panduan Invoice',
                'Kelola tagihan perusahaan maupun pribadi beserta perhitungan pajak sesuai rumus Change Request (CR) resmi LSPP.',
                [
                    'Rumus PPN 11% (CR Resmi)' => 'DPP = Subtotal + Biaya Admin − Diskon. PPN 11% dihitung dari DPP, sehingga Total = DPP + PPN.',
                    'Hitung Ulang & Cetak' => 'Klik ikon tiga titik (⋮) untuk menghitung ulang pajak atau mencetak invoice.',
                    'Tagihan Kepada' => 'Menampilkan nama institusi untuk tagihan perusahaan, atau nama peserta untuk tagihan pribadi.',
                ],
            ),
            CreateAction::make(),
        ];
    }
}
