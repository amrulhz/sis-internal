<?php

namespace App\Filament\Resources\InstitutionPics;

use App\Filament\Actions\PortalAccountActions;
use App\Filament\Resources\InstitutionPics\Pages\CreateInstitutionPic;
use App\Filament\Resources\InstitutionPics\Pages\EditInstitutionPic;
use App\Filament\Resources\InstitutionPics\Pages\ListInstitutionPics;
use App\Models\InstitutionPic;
use App\Support\UiHelper;
use BackedEnum;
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
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class InstitutionPicResource extends Resource
{
    protected static ?string $model = InstitutionPic::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Kontak';

    protected static ?string $navigationLabel = 'PIC Institusi';

    protected static ?string $modelLabel = 'PIC Institusi';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'institution.name'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('institution:id,name');
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var InstitutionPic $record */
        return array_filter([
            'Email' => $record->email,
            'Institusi' => $record->institution?->name,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('institution_id')
                    ->label('Institusi')
                    ->relationship('institution', 'name')
                    ->searchable(),
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Digunakan sebagai username login & penerima tautan aktivasi di Portal PIC.')
                    ->email()
                    ->maxLength(255),
                TextInput::make('mobile')
                    ->label('HP')
                    ->maxLength(64),
                TextInput::make('phone')
                    ->label('Telepon')
                    ->maxLength(64),
                Select::make('fieldOfTests')
                    ->label('Bidang Uji')
                    ->relationship('fieldOfTests', 'name')
                    ->multiple()
                    ->preload(),
                Toggle::make('is_atp')
                    ->label('ATP')
                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Aktifkan jika PIC mewakili lembaga pelatihan terakreditasi (ATP).')
                    ->default(false),
                Toggle::make('must_reset_password')
                    ->label('Wajib Reset Password')
                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Jika aktif, PIC wajib melakukan aktivasi/reset password sebelum masuk ke Portal PIC.')
                    ->default(true),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('institution:id,name'))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(34)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->limit(30)
                    ->placeholder('—'),
                TextColumn::make('institution.name')
                    ->label('Institusi')
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('mobile')
                    ->label('HP')
                    ->placeholder('—'),
                IconColumn::make('is_atp')
                    ->label(UiHelper::header('ATP', 'Menandakan PIC berasal dari Authorized Training Provider / lembaga pelatihan mitra.'))
                    ->alignment(Alignment::Center)
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('must_reset_password')
                    ->label(UiHelper::header('Akun Portal', 'Siap Login = sudah memiliki password; Wajib Reset = perlu aktivasi/reset password.'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Wajib Reset' : 'Siap Login')
                    ->icon(fn (bool $state): Heroicon => $state ? Heroicon::OutlinedKey : Heroicon::OutlinedCheckCircle)
                    ->color(fn (bool $state): string => $state ? 'warning' : 'success'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('institution_id')
                    ->label('Institusi')
                    ->relationship('institution', 'name')
                    ->searchable(),
                TernaryFilter::make('must_reset_password')
                    ->label('Status Akun Portal')
                    ->placeholder('Semua')
                    ->trueLabel('Wajib Reset')
                    ->falseLabel('Siap Login'),
                TernaryFilter::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                UiHelper::editAction('Edit PIC'),
                UiHelper::actionGroup(
                    PortalAccountActions::all(),
                    'Akun',
                    'Kelola password & aktivasi portal',
                    'warning',
                    Heroicon::OutlinedKey,
                ),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstitutionPics::route('/'),
            'create' => CreateInstitutionPic::route('/create'),
            'edit' => EditInstitutionPic::route('/{record}/edit'),
        ];
    }
}
