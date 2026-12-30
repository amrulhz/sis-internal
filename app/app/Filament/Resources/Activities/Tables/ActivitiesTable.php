<?php

namespace App\Filament\Resources\Activities\Tables;

use App\Models\Activity;
use App\Services\ActivitySeatAllocationService;
use App\Support\UiHelper;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['organizer:id,name', 'tukLocation:id,name', 'city:id,name'])
                ->withCount('participants'))
            ->columns([
                TextColumn::make('name')
                    ->label(UiHelper::header('Judul Kegiatan', 'Nama kegiatan uji. Entri berlabel [REKONSTRUKSI EXCEL] berasal dari pemulihan export Excel Nov 2026.'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(38)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->sortable(),
                TextColumn::make('exam_at')
                    ->label(UiHelper::header('Tanggal Uji', 'Tanggal pelaksanaan ujian atau refreshment.'))
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('activity_type')
                    ->label(UiHelper::header('Tipe', 'Uji Kompetensi = sertifikasi reguler; Refreshment = sertifikasi ulang / perpanjangan.'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'register' => 'Uji Kompetensi',
                        'refreshment' => 'Refreshment',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => $state === 'refreshment' ? 'info' : 'primary'),
                TextColumn::make('tukLocation.name')
                    ->label(UiHelper::header('TUK', 'Tempat Uji Kompetensi (lokasi pelaksanaan ujian).'))
                    ->limit(20)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->placeholder('—'),
                TextColumn::make('city.name')
                    ->label('Kota')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('organizer.name')
                    ->label('Penyelenggara')
                    ->limit(20)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('participants_count')
                    ->label(UiHelper::header('Peserta', 'Total peserta yang terdaftar pada kegiatan ini.'))
                    ->badge()
                    ->color('info')
                    ->alignment(Alignment::Center)
                    ->numeric(),
                TextColumn::make('status')
                    ->label(UiHelper::header('Status', 'Draf = masih disiapkan; Disetujui = siap dilaksanakan; Dibatalkan = tidak jadi berjalan.'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approved' => 'Disetujui',
                        'cancelled' => 'Dibatalkan',
                        'draft' => 'Draf',
                        default => (string) $state,
                    })
                    ->icon(fn (?string $state): Heroicon => match ($state) {
                        'approved' => Heroicon::OutlinedCheckCircle,
                        'cancelled' => Heroicon::OutlinedXCircle,
                        default => Heroicon::OutlinedDocument,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draf',
                        'approved' => 'Disetujui',
                        'cancelled' => 'Dibatalkan',
                    ]),
                SelectFilter::make('activity_type')
                    ->label('Tipe Kegiatan')
                    ->options([
                        'register' => 'Uji Kompetensi',
                        'refreshment' => 'Sertifikasi Ulang',
                    ]),
                SelectFilter::make('refreshment_category')
                    ->label('Kategori Refreshment')
                    ->options([
                        'full_in_house' => 'Fully Inhouse',
                        'semi_inhouse' => 'Semi Inhouse',
                        'public' => 'Publik',
                        'swakelola' => 'Swakelola',
                        'perpanjangan' => 'Perpanjangan',
                    ]),
                TernaryFilter::make('reconstructed')
                    ->label('Rekonstruksi Excel')
                    ->placeholder('Semua kegiatan')
                    ->trueLabel('Hanya Rekonstruksi Excel')
                    ->falseLabel('Bukan Rekonstruksi Excel')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where('name', 'like', '[REKONSTRUKSI EXCEL]%'),
                        false: fn (Builder $query): Builder => $query->where('name', 'not like', '[REKONSTRUKSI EXCEL]%'),
                    ),
            ])
            ->recordActions([
                UiHelper::editAction('Edit kegiatan'),
                UiHelper::actionGroup([
                    Action::make('allocate_seats')
                        ->label('Alokasi Kursi & Pengawas')
                        ->icon('heroicon-o-squares-2x2')
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalHeading('Alokasi Kursi & Pengawas Otomatis')
                        ->modalDescription('Nomor kursi, ruang, dan pengawas seluruh peserta aktif pada kegiatan ini akan diatur ulang berdasarkan prioritas skema dan nama peserta.')
                        ->action(function (Activity $record, ActivitySeatAllocationService $service): void {
                            $result = $service->allocate($record);
                            Notification::make()
                                ->title('Alokasi Kursi Selesai')
                                ->body("Dialokasikan: {$result['allocated']} peserta, belum kebagian ruang: {$result['unallocated']} ({$result['sessions_processed']} sesi).")
                                ->success()
                                ->send();
                        }),
                    Action::make('approve')
                        ->label('Setujui Kegiatan')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Activity $record): bool => $record->status === 'draft')
                        ->requiresConfirmation()
                        ->action(fn (Activity $record) => $record->update(['status' => 'approved'])),
                ], 'Aksi', 'Aksi kegiatan'),
            ])
            ->defaultSort('exam_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple)
            ->deferLoading();
    }
}
