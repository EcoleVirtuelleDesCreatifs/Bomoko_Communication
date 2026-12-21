<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Facades\Http;

/**
 * Purge du cache Cloudflare à la publication (audit SEO 12/2026) : l'article, l'accueil, sa
 * rubrique, sa région, la page auteur et le sitemap Google News. Sans configuration
 * (CLOUDFLARE_ZONE_ID / CLOUDFLARE_API_TOKEN), ne fait rien : le HTML expire après 2 min.
 */
class CloudflarePurge
{
    public static function configured(): bool
    {
        return (bool) (config('services.cloudflare.zone_id') && config('services.cloudflare.api_token'));
    }

    public static function article(Article $article, ?string $oldSlug = null): void
    {
        $urls = [
            route('article.show', $article->slug),
            url('/'),
            $article->rubrique_slug === 'portraits' ? url('/portraits') : url('/rubrique/'.$article->rubrique_slug),
            url('/afriques'),
            ArticleSeo::authorUrl($article->author_name),
            route('sitemap.news'),
            url('/rss.xml'),
        ];
        if ($article->region_slug) {
            $urls[] = url('/afriques/'.$article->region_slug);
        }
        if ($oldSlug) {
            $urls[] = route('article.show', $oldSlug);
        }
        self::urls($urls);
    }

    /** @param list<string> $urls */
    public static function urls(array $urls): void
    {
        if (! self::configured() || $urls === []) {
            return;
        }
        $zone = config('services.cloudflare.zone_id');
        $token = config('services.cloudflare.api_token');
        $files = array_values(array_unique($urls));
        // après la réponse : la sauvegarde de l'admin n'attend pas Cloudflare
        dispatch(function () use ($zone, $token, $files) {
            foreach (array_chunk($files, 30) as $chunk) {
                try {
                    $r = Http::withToken($token)->timeout(10)
                        ->post('https://api.cloudflare.com/client/v4/zones/'.$zone.'/purge_cache', ['files' => $chunk]);
                    if (! $r->successful()) {
                        logger()->warning('Purge Cloudflare refusée', ['status' => $r->status(), 'body' => $r->body()]);
                    }
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        })->afterResponse();
    }
}
