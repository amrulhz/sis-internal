<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\RelationManagers\ConfirmationsRelationManager;
use App\Filament\Resources\Invoices\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Invoices\RelationManagers\ParticipantsRelationManager;
use App\Filament\Resources\Invoices\RelationManagers\PaymentsRelationManager;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Invoice';

    protected static ?string $modelLabel = 'Invoice';

    protected static ?string $pluralModelLabel = 'Invoice';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'invoice_number';

    public static function getGloballySearchableAttributes(): array
    {
        return ['invoice_number', 'institution.name', 'customer.name'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['institution:id,name', 'customer:id,name']);
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Invoice $record */
        $party = $record->institution?->name ?? $record->customer?->name;
        $status = match ($record->status) {
            'draft' => 'Draf',
            'open' => 'Tagihan Terkirim',
            'paid' => 'Lunas',
            'cancelled' => 'Dibatalkan',
            default => (string) $record->status,
        };

        return array_filter([
            'Pihak' => $party,
            'Status' => $status,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Tagihan')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('invoice_number')->label('Nomor Invoice')->disabledOn('edit')->maxLength(64),
                    Select::make('category')
                        ->label('Kategori')
                        ->options([
                            'pendaftaran' => 'Pendaftaran',
                            'cus' => 'Cetak Ulang Sertifikat',
                        ])
                        ->default('pendaftaran')
                        ->required(),
                    Select::make('payment_type')
                        ->label('Tipe Pembayaran')
                        ->options([
                            'perusahaan' => 'Perusahaan',
                            'pribadi' => 'Pribadi',
                        ])
                        ->default('perusahaan')
                        ->live()
                        ->required(),
                    Select::make('billing_basis')
                        ->label('Dasar Tagihan')
                        ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Menentukan pengelompokan baris item tagihan: per bidang kompetensi atau per skema sertifikasi.')
                        ->options([
                            'bidang' => 'Per Bidang Kompetensi',
                            'skema' => 'Per Skema Sertifikasi',
                        ])
                        ->default('bidang'),
                    Select::make('activity_id')->label('Kegiatan')->relationship('activity', 'name')->searchable(),
                    Select::make('field_of_test_id')->label('Bidang Uji')->relationship('fieldOfTest', 'name')->required(),
                    DateTimePicker::make('issued_at')->label('Tanggal Tagihan')->required(),
                    DateTimePicker::make('due_at')->label('Jatuh Tempo')->required(),
                ]),
            Section::make('Pihak Tertagih')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('institution_id')
                        ->label('Institusi')
                        ->relationship('institution', 'name')
                        ->searchable()
                        ->visible(fn (Get $get): bool => ($get('payment_type') ?? 'perusahaan') === 'perusahaan'),
                    Select::make('pic_id')
                        ->label('PIC')
                        ->relationship('pic', 'name')
                        ->searchable()
                        ->visible(fn (Get $get): bool => ($get('payment_type') ?? 'perusahaan') === 'perusahaan'),
                    Select::make('customer_partner_id')
                        ->label('Customer (Pribadi)')
                        ->relationship('customer', 'name')
                        ->searchable()
                        ->visible(fn (Get $get): bool => $get('payment_type') === 'pribadi'),
                ]),
            Section::make('Rincian Biaya & Pajak')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('tax_scheme_id')->label('Skema Pajak')->relationship('taxScheme', 'name'),
                    Toggle::make('is_batch_fee')
                        ->label('Biaya per Batch')
                        ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Aktifkan jika biaya dihitung per batch kegiatan, bukan per peserta.'),
                    TextInput::make('subtotal')->label('Subtotal')->numeric()->default(0),
                    TextInput::make('admin_fee')->label('Biaya Admin Tambahan')->numeric()->default(0),
                    TextInput::make('discount_amount')->label('Diskon')->numeric()->default(0),
                    TextInput::make('tax_base_amount')
                        ->label('DPP (Dasar Pengenaan Pajak)')
                        ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Rumus CR resmi: Subtotal + Biaya Admin − Diskon. PPN 11% dihitung dari nilai DPP ini.')
                        ->numeric()
                        ->disabled(),
                    TextInput::make('ppn_rate')->label('PPN (%)')->numeric()->disabled(),
                    TextInput::make('ppn_amount')->label('PPN (Rp)')->numeric()->disabled(),
                    TextInput::make('pph_amount')->label('PPh (Rp)')->numeric()->disabled(),
                    TextInput::make('total_amount')->label('Total Tagihan')->numeric()->disabled(),
                    TextInput::make('net_received_amount')
                        ->label('Net Diterima')
                        ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Total Tagihan dikurangi potongan PPh (bila dipotong institusi).')
                        ->numeric()
                        ->disabled(),
                ]),
            Section::make('Status & Catatan')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('status')
                        ->label('Status')
                        ->options([
                            'draft' => 'Draf',
                            'open' => 'Tagihan Terkirim',
                            'paid' => 'Lunas',
                            'cancelled' => 'Dibatalkan',
                        ])
                        ->default('draft'),
                    Textarea::make('reason')->label('Catatan')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'institution:id,name',
                'customer:id,name',
                'fieldOfTest:id,code,name',
            ]))
            ->columns([
                TextColumn::make('invoice_number')
                    ->label(UiHelper::header('No. Invoice', 'Nomor tagihan resmi. Klik untuk menyalin.'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('No. invoice disalin')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('issued_at')
                    ->label('Tgl Tagihan')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('institution.name')
                    ->label('Tagihan Kepada')
                    ->state(fn (Invoice $record): string => $record->institution?->name ?? $record->customer?->name ?? '—')
                    ->weight(FontWeight::SemiBold)
                    ->limit(22)
                    ->tooltip(fn (Invoice $record): ?string => $record->institution?->name ?? $record->customer?->name)
                    ->searchable(),
                TextColumn::make('fieldOfTest.code')
                    ->label(UiHelper::header('Bidang', 'Bidang uji yang ditagihkan pada invoice ini.'))
                    ->badge(),
                TextColumn::make('payment_type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'perusahaan' => 'Perusahaan',
                        'pribadi' => 'Pribadi',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => $state === 'perusahaan' ? 'info' : 'gray'),
                TextColumn::make('total_amount')
                    ->label(UiHelper::header('Total Tagihan', 'Total akhir setelah Biaya Admin, Diskon, dan PPN 11% (CR resmi).'))
                    ->money('IDR')
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End),
                TextColumn::make('due_at')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'paid' => 'Lunas',
                        'open' => 'Terkirim',
                        'cancelled' => 'Dibatalkan',
                        'draft' => 'Draf',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'paid' => 'success',
                        'open' => 'info',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draf',
                        'open' => 'Tagihan Terkirim',
                        'paid' => 'Lunas',
                        'cancelled' => 'Dibatalkan',
                    ]),
                SelectFilter::make('payment_type')
                    ->label('Tipe')
                    ->options([
                        'perusahaan' => 'Perusahaan',
                        'pribadi' => 'Pribadi',
                    ]),
                SelectFilter::make('field_of_test_id')
                    ->label('Bidang Uji')
                    ->relationship('fieldOfTest', 'name'),
            ])
            ->recordActions([
                UiHelper::editAction('Edit invoice'),
                UiHelper::actionGroup([
                    Action::make('recalculate')
                        ->label('Hitung Ulang Pajak')
                        ->icon('heroicon-o-calculator')
                        ->color('info')
                        ->action(function (Invoice $record, InvoiceService $service): void {
                            $updated = $service->recalculate($record);
                            Notification::make()
                                ->title('Pajak dihitung ulang (CR resmi)')
                                ->body('DPP: Rp '.number_format($updated->tax_base_amount, 0, ',', '.').' | Total: Rp '.number_format($updated->total_amount, 0, ',', '.'))
                                ->success()
                                ->send();
                        }),
                    Action::make('print')
                        ->label('Cetak PDF / HTML')
                        ->icon('heroicon-o-printer')
                        ->url(fn (Invoice $record): string => route('invoices.print', ['invoice' => $record->id]))
                        ->openUrlInNewTab(),
                ], 'Aksi', 'Aksi invoice'),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            ParticipantsRelationManager::class,
            ConfirmationsRelationManager::class,
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'create' => CreateInvoice::route('/create'),
            'edit' => EditInvoice::route('/{record}/edit'),
        ];
    }
}
