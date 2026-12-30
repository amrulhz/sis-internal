<?php

namespace App\Filament\Resources\ActivityParticipants\Schemas;

use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ActivityParticipantForm
{
    private static function formatSchemeLabel(ActivityScheme $scheme): string
    {
        $activityName = $scheme->activity?->name;
        $schemeName = $scheme->certificationScheme?->name;
        $methodCode = $scheme->testMethod?->code ?: $scheme->testMethod?->name;

        if ($schemeName === null) {
            return (string) $scheme->code;
        }

        $label = $methodCode ? "{$schemeName} ({$methodCode})" : $schemeName;

        return $activityName ? "{$activityName} — {$label}" : $label;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kegiatan & Peserta')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('activity_id')
                            ->label('Kegiatan')
                            ->relationship('activity', 'name')
                            ->searchable()
                            ->required(),
                        Select::make('activity_session_id')
                            ->label('Sesi')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => ActivitySession::query()
                                ->with('activity:id,name')
                                ->whereHas('activity', fn ($q) => $q->where('name', 'ilike', "%{$search}%"))
                                ->orWhere('code', 'ilike', "%{$search}%")
                                ->limit(30)
                                ->get()
                                ->mapWithKeys(fn ($s) => [$s->id => ($s->activity?->name ?? 'Kegiatan').' — '.($s->name ?? $s->code)])
                                ->all())
                            ->getOptionLabelUsing(function ($value): ?string {
                                $s = ActivitySession::query()->with('activity:id,name')->find($value);

                                return $s ? ($s->activity?->name ?? 'Kegiatan').' — '.($s->name ?? $s->code) : null;
                            })
                            ->required(),
                        Select::make('activity_scheme_id')
                            ->label('Skema Kegiatan')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => ActivityScheme::query()
                                ->with(['activity:id,name', 'certificationScheme:id,name', 'testMethod:id,code,name'])
                                ->where('code', 'ilike', "%{$search}%")
                                ->orWhereHas('certificationScheme', fn ($q) => $q->where('name', 'ilike', "%{$search}%"))
                                ->orWhereHas('activity', fn ($q) => $q->where('name', 'ilike', "%{$search}%"))
                                ->limit(30)
                                ->get()
                                ->mapWithKeys(fn (ActivityScheme $s): array => [$s->id => self::formatSchemeLabel($s)])
                                ->all())
                            ->getOptionLabelUsing(function ($value): ?string {
                                $s = ActivityScheme::query()
                                    ->with(['activity:id,name', 'certificationScheme:id,name', 'testMethod:id,code,name'])
                                    ->find($value);

                                return $s ? self::formatSchemeLabel($s) : null;
                            })
                            ->required(),
                        Select::make('partner_id')
                            ->label('Peserta')
                            ->relationship('partner', 'name', fn ($query) => $query->where('category', 'asesi'))
                            ->searchable()
                            ->required(),
                        Select::make('registered_by_institution_id')
                            ->label('Didaftarkan oleh Institusi')
                            ->relationship('registeredByInstitution', 'name')
                            ->searchable(),
                    ]),
                Section::make('Pendaftaran & Status')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('payment_type')
                            ->label('Tipe Pembayaran')
                            ->options([
                                'perusahaan' => 'Perusahaan',
                                'pribadi' => 'Pribadi',
                            ]),
                        Select::make('approved_by')
                            ->label('Disetujui oleh')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Menunjukkan apakah pendaftaran disetujui oleh admin LSPP atau PIC institusi.')
                            ->options([
                                'lspp' => 'LSPP',
                                'institusi' => 'PIC (Institusi)',
                            ]),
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
                        TextInput::make('seat_number')->label('No. Kursi')->maxLength(16),
                        Select::make('participant_note_id')
                            ->label('Keterangan (Placeholder)')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Catatan standar untuk menandai kondisi khusus peserta pada kegiatan.')
                            ->relationship('participantNote', 'name'),
                        Toggle::make('is_invoiced')->label('Sudah Ditagihkan'),
                    ]),
                Section::make('Pelaksanaan & Meeting')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('is_fast_track')
                            ->label('Fast Track')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Aktifkan jika peserta mengikuti jalur percepatan (fast track).'),
                        Toggle::make('is_e_test')
                            ->label('E-Test')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Otomatis aktif jika metode ujian adalah E-Test (ETS).'),
                        Toggle::make('is_dpt')
                            ->label('DPT (Tertulis / E-Asesmen)')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Daftar Pertanyaan Tertulis / ujian tertulis pendamping portofolio.')
                            ->live(),
                        TextInput::make('dpt_method')
                            ->label('Metode DPT')
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Metode pelaksanaan DPT jika berbeda dari metode utama.')
                            ->visible(fn (Get $get): bool => (bool) $get('is_dpt'))
                            ->maxLength(64),
                        Textarea::make('meeting_url')->label('URL Meeting')->rows(2)->columnSpanFull(),
                        Textarea::make('meeting_description')->label('Deskripsi Meeting')->rows(2)->columnSpanFull(),
                    ]),
            ]);
    }
}
