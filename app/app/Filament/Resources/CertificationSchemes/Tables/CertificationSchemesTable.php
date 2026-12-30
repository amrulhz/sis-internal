<?php

namespace App\Filament\Resources\CertificationSchemes\Tables;

use App\Support\UiHelper;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CertificationSchemesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(UiHelper::header('Kode', 'Kode singkat skema sertifikasi.'))
                    ->fontFamily(FontFamily::Mono)
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('name')
                    ->label('Nama Skema')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->limit(44)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('fieldOfTest.code')->label('Bidang')->badge(),
                TextColumn::make('kkniLevel.code')
                    ->label(UiHelper::header('KKNI', 'Jenjang Kualifikasi Kerja Nasional Indonesia untuk skema ini.'))
                    ->placeholder('—'),
                TextColumn::make('priority')
                    ->label(UiHelper::header('Prioritas', 'Urutan prioritas penempatan saat alokasi kursi otomatis dilakukan.'))
                    ->alignment(Alignment::Center)
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('field_of_test_id')->label('Bidang Uji')->relationship('fieldOfTest', 'name'),
            ])
            ->recordActions([
                UiHelper::editAction('Edit skema sertifikasi'),
            ]);
    }
}
