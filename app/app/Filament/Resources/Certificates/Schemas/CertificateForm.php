<?php

namespace App\Filament\Resources\Certificates\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CertificateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Sertifikat')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('code')->label('Nomor Sertifikat')->maxLength(255),
                        TextInput::make('reg_number')->label('Nomor Registrasi')->maxLength(255),
                        Select::make('certificate_type')
                            ->label('Jenis Sertifikat')
                            ->options([
                                'kompetensi' => 'Uji Kompetensi',
                                'refreshment' => 'Refreshment',
                                'perpanjangan' => 'Perpanjangan',
                                'metodologi' => 'Metodologi',
                                'gelar_profesi' => 'Gelar Profesi',
                            ]),
                        TextInput::make('blanko_number')
                            ->label('No. Blanko BNSP')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Nomor seri blanko fisik sertifikat dari BNSP.')
                            ->maxLength(64),
                        TextInput::make('verification_token')
                            ->label('Token Verifikasi (UUID)')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Kode unik untuk QR verifikasi publik. Dibuat otomatis oleh sistem.')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),
                Section::make('Peserta & Skema')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('partner_id')
                            ->label('Peserta Uji')
                            ->relationship('partner', 'name')
                            ->searchable()
                            ->required(),
                        Select::make('institution_id')
                            ->label('Institusi')
                            ->relationship('institution', 'name')
                            ->searchable(),
                        Select::make('certification_scheme_id')
                            ->label('Skema Sertifikasi')
                            ->relationship('certificationScheme', 'name')
                            ->searchable()
                            ->required(),
                        Select::make('field_of_test_id')
                            ->label('Bidang Uji')
                            ->relationship('fieldOfTest', 'name')
                            ->searchable(),
                    ]),
                Section::make('Masa Berlaku & Status')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        DateTimePicker::make('exam_at')->label('Tanggal Ujian'),
                        DatePicker::make('sk_date')->label('Tanggal SK'),
                        DatePicker::make('expires_at')->label('Berlaku Sampai'),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draf',
                                'released' => 'Diterbitkan',
                                'expired' => 'Kadaluarsa',
                                'cancelled' => 'Dibatalkan',
                            ])
                            ->required(),
                        Toggle::make('has_date_anomaly')
                            ->label('Anomali Tanggal (Legacy)')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Aktif jika tanggal SK/kadaluarsa pada data Odoo tidak wajar.'),
                        Toggle::make('is_active')->label('Aktif')->default(true),
                    ]),
            ]);
    }
}
