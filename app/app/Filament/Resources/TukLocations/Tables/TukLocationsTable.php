<?php

namespace App\Filament\Resources\TukLocations\Tables;

use App\Support\UiHelper;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TukLocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(UiHelper::header('Kode', 'Kode identifikasi Tempat Uji Kompetensi (TUK).'))
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('name')
                    ->label('Nama TUK')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('city.name')->label('Kota')->searchable()->placeholder('—'),
                TextColumn::make('province.name')->label('Provinsi')->placeholder('—'),
                TextColumn::make('total_quota')
                    ->label(UiHelper::header('Kuota', 'Total kapasitas kursi seluruh ruangan di TUK ini.'))
                    ->alignment(Alignment::Center)
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('province_id')->label('Provinsi')->relationship('province', 'name')->searchable(),
            ])
            ->recordActions([
                UiHelper::editAction('Edit TUK'),
            ]);
    }
}
