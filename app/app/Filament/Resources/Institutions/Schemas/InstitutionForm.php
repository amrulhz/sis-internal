<?php

namespace App\Filament\Resources\Institutions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class InstitutionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')->label('Kode')->maxLength(64),
                TextInput::make('name')->label('Nama Institusi')->required()->maxLength(255),
                TextInput::make('alias')
                    ->label('Alias')
                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Nama singkat institusi (mis. MANDIRI, BCA, BRI).')
                    ->maxLength(255),
                TextInput::make('code_kbli')
                    ->label('Kode KBLI')
                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Klasifikasi Baku Lapangan Usaha Indonesia untuk pelaporan.')
                    ->maxLength(64),
                Select::make('institution_type_id')->label('Tipe Institusi')->relationship('institutionType', 'name'),
                Select::make('tax_scheme_id')
                    ->label('Skema Pajak')
                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Skema pajak default yang dipakai otomatis pada invoice institusi ini.')
                    ->relationship('taxScheme', 'name'),
                Select::make('city_id')->label('Kota')->relationship('city', 'name')->searchable(),
                Select::make('province_id')->label('Provinsi')->relationship('province', 'name')->searchable(),
                TextInput::make('phone')->label('Telepon')->maxLength(64),
                Textarea::make('street')->label('Alamat')->rows(2),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }
}
