<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Redirections 301 : anciennes adresses en .html de la maquette et redirections
 * créées dans le tableau de bord (SEO › Redirections), pour ne perdre aucun lien entrant.
 */
class HandleRedirects
{
    public const LEGACY = [
        '/index.html' => '/', '/index.php' => '/',
        '/agence.html' => '/agence', '/expertises.html' => '/expertises',
        '/expertise-creation-de-sens.html' => '/expertises/creation-de-sens',
        '/expertise-communication-a-impact.html' => '/expertises/communication-a-impact',
        '/expertise-production-de-contenu.html' => '/expertises/production-de-contenu',
        '/references.html' => '/references', '/equipe.html' => '/equipe',
        '/analyses.html' => '/analyses', '/article.html' => '/analyses',
        '/contact.html' => '/contact', '/mentions-legales.html' => '/mentions-legales',
        '/confidentialite.html' => '/confidentialite', '/plan-du-site.html' => '/plan-du-site',
        // Ancien site WordPress (adresses encore connues de Google)
        '/notre-credo' => '/agence', '/nos-solutions' => '/expertises', '/accueil' => '/',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (!$request->isMethod('GET') || $request->is('admin', 'admin/*')) {
            return $next($request);
        }
        $path = Redirect::normalize('/' . $request->path());

        if (isset(self::LEGACY[$path])) {
            return redirect(self::LEGACY[$path] . $this->qs($request), 301);
        }

        $map = Cache::rememberForever('redirects.map', function () {
            try {
                return Redirect::where('is_active', true)->get(['id', 'from_path', 'to_url', 'status_code'])
                    ->keyBy('from_path')->map(fn ($r) => [$r->id, $r->to_url, $r->status_code])->all();
            } catch (\Throwable) {
                return [];
            }
        });
        if (isset($map[$path])) {
            [$id, $to, $code] = $map[$path];
            Redirect::whereKey($id)->update(['hits' => \DB::raw('hits + 1'), 'last_hit_at' => now()]);
            return redirect($to, $code);
        }

        // Adresses avec barre oblique finale : une seule version indexée
        if ($request->path() !== '/' && str_ends_with($request->getPathInfo(), '/')) {
            return redirect(rtrim($request->getPathInfo(), '/') . $this->qs($request), 301);
        }
        return $next($request);
    }

    private function qs(Request $r): string
    {
        return $r->getQueryString() ? '?' . $r->getQueryString() : '';
    }
}
