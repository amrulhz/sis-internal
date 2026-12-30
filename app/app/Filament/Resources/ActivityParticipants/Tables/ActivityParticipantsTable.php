<?php

namespace App\Filament\Resources\ActivityParticipants\Tables;

use App\Models\ActivityParticipant;
use App\Models\ActivitySession;
use App\Services\ActivityRegistrationService;
use App\Support\UiHelper;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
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

class ActivityParticipantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'activity:id,name',
                'partner:id,nia,nik,name',
                'institution:id,name,alias',
                'certificationScheme:id,name',
                'testMethod:id,code,name',
            ]))
            ->columns([
                TextColumn::make('partner.nia')
                    ->label(UiHelper::header('NIA', 'Nomor Induk Asesi (7 digit). Klik untuk menyalin.'))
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
                    ->limit(19)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('institution.alias')
                    ->label('Institusi')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('activity.name')
                    ->label('Kegiatan')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('certificationScheme.name')
                    ->label(UiHelper::header('Skema', 'Skema sertifikasi yang diambil peserta.'))
                    ->limit(20)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('testMethod.code')
                    ->label(UiHelper::header('Metode', 'Metode ujian. REKONSTRUKSI = data pemulihan Excel yang metodenya belum tercatat.'))
                    ->badge()
                    ->placeholder('—'),
                IconColumn::make('is_dpt')
                    ->label(UiHelper::header('DPT', 'Daftar Pertanyaan Tertulis / Ujian Tertulis.'))
                    ->alignment(Alignment::Center)
                    ->boolean(),
                TextColumn::make('dpt_method')
                    ->label('Metode DPT')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('seat_number')
                    ->label(UiHelper::header('Kursi', 'Nomor kursi hasil alokasi ruangan otomatis.'))
                    ->fontFamily(FontFamily::Mono)
                    ->alignment(Alignment::Center)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('exam_date')
                    ->label('Tgl Uji')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(UiHelper::header('Status', 'Alur status: Terdaftar → Disetujui → Hadir / Tidak Hadir / Dibatalkan.'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'registered' => 'Terdaftar',
                        'approved' => 'Disetujui',
                        'attend' => 'Hadir',
                        'absence' => 'Tidak Hadir',
                        'cancelled' => 'Dibatalkan',
                        'rejected' => 'Ditolak',
                        default => (string) $state,
                    })
                    ->icon(fn (?string $state): Heroicon => match ($state) {
                        'attend' => Heroicon::OutlinedCheckCircle,
                        'approved' => Heroicon::OutlinedShieldCheck,
                        'registered' => Heroicon::OutlinedClock,
                        'absence', 'rejected', 'cancelled' => Heroicon::OutlinedXCircle,
                        default => Heroicon::OutlinedQuestionMarkCircle,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'attend' => 'success',
                        'approved' => 'info',
                        'registered' => 'primary',
                        'absence', 'rejected', 'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'registered' => 'Terdaftar',
                        'approved' => 'Disetujui',
                        'attend' => 'Hadir',
                        'absence' => 'Tidak Hadir',
                        'cancelled' => 'Dibatalkan',
                        'rejected' => 'Ditolak',
                    ]),
                TernaryFilter::make('is_dpt')->label('DPT / Tertulis'),
                SelectFilter::make('test_method_id')
                    ->label('Metode Uji')
                    ->relationship('testMethod', 'name'),
                SelectFilter::make('payment_type')
                    ->label('Pembayaran')
                    ->options([
                        'perusahaan' => 'Perusahaan',
                        'pribadi' => 'Pribadi',
                    ]),
                TernaryFilter::make('is_fast_track')->label('Fast Track'),
                TernaryFilter::make('has_date_anomaly')->label('Anomali Tanggal'),
            ])
            ->recordActions([
                UiHelper::editAction('Edit pendaftaran'),
                UiHelper::actionGroup([
                    Action::make('approve')
                        ->label('Setujui Peserta')
                        ->icon('heroicon-o-check')
                        ->color('info')
                        ->visible(fn (ActivityParticipant $record): bool => $record->status === 'registered')
                        ->action(function (ActivityParticipant $record, ActivityRegistrationService $service): void {
                            $result = $service->approve($record);
                            Notification::make()
                                ->title('Peserta Disetujui')
                                ->body("No. Surat Penegasan: {$result['letter_number']}")
                                ->success()
                                ->send();
                        }),
                    Action::make('attend')
                        ->label('Tandai Hadir')
                        ->icon('heroicon-o-user-plus')
                        ->color('success')
                        ->visible(fn (ActivityParticipant $record): bool => in_array($record->status, ['registered', 'approved'], true))
                        ->action(function (ActivityParticipant $record, ActivityRegistrationService $service): void {
                            $service->markAttendance($record, false);
                            Notification::make()->title('Kehadiran dicatat.')->success()->send();
                        }),
                    Action::make('reschedule')
                        ->label('Reschedule Sesi')
                        ->icon('heroicon-o-arrow-path')
                        ->visible(fn (ActivityParticipant $record): bool => $record->status !== 'cancelled')
                        ->schema([
                            Select::make('new_session_id')
                                ->label('Sesi Tujuan')
                                ->searchable()
                                ->getSearchResultsUsing(fn (string $search): array => ActivitySession::query()
                                    ->with('activity:id,name')
                                    ->whereHas('activity', fn ($q) => $q->where('name', 'ilike', "%{$search}%"))
                                    ->limit(30)
                                    ->get()
                                    ->mapWithKeys(fn ($s) => [$s->id => ($s->activity?->name ?? 'Kegiatan').' — '.($s->name ?? $s->code)])
                                    ->all())
                                ->required(),
                            Textarea::make('reason')->label('Alasan Reschedule')->rows(2),
                        ])
                        ->action(function (ActivityParticipant $record, array $data, ActivityRegistrationService $service): void {
                            $newSession = ActivitySession::query()->findOrFail($data['new_session_id']);
                            $service->rescheduleParticipant($record, $newSession, $data['reason'] ?? null, auth()->id());
                            Notification::make()->title('Peserta berhasil di-reschedule.')->success()->send();
                        }),
                    Action::make('cancel')
                        ->label('Batalkan Peserta')
                        ->icon('heroicon-o-x-mark')
                        ->color('danger')
                        ->visible(fn (ActivityParticipant $record): bool => $record->status !== 'cancelled')
                        ->schema([
                            Textarea::make('reason')->label('Alasan Pembatalan')->rows(2),
                        ])
                        ->action(function (ActivityParticipant $record, array $data, ActivityRegistrationService $service): void {
                            $service->cancelParticipant($record, $data['reason'] ?? null, auth()->id());
                            Notification::make()->title('Peserta dibatalkan.')->warning()->send();
                        }),
                ], 'Aksi', 'Ubah status atau jadwal peserta'),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }
}
