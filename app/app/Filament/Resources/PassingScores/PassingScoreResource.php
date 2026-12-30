<?php

namespace App\Filament\Resources\PassingScores;

use App\Filament\Resources\PassingScores\Pages\CreatePassingScore;
use App\Filament\Resources\PassingScores\Pages\EditPassingScore;
use App\Filament\Resources\PassingScores\Pages\ListPassingScores;
use App\Models\PassingScore;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PassingScoreResource extends Resource
{
    protected static ?string $model = PassingScore::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Bank Soal';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Standar Nilai';

    protected static ?string $modelLabel = 'Override Standar Nilai';

    protected static ?string $pluralModelLabel = 'Override Standar Nilai';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('exam_blueprint_id')
                ->label('Skema Uji')
                ->relationship('examBlueprint', 'code')
                ->searchable()
                ->required(),
            Select::make('institution_id')
                ->label('Institusi (kosong = global)')
                ->relationship('institution', 'name')
                ->searchable(),
            TextInput::make('standard_score')->label('Standar Nilai')->numeric()->required(),
            DatePicker::make('start_date')->label('Tanggal Mulai')->required(),
            DatePicker::make('end_date')->label('Tanggal Berakhir')->required(),
            Toggle::make('show_result')->label('Tampilkan Hasil Uji')->default(true),
            Select::make('status')
                ->label('Status')
                ->options([
                    'draft' => 'Draf',
                    'confirmed' => 'Dikonfirmasi',
                    'approved' => 'Disetujui',
                ])
                ->default('draft')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['examBlueprint:id,code', 'institution:id,name']))
            ->columns([
                TextColumn::make('examBlueprint.code')->label('Skema Uji')->badge()->searchable(),
                TextColumn::make('institution.name')
                    ->label('Institusi')
                    ->weight(FontWeight::SemiBold)
                    ->placeholder('Global')
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('standard_score')
                    ->label(UiHelper::header('Standar', 'Nilai minimal kelulusan khusus untuk institusi dan periode ini.'))
                    ->weight(FontWeight::Bold)
                    ->alignment(Alignment::End)
                    ->numeric(2),
                TextColumn::make('start_date')->label('Mulai')->date('d M Y'),
                TextColumn::make('end_date')->label('Berakhir')->date('d M Y'),
                IconColumn::make('show_result')
                    ->label('Tampil')
                    ->alignment(Alignment::Center)
                    ->boolean(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approved' => 'Disetujui',
                        'confirmed' => 'Dikonfirmasi',
                        'draft' => 'Draf',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'confirmed' => 'info',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                UiHelper::editAction('Edit standar nilai'),
                UiHelper::actionGroup([
                    Action::make('approve')
                        ->label('Setujui')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (PassingScore $record): bool => $record->status !== 'approved')
                        ->requiresConfirmation()
                        ->action(fn (PassingScore $record) => $record->update(['status' => 'approved', 'approved_at' => now()])),
                ], 'Aksi', 'Aksi standar nilai'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPassingScores::route('/'),
            'create' => CreatePassingScore::route('/create'),
            'edit' => EditPassingScore::route('/{record}/edit'),
        ];
    }
}
