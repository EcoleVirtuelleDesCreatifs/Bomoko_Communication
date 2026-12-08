<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Database\Eloquent\Model;

class SeoPage extends Model
{
    use FlushesSiteCache;

    protected $fillable = ['key', 'label', 'path', 'title', 'description', 'focus_keyword', 'og_image', 'noindex', 'sitemap_priority', 'changefreq'];
    protected $casts = ['noindex' => 'boolean', 'sitemap_priority' => 'float'];

    public static function for(string $key): ?self
    {
        static $cache = [];
        if (!array_key_exists($key, $cache)) {
            try {
                $cache[$key] = static::where('key', $key)->first();
            } catch (\Throwable) {
                $cache[$key] = null;
            }
        }
        return $cache[$key];
    }
}
