<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Support\I18n\Translator::class);
    }

    public function boot(): void
    {
        foreach (User::RADAR_ABILITIES as $right) {
            Gate::define('radar.' . $right, fn (User $user) => $user->radar($right));
        }
        Carbon::setLocale('fr');
        Paginator::useBootstrapFive();
        setlocale(LC_TIME, 'fr_FR.UTF-8', 'fr_FR', 'fr');

        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
            // Adresses canoniques, sitemap et liens d'e-mails : toujours le domaine officiel, quel que soit l'en-tête Host reçu
            URL::forceRootUrl(rtrim((string) config('app.url'), '/'));
        }

        // Sans mandataire déclaré, seul le protocole (https) est repris : un visiteur ne peut falsifier ni son IP ni le domaine.
        $proxies = array_values(array_filter(array_map('trim', explode(',', (string) config('app.trusted_proxies')))));
        TrustProxies::at($proxies ?: '*');
        TrustProxies::withHeaders($proxies ? Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO : Request::HEADER_X_FORWARDED_PROTO);

        // Logos clients affichés sur l'accueil, l'agence et les expertises (mis en cache, vidé à chaque modification)
        View::composer(['pages.*'], function ($view) {
            $clients = Cache::remember('site.home_clients', 3600, function () {
                try {
                    return Client::active()->get();
                } catch (\Throwable) {
                    return collect();
                }
            });
            $view->with('homeClients', $clients->where('on_home', true)->values())
                 ->with('clientCount', Cache::remember('site.reference_total', 3600, fn () => rescue(fn () => \App\Models\Sector::grandTotal(), 0, false)));
        });
    }
}
