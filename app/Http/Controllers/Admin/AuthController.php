<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required'], [], ['email' => 'e-mail', 'password' => 'mot de passe']);
        // 5 échecs par compte et par adresse IP, 30 par compte toutes adresses confondues (attaque distribuée)
        $account = 'login:' . sha1(Str::lower($cred['email']));
        $pair = $account . ':' . $request->ip();
        if (RateLimiter::tooManyAttempts($pair, 5) || RateLimiter::tooManyAttempts($account, 30)) {
            $min = max(1, (int) ceil(max(RateLimiter::availableIn($pair), RateLimiter::availableIn($account)) / 60));
            throw ValidationException::withMessages(['email' => "Trop de tentatives. Réessayez dans {$min} min."]);
        }
        if (!Auth::attempt($cred + ['is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($pair, 900);
            RateLimiter::hit($account, 3600);
            Log::error('Échec de connexion au tableau de bord', ['ip' => $request->ip()]);
            throw ValidationException::withMessages(['email' => 'Identifiants incorrects ou compte désactivé.']);
        }
        RateLimiter::clear($pair);
        RateLimiter::clear($account);
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();
        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login')->with('status', 'Vous êtes déconnecté·e.');
    }
}
