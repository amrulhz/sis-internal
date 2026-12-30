<?php

namespace App\Filament\Resources\Institutions\Tables;

use App\Support\UiHelper;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InstitutionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(UiHelper::header('Kode', 'Kode unik institusi untuk referensi internal dan penagihan.'))
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('name')
                    ->label('Nama Institusi')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('alias')
                    ->label(UiHelper::header('Alias', 'Nama singkat institusi yang sering dipakai pada laporan dan pencarian.'))
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('institutionType.name')
                    ->label('Tipe')
                    ->placeholder('—'),
                TextColumn::make('taxScheme.code')
                    ->label(UiHelper::header('Pajak', 'Skema pajak default yang diterapkan saat membuat invoice untuk institusi ini.'))
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('city.name')
                    ->label('Kota')
                    ->placeholder('—'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('institution_type_id')->label('Tipe')->relationship('institutionType', 'name'),
                SelectFilter::make('tax_scheme_id')->label('Skema Pajak')->relationship('taxScheme', 'name'),
            ])
            ->recordActions([
                UiHelper::editAction('Edit institusi'),
            ]);
    }
}
