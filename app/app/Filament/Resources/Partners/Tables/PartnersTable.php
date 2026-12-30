<?php

namespace App\Filament\Resources\Partners\Tables;

use App\Filament\Actions\PortalAccountActions;
use App\Models\Partner;
use App\Support\UiHelper;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'institution:id,name,alias',
                'city:id,name',
            ]))
            ->columns([
                TextColumn::make('nia')
                    ->label(UiHelper::header('NIA', 'Nomor Induk Asesi unik 7 digit. Klik untuk menyalin.'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('NIA disalin')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('nik')
                    ->label('NIK')
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('NIK disalin')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(18)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->limit(17)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('category')
                    ->label(UiHelper::header('Kategori', 'Peran kontak: Asesi (peserta uji), Asesor (penguji), atau Tenaga Ahli.'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'asesi' => 'Asesi',
                        'asesor' => 'Asesor',
                        'expert' => 'Tenaga Ahli',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'asesi' => 'primary',
                        'asesor' => 'success',
                        'expert' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('institution.name')
                    ->label('Institusi')
                    ->limit(15)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('city.name')
                    ->label('Kota')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('personal_mobile')
                    ->label('No. HP')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('must_reset_password')
                    ->label(UiHelper::header('Akun Portal', 'Siap Login = sudah punya password portal; Wajib Reset = perlu aktivasi atau setel password baru.'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Wajib Reset' : 'Siap Login')
                    ->icon(fn (bool $state): Heroicon => $state ? Heroicon::OutlinedKey : Heroicon::OutlinedCheckCircle)
                    ->color(fn (bool $state): string => $state ? 'warning' : 'success'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options([
                        'asesi' => 'Asesi',
                        'asesor' => 'Asesor',
                        'expert' => 'Tenaga Ahli',
                    ]),
                SelectFilter::make('institution_id')
                    ->label('Institusi')
                    ->relationship('institution', 'name')
                    ->searchable(),
                TernaryFilter::make('must_reset_password')
                    ->label('Status Akun Portal')
                    ->placeholder('Semua')
                    ->trueLabel('Wajib Reset')
                    ->falseLabel('Siap Login'),
            ])
            ->recordActions([
                UiHelper::editAction('Edit profil peserta'),
                UiHelper::actionGroup(
                    PortalAccountActions::all(),
                    'Akun',
                    'Kelola password & aktivasi portal',
                    'warning',
                    Heroicon::OutlinedKey,
                ),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }
}
