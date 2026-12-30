<?php

namespace App\Filament\Resources\Activities\RelationManagers;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivitySession;
use App\Services\ActivityRegistrationService;
use App\Support\UiHelper;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    protected static ?string $title = 'Peserta Uji';

    protected static ?string $modelLabel = 'Peserta Uji';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('activity_session_id')
                    ->label('Sesi')
                    ->options(function (RelationManager $livewire): array {
                        /** @var Activity $activity */
                        $activity = $livewire->getOwnerRecord();

                        return $activity->sessions()->pluck('name', 'id')->all();
                    })
                    ->required(),
                Select::make('activity_scheme_id')
                    ->label('Skema Kegiatan')
                    ->options(function (RelationManager $livewire): array {
                        /** @var Activity $activity */
                        $activity = $livewire->getOwnerRecord();

                        return $activity->schemes()
                            ->with(['certificationScheme:id,name', 'testMethod:id,code,name'])
                            ->get()
                            ->mapWithKeys(function ($scheme): array {
                                $schemeName = $scheme->certificationScheme?->name;
                                $methodCode = $scheme->testMethod?->code ?: $scheme->testMethod?->name;

                                if ($schemeName === null) {
                                    return [$scheme->id => (string) $scheme->code];
                                }

                                $label = $methodCode ? "{$schemeName} ({$methodCode})" : $schemeName;

                                return [$scheme->id => $label];
                            })
                            ->all();
                    })
                    ->searchable()
                    ->required(),
                Select::make('partner_id')
                    ->label('Peserta')
                    ->relationship('partner', 'name', fn ($query) => $query->where('category', 'asesi'))
                    ->searchable()
                    ->required(),
                Select::make('payment_type')
                    ->label('Tipe Pembayaran')
                    ->options([
                        'perusahaan' => 'Perusahaan',
                        'pribadi' => 'Pribadi',
                    ]),
                TextInput::make('dpt_method')->label('Metode DPT')->maxLength(64),
                Toggle::make('is_fast_track')->label('Fast Track'),
                Toggle::make('is_dpt')->label('DPT (Tertulis / E-Asesmen)'),
                Select::make('participant_note_id')
                    ->label('Keterangan (Placeholder)')
                    ->relationship('participantNote', 'name'),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'registered' => 'Terdaftar',
                        'approved' => 'Disetujui',
                        'attend' => 'Hadir',
                        'absence' => 'Tidak Hadir',
                        'cancelled' => 'Dibatalkan',
                        'rejected' => 'Ditolak',
                    ])
                    ->default('registered')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'partner:id,nia,nik,name',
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
                    ->label('Nama Peserta')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(28)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('certificationScheme.name')
                    ->label('Skema')
                    ->limit(26)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('testMethod.code')
                    ->label('Metode')
                    ->badge()
                    ->placeholder('—'),
                IconColumn::make('is_dpt')
                    ->label(UiHelper::header('DPT', 'Daftar Pertanyaan Tertulis / Ujian Tertulis.'))
                    ->alignment(Alignment::Center)
                    ->boolean(),
                TextColumn::make('seat_number')
                    ->label('Kursi')
                    ->fontFamily(FontFamily::Mono)
                    ->alignment(Alignment::Center)
                    ->placeholder('—'),
                TextColumn::make('room_name_snapshot')
                    ->label('Ruang')
                    ->limit(16)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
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
                TernaryFilter::make('is_dpt')->label('DPT'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data, RelationManager $livewire, ActivityRegistrationService $service): ActivityParticipant {
                        /** @var Activity $activity */
                        $activity = $livewire->getOwnerRecord();
                        $data['activity_id'] = $activity->id;

                        return $service->register($data);
                    }),
            ])
            ->recordActions([
                UiHelper::editAction('Edit peserta'),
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
                    Action::make('absence')
                        ->label('Tandai Tidak Hadir')
                        ->icon('heroicon-o-user-minus')
                        ->color('warning')
                        ->visible(fn (ActivityParticipant $record): bool => in_array($record->status, ['registered', 'approved'], true))
                        ->action(fn (ActivityParticipant $record) => $record->update(['status' => 'absence'])),
                    Action::make('reschedule')
                        ->label('Reschedule Sesi')
                        ->icon('heroicon-o-arrow-path')
                        ->visible(fn (ActivityParticipant $record): bool => $record->status !== 'cancelled')
                        ->schema([
                            Select::make('new_session_id')
                                ->label('Sesi Tujuan')
                                ->searchable()
                                ->getSearchResultsUsing(fn (string $search): array => ActivitySession::query()
                                    ->with('activity:id,name,exam_at')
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
            ]);
    }
}
