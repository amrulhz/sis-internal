<?php

namespace App\Filament\Resources\ExamCompositions;

use App\Filament\Resources\ExamCompositions\Pages\CreateExamComposition;
use App\Filament\Resources\ExamCompositions\Pages\EditExamComposition;
use App\Filament\Resources\ExamCompositions\Pages\ListExamCompositions;
use App\Filament\Resources\ExamCompositions\RelationManagers\LinesRelationManager;
use App\Models\ExamComposition;
use App\Services\ExamCompositionService;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ExamCompositionResource extends Resource
{
    protected static ?string $model = ExamComposition::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Bank Soal';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Komposisi Soal';

    protected static ?string $modelLabel = 'Komposisi Soal';

    protected static ?string $pluralModelLabel = 'Komposisi Soal';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('exam_blueprint_id')
                ->label('Skema Uji')
                ->relationship('examBlueprint', 'code')
                ->searchable()
                ->required(),
            TextInput::make('language_code')->label('Bahasa')->default('id_ID')->maxLength(16),
            Select::make('status')
                ->label('Status')
                ->options([
                    'draft' => 'Draf',
                    'confirmed' => 'Dikonfirmasi',
                    'approved' => 'Disetujui',
                ])
                ->default('draft')
                ->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('examBlueprint:id,code,questions_per_session')->withSum('lines', 'question_count'))
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->fontFamily(FontFamily::Mono)
                    ->sortable(),
                TextColumn::make('examBlueprint.code')
                    ->label('Skema Uji')
                    ->badge()
                    ->searchable(),
                TextColumn::make('lines_sum_question_count')
                    ->label(UiHelper::header('Total Soal', 'Jumlah soal yang diatur dalam baris komposisi ini.'))
                    ->badge()
                    ->color('info')
                    ->alignment(Alignment::Center)
                    ->numeric()
                    ->placeholder('0'),
                TextColumn::make('examBlueprint.questions_per_session')
                    ->label(UiHelper::header('Target/Sesi', 'Target jumlah soal per sesi dari blueprint skema uji.'))
                    ->alignment(Alignment::Center)
                    ->numeric()
                    ->placeholder('0'),
                IconColumn::make('is_active')
                    ->label('Aktif')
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
                UiHelper::editAction('Edit komposisi soal'),
                UiHelper::actionGroup([
                    Action::make('confirm')
                        ->label('Konfirmasi')
                        ->icon('heroicon-o-check')
                        ->color('info')
                        ->visible(fn (ExamComposition $record): bool => $record->status === 'draft')
                        ->action(function (ExamComposition $record, ExamCompositionService $service): void {
                            $service->confirm($record);
                            Notification::make()->title('Komposisi dikonfirmasi.')->success()->send();
                        }),
                    Action::make('approve')
                        ->label('Setujui & Aktifkan')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (ExamComposition $record): bool => $record->status !== 'approved')
                        ->requiresConfirmation()
                        ->action(function (ExamComposition $record, ExamCompositionService $service): void {
                            $service->approve($record);
                            Notification::make()->title('Komposisi disetujui & diaktifkan.')->success()->send();
                        }),
                ], 'Aksi', 'Konfirmasi atau setujui komposisi'),
            ]);
    }

    public static function getRelations(): array
    {
        return [LinesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExamCompositions::route('/'),
            'create' => CreateExamComposition::route('/create'),
            'edit' => EditExamComposition::route('/{record}/edit'),
        ];
    }
}
