<?php

namespace App\Filament\Resources\GradeMatrices;

use App\Filament\Resources\GradeMatrices\Pages\CreateGradeMatrix;
use App\Filament\Resources\GradeMatrices\Pages\EditGradeMatrix;
use App\Filament\Resources\GradeMatrices\Pages\ListGradeMatrices;
use App\Filament\Resources\GradeMatrices\RelationManagers\GradesRelationManager;
use App\Filament\Resources\GradeMatrices\RelationManagers\PredicatesRelationManager;
use App\Models\GradeMatrix;
use App\Services\GradeTranscriptService;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class GradeMatrixResource extends Resource
{
    protected static ?string $model = GradeMatrix::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Sertifikasi';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Matrix Nilai';

    protected static ?string $modelLabel = 'Matrix Nilai';

    protected static ?string $pluralModelLabel = 'Matrix Nilai';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Konfigurasi')->required()->maxLength(255),
            Select::make('status')
                ->label('Status')
                ->options([
                    'draft' => 'Draf',
                    'confirmed' => 'Dikonfirmasi',
                    'approved' => 'Disetujui',
                    'used' => 'Digunakan',
                ])
                ->default('draft')
                ->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['grades', 'predicates']))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Konfigurasi')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(44)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('grades_count')
                    ->label(UiHelper::header('Range Grade', 'Jumlah rentang nilai huruf (A/B/C/dst.) pada konfigurasi ini.'))
                    ->badge()
                    ->color('info')
                    ->alignment(Alignment::Center)
                    ->numeric(),
                TextColumn::make('predicates_count')
                    ->label(UiHelper::header('Range Predikat', 'Jumlah rentang predikat kelulusan pada konfigurasi ini.'))
                    ->badge()
                    ->color('info')
                    ->alignment(Alignment::Center)
                    ->numeric(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approved' => 'Disetujui',
                        'confirmed' => 'Dikonfirmasi',
                        'used' => 'Digunakan',
                        'draft' => 'Draf',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approved', 'used' => 'success',
                        'confirmed' => 'info',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                UiHelper::editAction('Edit matrix nilai'),
                UiHelper::actionGroup([
                    Action::make('approve')
                        ->label('Setujui Matrix')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (GradeMatrix $record): bool => $record->status !== 'approved')
                        ->requiresConfirmation()
                        ->action(function (GradeMatrix $record, GradeTranscriptService $service): void {
                            $service->approveMatrix($record);
                            Notification::make()->title('Matrix nilai disetujui.')->success()->send();
                        }),
                ], 'Aksi', 'Aksi matrix nilai'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            GradesRelationManager::class,
            PredicatesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGradeMatrices::route('/'),
            'create' => CreateGradeMatrix::route('/create'),
            'edit' => EditGradeMatrix::route('/{record}/edit'),
        ];
    }
}
