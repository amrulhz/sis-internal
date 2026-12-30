<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\PortalAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function home(): RedirectResponse
    {
        if (Auth::guard('partner')->check()) {
            return redirect()->route('portal.peserta.dashboard');
        }

        if (Auth::guard('pic')->check()) {
            return redirect()->route('portal.pic.dashboard');
        }

        return redirect()->route('portal.login');
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('partner')->check()) {
            return redirect()->route('portal.peserta.dashboard');
        }

        if (Auth::guard('pic')->check()) {
            return redirect()->route('portal.pic.dashboard');
        }

        return view('portal.auth.login');
    }

    public function login(Request $request, PortalAuthService $authService): RedirectResponse
    {
        $validated = $request->validate([
            'account_type' => ['required', 'in:partner,pic'],
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $accountType = $validated['account_type'];
        $account = $authService->findAccount($accountType, $validated['identifier']);

        if ($account === null || ! $account->is_active) {
            throw ValidationException::withMessages([
                'identifier' => 'Akun tidak ditemukan atau tidak aktif.',
            ]);
        }

        // Legacy migrated accounts have NULL password and must_reset_password = true.
        if (blank($account->password) || $account->must_reset_password) {
            throw ValidationException::withMessages([
                'identifier' => 'Akun ini belum diaktivasi atau perlu reset kata sandi. Silakan gunakan menu Aktivasi Akun.',
            ]);
        }

        if (! Hash::check($validated['password'], (string) $account->password)) {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi yang Anda masukkan salah.',
            ]);
        }

        // Logout any other portal guard before signing in
        Auth::guard($accountType === 'pic' ? 'partner' : 'pic')->logout();
        Auth::guard($accountType)->login($account, $request->boolean('remember'));
        $request->session()->regenerate();

        $authService->recordLogin($accountType, $account->id, $request);

        return redirect()->route(
            $accountType === 'pic' ? 'portal.pic.dashboard' : 'portal.peserta.dashboard'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('partner')->logout();
        Auth::guard('pic')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login')->with('status', 'Anda telah keluar dari portal.');
    }

    public function showActivate(): View
    {
        return view('portal.auth.activate');
    }

    public function requestActivation(Request $request, PortalAuthService $authService): RedirectResponse
    {
        $validated = $request->validate([
            'account_type' => ['required', 'in:partner,pic'],
            'email' => ['required', 'email', 'max:255'],
            'nia' => ['nullable', 'string', 'max:64'],
        ]);

        // Deliberately ignore return value to prevent account enumeration.
        $authService->requestPasswordReset(
            $validated['account_type'],
            $validated['email'],
            $validated['nia'] ?? null,
        );

        return back()->with(
            'status',
            'Jika email tersebut terdaftar dan aktif pada sistem kami, tautan aktivasi / reset kata sandi telah dikirimkan (berlaku 60 menit).'
        );
    }

    public function showResetPassword(string $token, PortalAuthService $authService): View|RedirectResponse
    {
        $record = $authService->findValidResetRecord($token);
        if ($record === null) {
            return redirect()
                ->route('portal.activate')
                ->withErrors(['email' => 'Tautan aktivasi / reset kata sandi tidak valid atau sudah kedaluwarsa.']);
        }

        return view('portal.auth.reset-password', [
            'token' => $token,
            'email' => $record->email,
            'accountType' => $record->account_type,
        ]);
    }

    public function completeResetPassword(Request $request, PortalAuthService $authService): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $authService->completePasswordReset($validated['token'], $validated['password']);

        return redirect()
            ->route('portal.login')
            ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }
}
