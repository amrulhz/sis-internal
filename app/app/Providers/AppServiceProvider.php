<?php

namespace App\Providers;

use Filament\Tables\Columns\Column;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Semua kolom tabel dapat ditampilkan/disembunyikan oleh pengguna (ikon kolom di toolbar tabel).
        Column::configureUsing(fn (Column $column) => $column->toggleable());

        Table::configureUsing(function (Table $table): void {
            $table
                ->persistColumnsInSession()
                ->striped()
                ->paginationPageOptions([10, 25, 50, 100])
                ->emptyStateIcon('heroicon-o-inbox')
                ->emptyStateHeading('Belum ada data')
                ->emptyStateDescription('Belum ada data yang sesuai dengan pencarian atau filter aktif.');
        });
    }
}
