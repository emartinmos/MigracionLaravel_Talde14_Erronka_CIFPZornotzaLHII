<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Langilea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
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

        $langilea = Langilea::with('rola')
            ->where('erabiltzailea', trim($credentials['erabiltzailea']))
            ->first();

        if (! $langilea || ! Hash::check($credentials['pasahitza'], $langilea->pasahitza_hash)) {
            return back()
                ->withInput($request->only('erabiltzailea'))
                ->withErrors(['erabiltzailea' => __('app.auth.invalid')]);
        }

        Auth::login($langilea);
        $request->session()->regenerate();

        return redirect()->intended(route('panela'));
    }

    public function logout(Request $request): RedirectResponse
    {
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
