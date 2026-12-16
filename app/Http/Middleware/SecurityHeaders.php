<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** En-têtes de sécurité appliqués à toutes les réponses, pages d'erreur comprises. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $admin = $request->is('admin', 'admin/*');
        // Site public : les scripts https restent permis pour Google Analytics et le champ « Scripts » des paramètres.
        $ext = $admin ? '' : ' https:';
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline'{$ext}",
            "style-src 'self' 'unsafe-inline'{$ext}",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data:{$ext}",
            "connect-src 'self'{$ext}",
            "frame-src 'self' https:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];
        $h = $response->headers;
        $h->set('Content-Security-Policy', implode('; ', $csp));
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($admin) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
            $h->set('Cache-Control', 'no-store, private');
        }
        if (!headers_sent()) {
            header_remove('X-Powered-By');
        }
        return $response;
    }
}
