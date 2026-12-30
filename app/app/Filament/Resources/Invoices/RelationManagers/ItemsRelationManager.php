<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Rincian Item';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('certification_scheme_id')
                ->label('Skema Sertifikasi')
                ->relationship('certificationScheme', 'name')
                ->searchable()
                ->required(),
            TextInput::make('quantity')->label('Qty')->numeric()->default(1)->required(),
            TextInput::make('unit_price')->label('Harga Satuan')->numeric()->required(),
            Toggle::make('is_batch_fee')->label('Biaya per Batch'),
            Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('certificationScheme.name')->label('Skema')->limit(36),
                TextColumn::make('quantity')->label('Qty')->numeric(),
                TextColumn::make('unit_price')->label('Harga')->money('IDR'),
                IconColumn::make('is_batch_fee')->label('Batch')->boolean(),
                TextColumn::make('subtotal')->label('Subtotal')->money('IDR'),
            ])
            ->headerActions([
                CreateAction::make()->after(function (RelationManager $livewire): void {
                    /** @var Invoice $invoice */
                    $invoice = $livewire->getOwnerRecord();
                    app(InvoiceService::class)->recalculate($invoice);
                }),
            ])
            ->recordActions([
                UiHelper::editAction('Edit item invoice')->after(function (RelationManager $livewire): void {
                    /** @var Invoice $invoice */
                    $invoice = $livewire->getOwnerRecord();
                    app(InvoiceService::class)->recalculate($invoice);
                }),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus item invoice')->after(function (RelationManager $livewire): void {
                        /** @var Invoice $invoice */
                        $invoice = $livewire->getOwnerRecord();
                        app(InvoiceService::class)->recalculate($invoice);
                    }),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
