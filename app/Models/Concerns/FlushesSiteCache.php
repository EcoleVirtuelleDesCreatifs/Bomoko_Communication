<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Cache;

/** Vide les caches publics (plan du site XML, logos) à chaque modification de contenu. */
trait FlushesSiteCache
{
    protected static function bootFlushesSiteCache(): void
    {
        $flush = function () {
            Cache::forget('seo.sitemap');
            Cache::forget('site.home_clients');
            Cache::forget('site.reference_total');
        };
        static::saved($flush);
        static::deleted($flush);
    }
}
