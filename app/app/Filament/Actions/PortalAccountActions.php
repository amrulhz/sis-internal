<?php

namespace App\Filament\Actions;

use App\Models\InstitutionPic;
use App\Models\Partner;
use App\Services\PortalAuthService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class PortalAccountActions
{
    public static function setPasswordAction(): Action
    {
        return Action::make('set_portal_password')
            ->label('Setel Password')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->modalHeading('Setel Kata Sandi Portal')
            ->modalDescription('Tetapkan kata sandi baru secara langsung untuk akun portal ini. Semua tautan reset lama akan dinonaktifkan.')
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
                Toggle::make('require_reset')
                    ->label('Wajibkan reset password saat login berikutnya')
                    ->default(false),
            ])
            ->action(function (Partner|InstitutionPic $record, array $data, PortalAuthService $service): void {
                $service->adminSetPassword(
                    $record,
                    (string) $data['password'],
                    (bool) ($data['require_reset'] ?? false),
                );

                Notification::make()
                    ->title('Password akun portal berhasil diperbarui.')
                    ->success()
                    ->send();
            });
    }

    public static function sendActivationLinkAction(): Action
    {
        return Action::make('send_activation_link')
            ->label('Kirim Link Aktivasi')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Kirim Tautan Aktivasi / Reset Password')
            ->modalDescription('Sistem akan membuat token satu kali (berlaku 60 menit) dan mengirimkannya ke email akun ini.')
            ->action(function (Partner|InstitutionPic $record, PortalAuthService $service): void {
                try {
                    $url = $service->issueActivationLinkForAccount($record);
                } catch (ValidationException $e) {
                    $message = collect($e->errors())->flatten()->first()
                        ?? 'Gagal mengirim tautan aktivasi.';

                    Notification::make()
                        ->title('Gagal mengirim tautan aktivasi')
                        ->body((string) $message)
                        ->danger()
                        ->send();

                    return;
                }

                $notification = Notification::make()
                    ->title('Tautan aktivasi telah dikirim ke email akun.')
                    ->success();

                if (app()->isLocal()) {
                    $notification
                        ->body("Mode lokal — URL aktivasi sekali pakai:\n{$url}")
                        ->persistent();
                }

                $notification->send();
            });
    }

    public static function forcePasswordResetAction(): Action
    {
        return Action::make('force_password_reset')
            ->label('Wajibkan Reset Password')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Kosongkan Password & Wajibkan Reset')
            ->modalDescription('Password saat ini akan dikosongkan, remember token dihapus, dan pengguna harus melakukan aktivasi/reset password sebelum masuk ke portal.')
            ->action(function (Partner|InstitutionPic $record, PortalAuthService $service): void {
                $service->forcePasswordReset($record);

                Notification::make()
                    ->title('Password dikosongkan dan reset password diwajibkan.')
                    ->warning()
                    ->send();
            });
    }

    /**
     * @return array<int, Action>
     */
    public static function all(): array
    {
        return [
            self::setPasswordAction(),
            self::sendActivationLinkAction(),
            self::forcePasswordResetAction(),
        ];
    }
}
