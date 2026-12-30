<?php

namespace App\Filament\Resources\ExamBlueprints\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExamBlueprintForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Skema Uji')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('code')->label('Kode Skema Uji')->required()->maxLength(32),
                    Select::make('certification_scheme_id')
                        ->label('Skema Sertifikasi')
                        ->relationship('certificationScheme', 'name')
                        ->searchable()
                        ->required(),
                    TextInput::make('duration_hours')->label('Durasi (Jam)')->numeric()->default(1.0)->required(),
                    TextInput::make('standard_score')
                        ->label('Standar Nilai')
                        ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Nilai minimum kelulusan untuk skema uji ini (default 66).')
                        ->numeric()
                        ->default(66)
                        ->required(),
                    TextInput::make('min_questions')->label('Minimum Soal')->numeric(),
                    TextInput::make('questions_per_session')->label('Jumlah Soal per Sesi')->numeric()->default(60)->required(),
                    Select::make('sector')
                        ->label('Sektor')
                        ->options([
                            1 => 'Syariah',
                            2 => 'Konvensional',
                        ])
                        ->default(2),
                    Select::make('status')
                        ->label('Status')
                        ->options([
                            'draft' => 'Draft',
                            'confirmed' => 'Confirmed',
                            'approved' => 'Approved',
                        ])
                        ->default('draft')
                        ->required(),
                ]),
            Section::make('Pengaturan Soal & Ketentuan')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('randomize_questions')->label('Acak Pertanyaan')->default(true),
                    Toggle::make('randomize_answers')->label('Acak Opsi Jawaban')->default(true),
                    Toggle::make('has_active_composition')
                        ->label('Punya Komposisi Aktif')
                        ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Diperbarui otomatis saat komposisi soal disetujui/diaktifkan.')
                        ->disabled(),
                    Toggle::make('is_active')->label('Aktif')->default(true),
                    RichEditor::make('terms_html')->label('Ketentuan Umum')->columnSpanFull(),
                ]),
        ]);
    }
}
