<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Support\UiHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Pengguna Admin';

    protected static ?string $modelLabel = 'Pengguna Admin';

    protected static ?string $recordTitleAttribute = 'name';

    public static function resetPasswordAction(): Action
    {
        return Action::make('reset_password')
            ->label('Reset Password')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->modalHeading('Reset Password Pengguna Admin')
            ->modalDescription('Tetapkan password baru untuk akun admin ini. Sesi remember-me lama akan dihapus.')
            ->schema([
                TextInput::make('password')
                    ->label('Password Baru')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->confirmed()
                    ->required(),
                TextInput::make('password_confirmation')
                    ->label('Konfirmasi Password Baru')
                    ->password()
                    ->revealable()
                    ->required(),
            ])
            ->action(function (User $record, array $data): void {
                $record->forceFill([
                    'password' => Hash::make((string) $data['password']),
                    'remember_token' => null,
                ])->save();

                Notification::make()
                    ->title('Password pengguna admin berhasil direset.')
                    ->success()
                    ->send();
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('registration_no')
                    ->label('No. Registrasi')
                    ->maxLength(100),
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
                Select::make('roles')
                    ->label('Peran')
                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: 'Menentukan hak akses pengguna di panel admin berdasarkan Spatie Roles.')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('registration_no')
                    ->label('No. Registrasi')
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('roles.name')
                    ->label(UiHelper::header('Peran', 'Hak akses Spatie Role yang dimiliki akun admin ini.'))
                    ->badge()
                    ->placeholder('Belum diatur'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->recordActions([
                UiHelper::editAction('Edit pengguna admin'),
                UiHelper::actionGroup(
                    [self::resetPasswordAction()],
                    'Aksi',
                    'Kelola keamanan akun',
                    'warning',
                    Heroicon::OutlinedKey,
                ),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
