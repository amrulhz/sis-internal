<?php

namespace App\Filament\Resources\ExamResults;

use App\Filament\Resources\ExamResults\Pages\CreateExamResult;
use App\Filament\Resources\ExamResults\Pages\EditExamResult;
use App\Filament\Resources\ExamResults\Pages\ListExamResults;
use App\Filament\Resources\ExamResults\RelationManagers\AnswersRelationManager;
use App\Models\ExamResult;
use App\Services\GradeTranscriptService;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ExamResultResource extends Resource
{
    protected static ?string $model = ExamResult::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Sertifikasi';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Hasil Uji';

    protected static ?string $modelLabel = 'Hasil Uji';

    protected static ?string $pluralModelLabel = 'Hasil Uji';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('activity_id')->label('Kegiatan')->relationship('activity', 'name')->searchable()->required(),
            Select::make('partner_id')->label('Peserta')->relationship('partner', 'name')->searchable()->required(),
            Select::make('certification_scheme_id')->label('Skema Sertifikasi')->relationship('certificationScheme', 'name')->searchable(),
            Select::make('exam_blueprint_id')->label('Skema Uji')->relationship('examBlueprint', 'code')->searchable(),
            TextInput::make('score')
                ->label('Nilai')
                ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Skor akhir peserta (skala 0–100).')
                ->numeric()
                ->required(),
            TextInput::make('standard_score')
                ->label('Standar Nilai')
                ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Ambang minimal lulus (passing score) sesuai skema uji.')
                ->numeric()
                ->default(66),
            TextInput::make('total_correct')->label('Benar')->numeric()->default(0),
            TextInput::make('total_wrong')->label('Salah')->numeric()->default(0),
            Select::make('status')
                ->label('Status')
                ->options([
                    'competent' => 'Kompeten',
                    'not_competent' => 'Belum Kompeten',
                    'absent' => 'Absen',
                    'rescheduled' => 'Dijadwalkan Ulang',
                    'not_continued' => 'Tidak Dilanjutkan',
                    'aborted' => 'Gugur',
                ])
                ->required(),
            Toggle::make('is_approved')
                ->label('Disetujui Komite')
                ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Aktifkan setelah hasil diputuskan sah oleh Komite Teknis.'),
            Toggle::make('is_visible')
                ->label('Tampilkan ke Peserta')
                ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Jika aktif, nilai & transkrip dapat dilihat peserta di /portal.'),
            Toggle::make('is_fast_track')->label('Fast Track'),
            Toggle::make('is_dpt')->label('DPT'),
            Toggle::make('has_score_anomaly')
                ->label('Anomali Nilai (>100)')
                ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Bendera otomatis dari migrasi jika skor lama melebihi 100.')
                ->disabled(),
            Textarea::make('notes')->label('Keterangan')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'partner:id,nia,nik,name',
                'activity:id,name',
                'certificationScheme:id,name',
            ]))
            ->columns([
                TextColumn::make('partner.nia')
                    ->label(UiHelper::header('NIA', 'Nomor Induk Asesi. Klik untuk menyalin.'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('NIA disalin')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('partner.nik')
                    ->label('NIK')
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('NIK disalin')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('partner.name')
                    ->label('Peserta')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(28)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('activity.name')
                    ->label('Kegiatan')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('certificationScheme.name')
                    ->label('Skema')
                    ->limit(28)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('score')
                    ->label(UiHelper::header('Nilai', 'Skor akhir ujian dibandingkan dengan standar nilai kelulusan.'))
                    ->numeric(2)
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End)
                    ->color(fn (ExamResult $record): string => (float) $record->score >= (float) ($record->standard_score ?? 0) ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('standard_score')
                    ->label('Standar')
                    ->numeric(0)
                    ->alignment(Alignment::End)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(UiHelper::header('Status', 'Keputusan kelulusan ujian kompetensi.'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'competent' => 'Kompeten',
                        'not_competent' => 'Belum Kompeten',
                        'absent' => 'Absen',
                        'rescheduled' => 'Dijadwalkan Ulang',
                        'not_continued' => 'Tidak Dilanjutkan',
                        'aborted' => 'Gugur',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'competent' => 'success',
                        'not_competent' => 'danger',
                        'rescheduled' => 'info',
                        'absent', 'aborted', 'not_continued' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_approved')
                    ->label(UiHelper::header('Komite', 'Menandakan hasil ujian sudah disetujui Komite Teknis.'))
                    ->alignment(Alignment::Center)
                    ->boolean(),
                IconColumn::make('is_dpt')
                    ->label(UiHelper::header('DPT', 'Daftar Pertanyaan Tertulis / Ujian Tertulis.'))
                    ->alignment(Alignment::Center)
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('has_score_anomaly')
                    ->label(UiHelper::header('Anomali', 'Nilai > 100 dari data legacy yang perlu diperiksa.'))
                    ->alignment(Alignment::Center)
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'competent' => 'Kompeten',
                        'not_competent' => 'Belum Kompeten',
                        'absent' => 'Absen',
                        'rescheduled' => 'Dijadwalkan Ulang',
                        'not_continued' => 'Tidak Dilanjutkan',
                        'aborted' => 'Gugur',
                    ]),
                TernaryFilter::make('is_dpt')->label('DPT'),
                TernaryFilter::make('is_approved')->label('Disetujui Komite'),
                TernaryFilter::make('is_fast_track')->label('Fast Track'),
                TernaryFilter::make('has_score_anomaly')->label('Anomali Nilai (>100)'),
            ])
            ->recordActions([
                UiHelper::editAction('Edit hasil uji'),
                UiHelper::actionGroup([
                    Action::make('generate_transcript')
                        ->label('Perbarui Transkrip')
                        ->icon('heroicon-o-document-text')
                        ->color('info')
                        ->action(function (ExamResult $record, GradeTranscriptService $service): void {
                            $transcript = $service->generateForExamResult($record);
                            if ($transcript === null) {
                                Notification::make()->title('Belum ada jawaban untuk dibuatkan transkrip.')->warning()->send();

                                return;
                            }
                            Notification::make()
                                ->title('Transkrip diperbarui')
                                ->body("Skor: {$transcript->overall_score} | Predikat: ".($transcript->predicate ?? '-'))
                                ->success()
                                ->send();
                        }),
                ], 'Aksi', 'Aksi hasil uji'),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }

    public static function getRelations(): array
    {
        return [AnswersRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExamResults::route('/'),
            'create' => CreateExamResult::route('/create'),
            'edit' => EditExamResult::route('/{record}/edit'),
        ];
    }
}
