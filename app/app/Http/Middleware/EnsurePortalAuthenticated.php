<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalAuthenticated
{
    public function handle(Request $request, Closure $next, string $guard): Response
    {
        if (! Auth::guard($guard)->check()) {
            return redirect()->route('portal.login');
        }

        $user = Auth::guard($guard)->user();

        if (! $user->is_active || $user->must_reset_password) {
            Auth::guard($guard)->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('portal.activate')
                ->withErrors(['email' => 'Akun Anda perlu aktivasi atau pengaturan ulang kata sandi sebelum mengakses portal.']);
        }

        return $next($request);
    }
}
