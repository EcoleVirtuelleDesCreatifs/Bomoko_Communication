<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirige en 301 les variantes d'adresse vers la forme canonique (audit SEO 12/2026) :
 * barre oblique finale et majuscules dans les adresses publiques. Les paramètres (?utm_…)
 * sont conservés : la balise canonical suffit pour eux et les supprimer fausserait les mesures.
 */
class CanonicalPath
{
    private const LOWERCASE_PREFIXES = ['rubrique', 'afriques', 'auteur', 'portraits', 'agendas', 'contact', 'recherche'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe() || $request->is('admin', 'admin/*')) {
            return $next($request);
        }
        $path = $request->getPathInfo();
        $canonical = $path !== '/' ? rtrim($path, '/') : $path;
        $first = strtolower(explode('/', ltrim($canonical, '/'))[0] ?? '');
        if (in_array($first, self::LOWERCASE_PREFIXES, true)) {
            $canonical = mb_strtolower($canonical);
        } elseif ($first === 'article') {
            // le slug d'article est comparé à la base par le contrôleur ; seul le préfixe est normalisé
            $canonical = '/article'.substr($canonical, 8);
        }
        if ($canonical === '' || $canonical === $path) {
            return $next($request);
        }
        $query = $request->getQueryString();

        return redirect()->to($request->getSchemeAndHttpHost().$request->getBaseUrl().$canonical.($query ? '?'.$query : ''), 301);
    }
}
