<?php

namespace App\Filament\Resources\CertificationSchemes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CertificationSchemeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Skema')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('code')->label('Kode')->maxLength(64),
                        TextInput::make('schema_number')->label('No. Skema')->maxLength(255),
                        TextInput::make('name')->label('Nama Skema')->required()->maxLength(255)->columnSpanFull(),
                        Select::make('field_of_test_id')->label('Bidang Uji')->relationship('fieldOfTest', 'name')->searchable(),
                        Select::make('kkni_level_id')->label('KKNI')->relationship('kkniLevel', 'name'),
                        TextInput::make('level')->label('Level')->maxLength(128),
                        TextInput::make('priority')->label('Prioritas')->numeric()->default(0),
                    ]),
                Section::make('Klasifikasi & Status')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('is_conventional')->label('Konvensional'),
                        Toggle::make('is_syariah')->label('Syariah'),
                        Toggle::make('is_fast_track')
                            ->label('Fast Track')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Aktifkan jika skema ini mendukung jalur sertifikasi percepatan (fast track).'),
                        Toggle::make('is_active')->label('Aktif')->default(true),
                    ]),
            ]);
    }
}
