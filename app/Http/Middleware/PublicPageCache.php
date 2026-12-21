<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache CDN du HTML public (audit SEO 12/2026) : une page identique pour tous les visiteurs
 * anonymes peut être gardée 2 minutes par Cloudflare, puis servie 10 minutes de plus pendant
 * sa revalidation. Aucun cookie n'est déposé sur ces réponses (la session et le jeton XSRF
 * sont obtenus par /session/csrf avant un envoi de formulaire).
 *
 * Placé avant EncryptCookies/StartSession dans le groupe web : il voit les cookies qu'ils
 * ajoutent en sortie et peut les retirer.
 */
class PublicPageCache
{
    public const S_MAXAGE = 120;

    public const STALE = 600;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($this->cacheable($request, $response)) {
            $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage='.self::S_MAXAGE.', stale-while-revalidate='.self::STALE);
            foreach ($response->headers->getCookies() as $cookie) {
                $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
            }
        }

        return $response;
    }

    private function cacheable(Request $request, Response $response): bool
    {
        if (! $request->isMethodCacheable() || $response->getStatusCode() !== 200
            || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            || $request->header('X-Inertia') || $request->is('admin', 'admin/*')
            || $request->routeIs('recherche', 'csrf', 'debate.mine')) {
            return false;
        }
        // visiteur déjà doté d'une session (connecté, message après un envoi…) : jamais depuis le cache
        if ($request->cookies->has(config('session.cookie')) || $request->user()) {
            return false;
        }

        return ! ($request->hasSession() && $request->session()->get('_flash.old', []) !== []);
    }
}
