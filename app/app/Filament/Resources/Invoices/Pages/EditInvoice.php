<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditInvoice extends EditRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recalculate')
                ->label('Hitung Ulang Pajak (CR)')
                ->icon('heroicon-o-calculator')
                ->color('info')
                ->action(function (Invoice $record, InvoiceService $service): void {
                    $updated = $service->recalculate($record);
                    $this->fillForm();
                    Notification::make()
                        ->title('Pajak dihitung ulang')
                        ->body('Total Tagihan: Rp '.number_format($updated->total_amount, 0, ',', '.'))
                        ->success()
                        ->send();
                }),
            Action::make('send_invoice')
                ->label('Kirim Invoice')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->schema([
                    TextInput::make('recipient_email')
                        ->label('Email Penerima')
                        ->email()
                        ->default(fn (Invoice $record): ?string => $record->payment_type === 'pribadi' ? $record->customer?->email : $record->pic?->email)
                        ->required(),
                ])
                ->action(function (Invoice $record, array $data, InvoiceService $service): void {
                    $service->sendInvoice($record, $data['recipient_email']);
                    Notification::make()->title('Invoice berhasil dikirim (1×).')->success()->send();
                }),
            Action::make('print')
                ->label('Cetak Invoice')
                ->icon('heroicon-o-printer')
                ->url(fn (Invoice $record): string => route('invoices.print', ['invoice' => $record->id]))
                ->openUrlInNewTab(),
            Action::make('mark_paid')
                ->label('Tandai Lunas')
                ->color('success')
                ->visible(fn (Invoice $record): bool => $record->status !== 'paid')
                ->requiresConfirmation()
                ->action(fn (Invoice $record) => $record->update(['status' => 'paid'])),
            Action::make('cancel')
                ->label('Batalkan')
                ->color('danger')
                ->visible(fn (Invoice $record): bool => $record->status !== 'cancelled')
                ->requiresConfirmation()
                ->action(fn (Invoice $record) => $record->update(['status' => 'cancelled'])),
        ];
    }
}
