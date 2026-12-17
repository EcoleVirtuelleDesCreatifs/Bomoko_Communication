<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // Connexion : 5 essais par minute pour un même compte depuis une même IP, 30 par IP
        // toutes adresses confondues (une rédaction partage souvent la même connexion).
        RateLimiter::for('admin-login', function (Request $request) {
            $tooMany = fn (Request $request, array $headers) => redirect()->route('admin.login')
                ->withErrors(['email' => 'Trop de tentatives de connexion. Réessayez dans '.max(1, (int) ($headers['Retry-After'] ?? 60)).' secondes.']);
            $email = $request->input('email');

            return [
                Limit::perMinute(30)->by('ip|'.$request->ip())->response($tooMany),
                Limit::perMinute(5)->by('compte|'.Str::lower(is_string($email) ? $email : '').'|'.$request->ip())->response($tooMany),
            ];
        });
    }
}
