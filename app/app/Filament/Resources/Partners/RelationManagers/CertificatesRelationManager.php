<?php

namespace App\Filament\Resources\Partners\RelationManagers;

use App\Models\Certificate;
use App\Support\UiHelper;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CertificatesRelationManager extends RelationManager
{
    protected static string $relationship = 'certificates';

    protected static ?string $title = 'Sertifikat';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('No. Sertifikat')
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('No. sertifikat disalin')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('certificationScheme.name')
                    ->label('Skema')
                    ->limit(32)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('certificate_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'kompetensi' => 'Uji Kompetensi',
                        'refreshment' => 'Refreshment',
                        'perpanjangan' => 'Perpanjangan',
                        'metodologi' => 'Metodologi',
                        'gelar_profesi' => 'Gelar Profesi',
                        default => (string) $state,
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'released' => 'Diterbitkan',
                        'expired' => 'Kadaluarsa',
                        'draft' => 'Draf',
                        'cancelled' => 'Dibatalkan',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'released' => 'success',
                        'expired' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('expires_at')->label('Berlaku Sampai')->date('d M Y')->placeholder('—'),
            ])
            ->recordActions([
                UiHelper::tableAction('verify', 'QR', Heroicon::OutlinedQrCode, 'info', 'Buka halaman verifikasi QR')
                    ->url(fn (Certificate $record): string => route('certificates.verify', ['token' => $record->verification_token]))
                    ->openUrlInNewTab(),
            ]);
    }
}
