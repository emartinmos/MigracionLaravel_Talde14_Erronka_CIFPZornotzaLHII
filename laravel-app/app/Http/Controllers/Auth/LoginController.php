<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Langilea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 60;

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('panela');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'erabiltzailea' => ['required', 'string', 'max:50'],
            'pasahitza' => ['required', 'string'],
        ]);

        $username = trim($credentials['erabiltzailea']);
        $throttleKey = 'login:'.mb_strtolower($username).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            Log::channel('security')->warning('login_throttled', [
                'username' => $username,
                'ip' => $request->ip(),
                'retry_after' => $seconds,
            ]);

            return back()
                ->withInput($request->only('erabiltzailea'))
                ->withErrors(['erabiltzailea' => "Saio-saiakera gehiegi. Saiatu berriro {$seconds} segundo barru."]);
        }

        $langilea = Langilea::with('rola')
            ->where('erabiltzailea', $username)
            ->first();

        if (! $langilea || ! Hash::check($credentials['pasahitza'], $langilea->pasahitza_hash)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);
            Log::channel('security')->warning('login_failed', [
                'username' => $username,
                'ip' => $request->ip(),
            ]);

            return back()
                ->withInput($request->only('erabiltzailea'))
                ->withErrors(['erabiltzailea' => __('app.auth.invalid')]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($langilea);
        $request->session()->regenerate();

        Log::channel('security')->info('login_success', [
            'user_id' => $langilea->id_langile,
            'username' => $langilea->erabiltzailea,
            'role' => $langilea->rolaIzena(),
            'ip' => $request->ip(),
        ]);

        return redirect()->intended(route('panela'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            Log::channel('security')->info('logout', [
                'user_id' => $user->id_langile,
                'username' => $user->erabiltzailea,
                'ip' => $request->ip(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        if (in_array($locale, ['eu', 'es'], true)) {
            $request->session()->put('locale', $locale);
        }

        return back();
    }
}
