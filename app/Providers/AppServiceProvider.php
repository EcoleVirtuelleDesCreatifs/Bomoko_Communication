<?php

namespace App\Providers;

use App\Models\Client;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Carbon::setLocale('fr');
        Paginator::useBootstrapFive();
        setlocale(LC_TIME, 'fr_FR.UTF-8', 'fr_FR', 'fr');

        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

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
                 ->with('clientCount', $clients->count());
        });
    }
}
