<?php

namespace App\Filament\Resources\Payments;

use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Models\Payment;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Pembayaran';

    protected static ?string $modelLabel = 'Pembayaran';

    protected static ?string $pluralModelLabel = 'Pembayaran';

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('invoice:id,invoice_number'))
            ->columns([
                TextColumn::make('invoice.invoice_number')
                    ->label(UiHelper::header('No. Invoice', 'Nomor invoice terkait transaksi pembayaran ini. Klik untuk menyalin.'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('No. invoice disalin')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('paid_at')->label('Tgl Bayar')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End)
                    ->money('IDR'),
                TextColumn::make('method')
                    ->label('Metode')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('gateway_transaction_id')
                    ->label('Tx ID')
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('Tx ID disalin')
                    ->searchable()
                    ->limit(24)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('gateway_status')
                    ->label('Status Gateway')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'success' => 'Sukses',
                        'fail' => 'Gagal',
                        'pending' => 'Menunggu',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'success' => 'success',
                        'fail' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'success' => 'Sukses',
                        'pending' => 'Menunggu',
                        'fail' => 'Gagal',
                    ]),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return ['index' => ManagePayments::route('/')];
    }
}
