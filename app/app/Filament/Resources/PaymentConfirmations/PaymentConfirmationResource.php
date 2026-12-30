<?php

namespace App\Filament\Resources\PaymentConfirmations;

use App\Filament\Resources\PaymentConfirmations\Pages\ManagePaymentConfirmations;
use App\Models\PaymentConfirmation;
use App\Services\InvoiceService;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PaymentConfirmationResource extends Resource
{
    protected static ?string $model = PaymentConfirmation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Konfirmasi Pembayaran';

    protected static ?string $modelLabel = 'Konfirmasi Pembayaran';

    protected static ?string $pluralModelLabel = 'Konfirmasi Pembayaran';

    public static function getNavigationBadge(): ?string
    {
        $count = PaymentConfirmation::query()->where('status', 'uploaded')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Konfirmasi pembayaran menunggu verifikasi';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['invoice:id,invoice_number,status', 'pic:id,name', 'partner:id,name']))
            ->columns([
                TextColumn::make('invoice.invoice_number')
                    ->label(UiHelper::header('No. Invoice', 'Nomor invoice yang dikonfirmasi pembayarannya. Klik untuk menyalin.'))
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
                IconColumn::make('withhold_pph')
                    ->label(UiHelper::header('PPh', 'Menandakan pembayaran disertai pemotongan PPh oleh institusi.'))
                    ->alignment(Alignment::Center)
                    ->boolean(),
                TextColumn::make('reference_no')
                    ->label('Referensi')
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->limit(20)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('sender_bank_name')
                    ->label('Bank Pengirim')
                    ->limit(18)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'accepted' => 'Diterima',
                        'cancelled' => 'Dibatalkan',
                        'uploaded' => 'Diunggah',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'accepted' => 'success',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'uploaded' => 'Diunggah',
                        'accepted' => 'Diterima',
                        'cancelled' => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                UiHelper::tableAction('print', 'Cetak', Heroicon::OutlinedPrinter, 'gray', 'Cetak bukti konfirmasi')
                    ->url(fn (PaymentConfirmation $record): string => route('payment-confirmations.print', ['confirmation' => $record->id]))
                    ->openUrlInNewTab(),
                UiHelper::actionGroup([
                    Action::make('accept')
                        ->label('Terima Konfirmasi')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (PaymentConfirmation $record): bool => $record->status === 'uploaded')
                        ->requiresConfirmation()
                        ->action(function (PaymentConfirmation $record, InvoiceService $service): void {
                            $service->acceptPaymentConfirmation($record);
                            Notification::make()->title('Konfirmasi diterima.')->success()->send();
                        }),
                    Action::make('cancel')
                        ->label('Batalkan')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->visible(fn (PaymentConfirmation $record): bool => $record->status === 'uploaded')
                        ->requiresConfirmation()
                        ->action(fn (PaymentConfirmation $record) => $record->update(['status' => 'cancelled'])),
                ], 'Aksi', 'Terima atau batalkan konfirmasi'),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return ['index' => ManagePaymentConfirmations::route('/')];
    }
}
