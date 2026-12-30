<?php

namespace App\Filament\Resources\Activities\Schemas;

use App\Models\Activity;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        $isReconstructed = fn (?Activity $record): bool => $record !== null
            && str_starts_with((string) $record->name, '[REKONSTRUKSI EXCEL]');

        return $schema
            ->components([
                Section::make('Informasi Kegiatan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label('Judul Kegiatan')->required()->maxLength(255)->columnSpanFull(),
                        DateTimePicker::make('exam_at')->label('Tanggal Uji')->required(),
                        DateTimePicker::make('registration_open_at')->label('Tanggal Buka Pendaftaran'),
                        Select::make('activity_type')
                            ->label('Tipe Kegiatan')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Uji Kompetensi untuk sertifikasi reguler; Sertifikasi Ulang untuk refreshment/perpanjangan.')
                            ->options([
                                'register' => 'Uji Kompetensi',
                                'refreshment' => 'Sertifikasi Ulang',
                            ])
                            ->default('register')
                            ->live()
                            ->required(),
                        Select::make('visibility')
                            ->label('Jenis Kegiatan')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Publik tampil di portal peserta untuk pendaftaran mandiri; Privat hanya dikelola internal/PIC.')
                            ->options([
                                'public' => 'Publik',
                                'private' => 'Privat',
                            ])
                            ->default('public'),
                        Select::make('refreshment_category')
                            ->label('Kategori Sertifikasi Ulang')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Khusus kegiatan Sertifikasi Ulang / Refreshment.')
                            ->options([
                                'full_in_house' => 'Fully Inhouse',
                                'semi_inhouse' => 'Semi Inhouse',
                                'public' => 'Publik',
                                'swakelola' => 'Swakelola',
                                'perpanjangan' => 'Perpanjangan',
                            ])
                            ->visible(fn (Get $get): bool => $get('activity_type') === 'refreshment'),
                    ]),
                Section::make('Lokasi & Penyelenggara')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('organizer_institution_id')
                            ->label('Penyelenggara')
                            ->relationship('organizer', 'name')
                            ->searchable(),
                        TextInput::make('coordinator_name')->label('Koordinator')->maxLength(128),
                        Select::make('city_id')
                            ->label('Kota')
                            ->relationship('city', 'name')
                            ->searchable()
                            ->required(fn (?Activity $record): bool => ! $isReconstructed($record)),
                        Select::make('tuk_location_id')
                            ->label('Tempat Uji Kompetensi (TUK)')
                            ->relationship('tukLocation', 'name')
                            ->searchable()
                            ->required(fn (?Activity $record): bool => ! $isReconstructed($record)),
                        Select::make('host_tuk_location_id')
                            ->label('Host TUK')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'TUK induk atau tuan rumah apabila berbeda dari TUK pelaksanaan.')
                            ->relationship('hostTukLocation', 'name')
                            ->searchable(),
                    ]),
                Section::make('Pelaporan BNSP & Status')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('budget_source_code')
                            ->label('Kode Sumber Anggaran')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Kode pelaporan BNSP. Default 4 = Biaya Mandiri / Perusahaan.')
                            ->default('4')
                            ->maxLength(8)
                            ->required(),
                        TextInput::make('ministry_code')
                            ->label('Kode Kementerian')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Kode kementerian untuk pelaporan BNSP (default 100).')
                            ->default('100')
                            ->maxLength(8)
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Draf = masih disiapkan; Disetujui = siap dilaksanakan; Dibatalkan = tidak jadi berjalan.')
                            ->options([
                                'draft' => 'Draf',
                                'approved' => 'Disetujui',
                                'cancelled' => 'Dibatalkan',
                            ])
                            ->default('draft')
                            ->required(),
                        Toggle::make('is_active')->label('Aktif')->default(true),
                    ]),
            ]);
    }
}
