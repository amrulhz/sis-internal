<?php

namespace App\Filament\Resources\TukLocations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TukLocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas & Lokasi')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('code')->label('Kode TUK')->maxLength(64),
                        TextInput::make('name')->label('Nama TUK')->required()->maxLength(255),
                        Select::make('province_id')->label('Provinsi')->relationship('province', 'name')->searchable(),
                        Select::make('city_id')->label('Kota')->relationship('city', 'name')->searchable(),
                        TextInput::make('phone')->label('Telepon')->maxLength(64),
                        TextInput::make('timezone')
                            ->label('Zona Waktu')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Contoh: Asia/Jakarta (WIB), Asia/Makassar (WITA), atau Asia/Jayapura (WIT).')
                            ->maxLength(64),
                        Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
                    ]),
                Section::make('Kuota & Legalitas')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('total_quota')->label('Total Kuota')->numeric()->default(0),
                        TextInput::make('sk_number')->label('No. SK')->maxLength(255),
                        DatePicker::make('tuk_date')->label('Tanggal TUK'),
                        Toggle::make('is_active')->label('Aktif')->default(true),
                    ]),
            ]);
    }
}
