<?php

namespace App\Filament\Resources\AppNotifications;

use App\Filament\Resources\AppNotifications\Pages\ManageAppNotifications;
use App\Models\AppNotification;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class AppNotificationResource extends Resource
{
    protected static ?string $model = AppNotification::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected static string|UnitEnum|null $navigationGroup = 'Notifikasi';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Notifikasi Aplikasi';

    protected static ?string $modelLabel = 'Notifikasi';

    protected static ?string $pluralModelLabel = 'Notifikasi Aplikasi';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['partner:id,name', 'pic:id,name']))
            ->columns([
                TextColumn::make('sent_at')->label('Tanggal')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('type')
                    ->label(UiHelper::header('Tipe', 'Kategori notifikasi sistem (Pendaftaran, Ujian, atau Pembayaran).'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'register' => 'Pendaftaran',
                        'test' => 'Ujian',
                        'payment' => 'Pembayaran',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'register' => 'primary',
                        'test' => 'info',
                        'payment' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('title')
                    ->label('Judul')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(36)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('partner.name')
                    ->label('Asesi')
                    ->limit(24)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('pic.name')
                    ->label('PIC')
                    ->limit(24)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                IconColumn::make('is_read')
                    ->label('Dibaca')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->options([
                        'register' => 'Pendaftaran',
                        'test' => 'Ujian',
                        'payment' => 'Pembayaran',
                    ]),
                TernaryFilter::make('is_read')->label('Sudah Dibaca'),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return ['index' => ManageAppNotifications::route('/')];
    }
}
