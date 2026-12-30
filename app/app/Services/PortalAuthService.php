<?php

namespace App\Services;

use App\Mail\PortalPasswordResetMail;
use App\Models\InstitutionPic;
use App\Models\Partner;
use App\Models\PartnerLoginLog;
use App\Models\PortalPasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortalAuthService
{
    public function findAccount(string $accountType, string $identifier): Partner|InstitutionPic|null
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        if ($accountType === 'pic') {
            return InstitutionPic::query()
                ->whereRaw('LOWER(email) = ?', [Str::lower($identifier)])
                ->orderByDesc('is_active')
                ->orderByDesc('id')
                ->first();
        }

        // For partner: match exact NIA or case-insensitive email, preferring asesi & active accounts
        return Partner::query()
            ->where(function ($q) use ($identifier): void {
                $q->whereRaw('LOWER(email) = ?', [Str::lower($identifier)])
                    ->orWhere('nia', $identifier);
            })
            ->orderByRaw("CASE WHEN category = 'asesi' THEN 0 ELSE 1 END")
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Generates a 32-byte random token, stores ONLY its SHA-256 hash,
     * and emails the activation/reset link. Returns raw token for testing only.
     */
    public function requestPasswordReset(string $accountType, string $email, ?string $nia = null): ?string
    {
        $emailNormalized = Str::lower(trim($email));
        if ($emailNormalized === '') {
            return null;
        }

        if ($accountType === 'pic') {
            $account = InstitutionPic::query()
                ->where('is_active', true)
                ->whereRaw('LOWER(email) = ?', [$emailNormalized])
                ->orderByDesc('id')
                ->first();
            $label = 'PIC Institusi';
        } else {
            $account = Partner::query()
                ->where('is_active', true)
                ->whereRaw('LOWER(email) = ?', [$emailNormalized])
                ->when(filled($nia), fn ($q) => $q->where('nia', trim((string) $nia)))
                ->orderByRaw("CASE WHEN category = 'asesi' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->first();
            $label = 'Peserta Uji (Asesi)';
        }

        if ($account === null || blank($account->email)) {
            return null;
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        PortalPasswordReset::query()->create([
            'account_type' => $accountType,
            'account_id' => $account->id,
            'email' => $account->email,
            'token_hash' => $tokenHash,
            'expires_at' => now()->addMinutes(60),
            'created_at' => now(),
        ]);

        $resetUrl = route('portal.reset-password', ['token' => $rawToken]);
        Mail::to($account->email)->send(new PortalPasswordResetMail(
            (string) ($account->name ?? 'Pengguna'),
            $resetUrl,
            $label,
        ));

        return $rawToken;
    }

    /**
     * Admin-triggered activation/reset link for a specific Partner or InstitutionPic.
     * Stores ONLY the SHA-256 hash in portal_password_resets and emails the one-time URL.
     *
     * @throws ValidationException
     */
    public function issueActivationLinkForAccount(Partner|InstitutionPic $account): string
    {
        if (blank($account->email)) {
            throw ValidationException::withMessages([
                'email' => 'Akun ini belum memiliki alamat email yang valid untuk menerima tautan aktivasi.',
            ]);
        }

        $accountType = $account instanceof InstitutionPic ? 'pic' : 'partner';
        $label = $accountType === 'pic' ? 'PIC Institusi' : 'Peserta Uji (Asesi)';

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        PortalPasswordReset::query()->create([
            'account_type' => $accountType,
            'account_id' => $account->id,
            'email' => $account->email,
            'token_hash' => $tokenHash,
            'expires_at' => now()->addMinutes(60),
            'created_at' => now(),
        ]);

        $resetUrl = route('portal.reset-password', ['token' => $rawToken]);
        Mail::to($account->email)->send(new PortalPasswordResetMail(
            (string) ($account->name ?? 'Pengguna'),
            $resetUrl,
            $label,
        ));

        return $resetUrl;
    }

    public function adminSetPassword(Partner|InstitutionPic $account, string $newPassword, bool $requireResetOnNextLogin = false): void
    {
        $accountType = $account instanceof InstitutionPic ? 'pic' : 'partner';

        DB::transaction(function () use ($account, $accountType, $newPassword, $requireResetOnNextLogin): void {
            $account->forceFill([
                'password' => Hash::make($newPassword),
                'must_reset_password' => $requireResetOnNextLogin,
                'remember_token' => null,
            ])->save();

            PortalPasswordReset::query()
                ->where('account_type', $accountType)
                ->where('account_id', $account->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);
        });
    }

    public function forcePasswordReset(Partner|InstitutionPic $account): void
    {
        $accountType = $account instanceof InstitutionPic ? 'pic' : 'partner';

        DB::transaction(function () use ($account, $accountType): void {
            $account->forceFill([
                'password' => null,
                'must_reset_password' => true,
                'remember_token' => null,
            ])->save();

            PortalPasswordReset::query()
                ->where('account_type', $accountType)
                ->where('account_id', $account->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);
        });
    }

    public function findValidResetRecord(string $rawToken): ?PortalPasswordReset
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '') {
            return null;
        }

        return PortalPasswordReset::query()
            ->where('token_hash', hash('sha256', $rawToken))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function completePasswordReset(string $rawToken, string $newPassword): Partner|InstitutionPic
    {
        return DB::transaction(function () use ($rawToken, $newPassword): Partner|InstitutionPic {
            $record = PortalPasswordReset::query()
                ->where('token_hash', hash('sha256', trim($rawToken)))
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($record === null) {
                throw ValidationException::withMessages([
                    'token' => 'Tautan aktivasi / reset kata sandi tidak valid atau sudah kedaluwarsa.',
                ]);
            }

            $account = $record->account_type === 'pic'
                ? InstitutionPic::query()->findOrFail($record->account_id)
                : Partner::query()->findOrFail($record->account_id);

            $account->forceFill([
                'password' => Hash::make($newPassword),
                'must_reset_password' => false,
            ])->save();

            // Mark used and invalidate any other unused reset tokens for this account
            PortalPasswordReset::query()
                ->where('account_type', $record->account_type)
                ->where('account_id', $record->account_id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            return $account;
        });
    }

    public function recordLogin(string $accountType, int $accountId, Request $request): void
    {
        PartnerLoginLog::query()->create([
            'partner_id' => $accountType === 'partner' ? $accountId : null,
            'pic_id' => $accountType === 'pic' ? $accountId : null,
            'access_type' => $accountType === 'pic' ? 'portal_pic' : 'portal_peserta',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'logged_in_at' => now(),
        ]);
    }
}
