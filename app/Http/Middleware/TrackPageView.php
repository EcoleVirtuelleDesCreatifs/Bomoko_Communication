<?php

namespace App\Http\Middleware;

use App\Models\ContactMessage;
use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Statistiques de visite internes, sans cookie : chemin, source, type d'appareil.
 * L'empreinte du visiteur est un hachage (IP + navigateur + jour) : impossible de remonter à la personne.
 */
class TrackPageView
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|preview|monitor|lighthouse|headless|curl|wget|python|axios|semrush|ahrefs/i';

    public static function isBot(Request $request): bool
    {
        return (bool) preg_match(self::BOTS, (string) $request->userAgent());
    }

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->track($request, $response);
        // Veille des appels d'offres : seulement si la page est déjà partie chez le visiteur
        if ((function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request')) && !app()->runningUnitTests()) {
            rescue(fn () => \App\Support\Veille\Runner::tick(), report: false);
        }
    }

    private function track(Request $request, Response $response): void
    {
        try {
            ContactMessage::purgeExpired();     // après l'envoi de la page : le visiteur n'attend pas
            PageView::purgeExpired();
        } catch (\Throwable) {
        }
        try {
            if (!$request->isMethod('GET') || $response->getStatusCode() !== 200 || $request->ajax()
                || $request->is('admin', 'admin/*', 'sitemap.xml', 'robots.txt', 'feed', 'up', 'newsletter/*')
                || !str_contains((string) $response->headers->get('Content-Type'), 'text/html')
                || self::isBot($request)
                || $request->user()) {
                return;
            }
            $ua = (string) $request->userAgent();
            $device = preg_match('/ipad|tablet/i', $ua) ? 'tablet' : (preg_match('/mobi|android|iphone/i', $ua) ? 'mobile' : 'desktop');
            $ref = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
            if ($ref && $ref === $request->getHost()) {
                $ref = null;
            }
            PageView::create([
                'path' => (is_english() ? '/en' : '') . '/' . ltrim($request->path(), '/'),
                'referrer_host' => $ref ? preg_replace('/^www\./', '', $ref) : null,
                'utm_source' => substr((string) $request->query('utm_source'), 0, 100) ?: null,
                'device' => $device,
                'visitor' => hash('sha256', $request->ip() . $ua . date('Y-m-d') . config('app.key')),
                'day' => now()->toDateString(),
            ]);
        } catch (\Throwable) {
            // les statistiques ne doivent jamais bloquer le site
        }
    }
}
