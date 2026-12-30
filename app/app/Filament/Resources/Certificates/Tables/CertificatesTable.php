<?php

namespace App\Filament\Resources\Certificates\Tables;

use App\Models\Certificate;
use App\Support\UiHelper;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'partner:id,nia,nik,name',
                'certificationScheme:id,name',
            ]))
            ->columns([
                TextColumn::make('code')
                    ->label(UiHelper::header('No. Sertifikat', 'Nomor sertifikat resmi. Klik untuk menyalin.'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('No. sertifikat disalin')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('reg_number')
                    ->label('No. Registrasi')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('partner.name')
                    ->label('Peserta')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('partner.nia')
                    ->label('NIA')
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('partner.nik')
                    ->label('NIK')
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('NIK disalin')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('certificationScheme.name')
                    ->label('Skema')
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state),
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
                    ->label(UiHelper::header('Status', 'Status masa berlaku sertifikat: Diterbitkan, Kadaluarsa, Draf, atau Dibatalkan.'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'released' => 'Diterbitkan',
                        'expired' => 'Kadaluarsa',
                        'draft' => 'Draf',
                        'cancelled' => 'Dibatalkan',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'released' => 'success',
                        'expired' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('expires_at')
                    ->label(UiHelper::header('Berlaku Sampai', 'Tanggal habis masa berlaku sertifikat. Berwarna merah jika telah lewat hari ini.'))
                    ->date('d M Y')
                    ->color(fn (Certificate $record): ?string => $record->expires_at?->isPast() ? 'danger' : null)
                    ->sortable()
                    ->placeholder('—'),
                IconColumn::make('has_date_anomaly')
                    ->label(UiHelper::header('Anomali', 'Bendera anomali tanggal dari database legacy.'))
                    ->alignment(Alignment::Center)
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'released' => 'Diterbitkan',
                        'expired' => 'Kadaluarsa',
                        'draft' => 'Draf',
                        'cancelled' => 'Dibatalkan',
                    ]),
                SelectFilter::make('certificate_type')
                    ->label('Jenis')
                    ->options([
                        'kompetensi' => 'Uji Kompetensi',
                        'refreshment' => 'Refreshment',
                        'perpanjangan' => 'Perpanjangan',
                        'metodologi' => 'Metodologi',
                        'gelar_profesi' => 'Gelar Profesi',
                    ]),
                SelectFilter::make('field_of_test_id')
                    ->label('Bidang Uji')
                    ->relationship('fieldOfTest', 'name'),
                TernaryFilter::make('has_date_anomaly')->label('Anomali Tanggal'),
            ])
            ->recordActions([
                UiHelper::tableAction('verify', 'QR', Heroicon::OutlinedQrCode, 'info', 'Buka verifikasi QR publik')
                    ->url(fn (Certificate $record): string => route('certificates.verify', ['token' => $record->verification_token]))
                    ->openUrlInNewTab(),
                UiHelper::editAction('Edit sertifikat'),
            ])
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }
}
