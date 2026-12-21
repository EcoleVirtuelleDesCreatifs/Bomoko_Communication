<?php

namespace App\Http\Middleware;

use App\Support\InlineScripts;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $admin = $request->is('admin', 'admin/*');

        $response->headers->remove('X-Powered-By');
        if ($admin || $request->user()) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        } elseif ($request->routeIs('rss', 'robots', 'sitemap', 'sitemap.*', 'llms')) {
            $response->headers->set('Cache-Control', 'public, max-age=300, s-maxage=300, must-revalidate');
        } elseif (str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            // le HTML public anonyme est rendu cacheable par PublicPageCache (en sortie, après ce middleware)
            $response->headers->set('Cache-Control', 'no-cache, must-revalidate');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure() && config('app.hsts', true)) {
            $response->headers->set('Strict-Transport-Security', 'max-age=63072000; includeSubDomains; preload');
        }
        // pages publiques : scripts en ligne autorisés par empreinte, sans 'unsafe-inline'.
        // L'admin (maquette historique avec scripts en ligne) garde 'unsafe-inline'.
        $scripts = $admin ? ["'unsafe-inline'", 'https://cdn.jsdelivr.net'] : InlineScripts::hashes();
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            // static.cloudflareinsights.com : Cloudflare Web Analytics (injecté par Cloudflare)
            'script-src '.implode(' ', ["'self'", ...$scripts, 'https://www.googletagmanager.com', 'https://static.cloudflareinsights.com']),
            // attributs style générés par Vue (:style) : 'unsafe-inline' reste nécessaire pour les styles
            "style-src 'self' 'unsafe-inline'".($admin ? ' https://fonts.googleapis.com https://cdn.jsdelivr.net' : ''),
            "font-src 'self'".($admin ? ' https://fonts.gstatic.com https://cdn.jsdelivr.net' : ''),
            "img-src 'self' data: https://*.google-analytics.com https://*.googletagmanager.com",
            "connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com https://cloudflareinsights.com",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
        ]));

        return $response;
    }
}
