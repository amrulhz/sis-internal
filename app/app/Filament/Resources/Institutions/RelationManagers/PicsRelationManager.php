<?php

namespace App\Filament\Resources\Institutions\RelationManagers;

use App\Filament\Actions\PortalAccountActions;
use App\Support\UiHelper;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PicsRelationManager extends RelationManager
{
    protected static string $relationship = 'pics';

    protected static ?string $title = 'PIC Institusi';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nama')->required()->maxLength(255),
                TextInput::make('email')->label('Email')->email()->maxLength(255),
                TextInput::make('mobile')->label('HP')->maxLength(64),
                TextInput::make('phone')->label('Telepon')->maxLength(64),
                Toggle::make('is_atp')->label('ATP')->default(false),
                Toggle::make('must_reset_password')->label('Wajib Reset Password')->default(true),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->limit(28)
                    ->placeholder('—'),
                TextColumn::make('mobile')->label('HP')->placeholder('—'),
                TextColumn::make('phone')
                    ->label('Telepon')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('must_reset_password')
                    ->label('Akun Portal')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Wajib Reset' : 'Siap Login')
                    ->icon(fn (bool $state): Heroicon => $state ? Heroicon::OutlinedKey : Heroicon::OutlinedCheckCircle)
                    ->color(fn (bool $state): string => $state ? 'warning' : 'success'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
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
            ]);
    }
}
