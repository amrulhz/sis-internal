<?php

namespace App\Filament\Resources\WhatsAppIntegrations;

use App\Filament\Resources\WhatsAppIntegrations\Pages\CreateWhatsAppIntegration;
use App\Filament\Resources\WhatsAppIntegrations\Pages\EditWhatsAppIntegration;
use App\Filament\Resources\WhatsAppIntegrations\Pages\ListWhatsAppIntegrations;
use App\Filament\Resources\WhatsAppIntegrations\RelationManagers\MessagesRelationManager;
use App\Models\WhatsAppIntegration;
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
use Filament\Tables\Table;
use UnitEnum;

class WhatsAppIntegrationResource extends Resource
{
    protected static ?string $model = WhatsAppIntegration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Notifikasi';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Integrasi WhatsApp';

    protected static ?string $modelLabel = 'Integrasi WhatsApp';

    protected static ?string $pluralModelLabel = 'Integrasi WhatsApp';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Konfigurasi')->required()->maxLength(128),
            TextInput::make('priority')->label('Prioritas')->numeric()->default(1)->required(),
            Select::make('provider')
                ->label('Provider')
                ->options([
                    'verihubs' => 'Verihubs',
                    'nexmo' => 'Nexmo',
                ])
                ->default('verihubs')
                ->required(),
            Select::make('mode')
                ->label('Mode')
                ->options([
                    'sandbox' => 'Sandbox',
                    'production' => 'Production',
                ])
                ->default('sandbox')
                ->required(),
            TextInput::make('sandbox_url')->label('Sandbox URL')->url()->maxLength(255),
            TextInput::make('production_url')->label('Production URL')->url()->maxLength(255),
            TextInput::make('callback_url')->label('Callback URL')->url()->maxLength(255),
            TextInput::make('app_id')->label('App ID (Terenkripsi)')->password()->revealable()->dehydrated(fn (?string $state): bool => filled($state)),
            TextInput::make('app_key')->label('App Key (Terenkripsi)')->password()->revealable()->dehydrated(fn (?string $state): bool => filled($state)),
            TextInput::make('webhook_secret')->label('Webhook Secret (Terenkripsi)')->password()->revealable()->dehydrated(fn (?string $state): bool => filled($state)),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight(FontWeight::SemiBold)
                    ->searchable(),
                TextColumn::make('provider')->label('Provider')->badge(),
                TextColumn::make('mode')
                    ->label('Mode')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'production' => 'Production',
                        'sandbox' => 'Sandbox',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => $state === 'production' ? 'success' : 'warning'),
                TextColumn::make('priority')
                    ->label(UiHelper::header('Prioritas', 'Urutan prioritas provider WhatsApp yang dipakai (angka kecil lebih utama).'))
                    ->alignment(Alignment::Center)
                    ->numeric(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->recordActions([UiHelper::editAction('Edit integrasi WhatsApp')]);
    }

    public static function getRelations(): array
    {
        return [MessagesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWhatsAppIntegrations::route('/'),
            'create' => CreateWhatsAppIntegration::route('/create'),
            'edit' => EditWhatsAppIntegration::route('/{record}/edit'),
        ];
    }
}
