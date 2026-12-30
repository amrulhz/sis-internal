<?php

namespace App\Filament\Resources\Activities\RelationManagers;

use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessions';

    protected static ?string $title = 'Sesi';

    protected static ?string $modelLabel = 'Sesi';

    public static function decimalToTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $str = trim((string) $value);
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $str, $m) === 1) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }

        if (! is_numeric($str)) {
            return $str;
        }

        $float = (float) $str;
        $totalMinutes = (int) round($float * 60);
        $hours = intdiv($totalMinutes, 60) % 24;
        $minutes = $totalMinutes % 60;

        return sprintf('%02d:%02d', $hours, $minutes);
    }

    public static function timeToDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $str = trim((string) $value);
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $str, $m) === 1) {
            return round(((int) $m[1]) + (((int) $m[2]) / 60), 4);
        }

        if (is_numeric($str)) {
            return (float) $str;
        }

        return null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')->label('Kode Sesi')->required()->maxLength(64),
                TextInput::make('onsite_reg_window')->label('Waktu Registrasi Onsite')->placeholder('08:00-09:00')->maxLength(32),
                TextInput::make('start_time')
                    ->label('Waktu Mulai (HH:MM)')
                    ->placeholder('09:00')
                    ->default('09:00')
                    ->regex('/^([01]?\d|2[0-3]):[0-5]\d$/')
                    ->validationMessages(['regex' => 'Gunakan format jam JJ:MM, contoh 09:00 atau 13:30.'])
                    ->formatStateUsing(fn ($state): ?string => self::decimalToTime($state))
                    ->dehydrateStateUsing(fn ($state): ?float => self::timeToDecimal($state))
                    ->required(),
                TextInput::make('end_time')
                    ->label('Waktu Akhir (HH:MM)')
                    ->placeholder('12:00')
                    ->default('12:00')
                    ->regex('/^([01]?\d|2[0-3]):[0-5]\d$/')
                    ->validationMessages(['regex' => 'Gunakan format jam JJ:MM, contoh 09:00 atau 13:30.'])
                    ->formatStateUsing(fn ($state): ?string => self::decimalToTime($state))
                    ->dehydrateStateUsing(fn ($state): ?float => self::timeToDecimal($state))
                    ->required(),
                TextInput::make('quota')->label('Kuota')->numeric()->default(30)->required(),
                Select::make('assessor_1_id')
                    ->label('Asesor 1')
                    ->relationship('assessor1', 'name', fn ($query) => $query->where('category', 'asesor'))
                    ->searchable(),
                Select::make('assessor_2_id')
                    ->label('Asesor 2')
                    ->relationship('assessor2', 'name', fn ($query) => $query->where('category', 'asesor'))
                    ->searchable(),
                Select::make('expert_id')
                    ->label('Tenaga Ahli')
                    ->relationship('expert', 'name', fn ($query) => $query->where('category', 'expert'))
                    ->searchable(),
                Textarea::make('meeting_url')->label('URL Meeting')->rows(2)->columnSpanFull(),
                Textarea::make('meeting_description')->label('Deskripsi Meeting')->rows(2)->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->placeholder('—'),
                TextColumn::make('name')->label('Nama Sesi')->placeholder('—'),
                TextColumn::make('schedule')
                    ->label('Jadwal')
                    ->state(function ($record): string {
                        $start = self::decimalToTime($record->start_time);
                        $end = self::decimalToTime($record->end_time);

                        if ($start === null && $end === null) {
                            return '—';
                        }

                        return ($start ?? '—').'–'.($end ?? '—');
                    }),
                TextColumn::make('onsite_reg_window')->label('Registrasi')->placeholder('—'),
                TextColumn::make('quota')->label('Kuota')->numeric(),
                TextColumn::make('assessor1.name')->label('Asesor 1')->limit(24)->placeholder('—'),
                TextColumn::make('expert.name')->label('Tenaga Ahli')->limit(24)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                UiHelper::editAction('Edit sesi'),
                UiHelper::actionGroup([
                    UiHelper::deleteAction('Hapus sesi'),
                ], 'Aksi', 'Aksi lainnya'),
            ]);
    }
}
