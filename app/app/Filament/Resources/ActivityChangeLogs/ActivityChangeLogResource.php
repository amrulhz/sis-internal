<?php

namespace App\Filament\Resources\ActivityChangeLogs;

use App\Filament\Resources\ActivityChangeLogs\Pages\ListActivityChangeLogs;
use App\Models\ActivityChangeLog;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ActivityChangeLogResource extends Resource
{
    protected static ?string $model = ActivityChangeLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Kegiatan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Log Cancel / Reschedule';

    protected static ?string $modelLabel = 'Log Perubahan Kegiatan';

    protected static ?string $pluralModelLabel = 'Log Cancel / Reschedule';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'partner:id,nia,name',
                'oldActivity:id,name',
                'newActivity:id,name',
                'certificationScheme:id,name',
                'performedBy:id,name',
            ]))
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('change_type')
                    ->label(UiHelper::header('Tipe', 'Jenis perubahan peserta: Batal / Gugur atau Reschedule ke sesi lain.'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'cancel' => 'Batal / Gugur',
                        'reschedule' => 'Reschedule',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => $state === 'cancel' ? 'danger' : 'warning'),
                TextColumn::make('partner.nia')
                    ->label('NIA')
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('partner.name')
                    ->label('Peserta')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(28)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('oldActivity.name')
                    ->label('Kegiatan Asal')
                    ->limit(26)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('newActivity.name')
                    ->label('Kegiatan Tujuan')
                    ->limit(26)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('certificationScheme.name')
                    ->label('Skema')
                    ->limit(24)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('performedBy.name')
                    ->label('Oleh')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('change_type')
                    ->label('Tipe')
                    ->options([
                        'cancel' => 'Batal / Gugur',
                        'reschedule' => 'Reschedule',
                    ]),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityChangeLogs::route('/'),
        ];
    }
}
