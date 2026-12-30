<?php

namespace App\Filament\Resources\Partners\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Utama')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('category')
                            ->label('Kategori')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Tentukan peran kontak: Asesi (peserta uji), Asesor (penguji), atau Tenaga Ahli.')
                            ->options([
                                'asesi' => 'Asesi (Peserta Uji)',
                                'asesor' => 'Asesor',
                                'expert' => 'Tenaga Ahli',
                            ])
                            ->live()
                            ->required(),
                        TextInput::make('nia')
                            ->label('NIA')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Nomor Induk Asesi 7 digit unik. Digunakan sebagai identitas login portal.')
                            ->maxLength(64),
                        TextInput::make('name')->label('Nama Lengkap')->required()->maxLength(255),
                        TextInput::make('nik')
                            ->label('NIK')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Nomor Induk Kependudukan 16 digit angka sesuai KTP.')
                            ->maxLength(64),
                        TextInput::make('npwp')->label('NPWP')->maxLength(64),
                        TextInput::make('no_met')
                            ->label('No. MET (Asesor)')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Nomor registrasi asesor BNSP (khusus Asesor).')
                            ->visible(fn (Get $get): bool => $get('category') === 'asesor')
                            ->maxLength(64),
                        TextInput::make('pob')->label('Tempat Lahir')->maxLength(255),
                        DatePicker::make('dob')->label('Tanggal Lahir'),
                        Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options([
                                'Laki-laki' => 'Laki-laki',
                                'Perempuan' => 'Perempuan',
                            ]),
                    ]),
                Section::make('Kontak & Alamat')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('email')->label('Email')->email()->maxLength(255),
                        TextInput::make('personal_mobile')->label('No. HP Pribadi')->maxLength(64),
                        TextInput::make('work_phone')->label('Telepon Kantor')->maxLength(64),
                        Textarea::make('street')->label('Alamat')->rows(2)->columnSpanFull(),
                    ]),
                Section::make('Institusi & Pekerjaan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('institution_id')
                            ->label('Institusi')
                            ->relationship('institution', 'name')
                            ->searchable(),
                        Select::make('participant_type_id')
                            ->label('Tipe Asesi')
                            ->relationship('participantType', 'name'),
                        Select::make('last_education_id')
                            ->label('Pendidikan Terakhir')
                            ->relationship('lastEducation', 'name'),
                        Select::make('current_job_classification_id')
                            ->label('Klasifikasi Pekerjaan')
                            ->relationship('currentJobClassification', 'name'),
                    ]),
                Section::make('Status & Akun Portal')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('must_reset_password')
                            ->label('Wajib Reset Password')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Jika aktif, peserta wajib aktivasi/reset password sebelum bisa login ke /portal.')
                            ->default(true),
                        Toggle::make('is_active')->label('Aktif')->default(true),
                    ]),
            ]);
    }
}
