<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\SeoPage;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    /** Plan du site XML, régénéré automatiquement (cache vidé à chaque modification de contenu). */
    public function sitemap()
    {
        $xml = Cache::remember('seo.sitemap', 3600, function () {
            $urls = [];
            $pages = SeoPage::all()->keyBy('key');
            $static = [
                'home' => [rtrim(config('app.url'), '/') . '/', 1.0, 'weekly'], 'agence' => [route('agence'), 0.8, 'monthly'],
                'expertises' => [route('expertises'), 0.9, 'monthly'],
                'expertise-creation-de-sens' => [route('expertises.show', 'creation-de-sens'), 0.9, 'monthly'],
                'expertise-communication-a-impact' => [route('expertises.show', 'communication-a-impact'), 0.9, 'monthly'],
                'expertise-production-de-contenu' => [route('expertises.show', 'production-de-contenu'), 0.9, 'monthly'],
                'references' => [route('references'), 0.8, 'monthly'], 'equipe' => [route('equipe'), 0.6, 'monthly'],
                'analyses' => [route('analyses.index'), 0.8, 'weekly'], 'contact' => [route('contact'), 0.7, 'yearly'],
                'mentions-legales' => [route('mentions-legales'), 0.2, 'yearly'], 'confidentialite' => [route('confidentialite'), 0.2, 'yearly'],
                'plan-du-site' => [route('plan-du-site'), 0.3, 'monthly'],
            ];
            $lastArticle = Article::published()->max('updated_at');
            foreach ($static as $key => [$loc, $prio, $freq]) {
                $p = $pages[$key] ?? null;
                if ($p && $p->noindex) {
                    continue;
                }
                $urls[] = ['loc' => $loc, 'lastmod' => in_array($key, ['home', 'analyses']) && $lastArticle ? $lastArticle : ($p?->updated_at ?? now()),
                    'priority' => $p?->sitemap_priority ?? $prio, 'changefreq' => $p?->changefreq ?? $freq];
            }
            foreach (Category::whereHas('articles', fn ($q) => $q->published())->get() as $c) {
                $urls[] = ['loc' => route('analyses.category', $c), 'lastmod' => $c->updated_at, 'priority' => 0.5, 'changefreq' => 'weekly'];
            }
            foreach (Article::published()->where('noindex', false)->whereNull('canonical_url')->latest('published_at')->get() as $a) {
                $urls[] = ['loc' => $a->url(), 'lastmod' => $a->updated_at, 'priority' => 0.7, 'changefreq' => 'monthly',
                    'image' => $a->cover_image ? media_url($a->cover_image, 1200) : null, 'image_title' => $a->cover_alt ?: $a->title];
            }
            return view('seo.sitemap', compact('urls'))->render();
        });
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Allow: /', 'Disallow: /admin', 'Disallow: /newsletter/', 'Disallow: /*?q=', '', 'Sitemap: ' . route('sitemap')]
            : ['User-agent: *', 'Disallow: /', '# Site hors production : indexation bloquée'];
        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function feed()
    {
        $articles = Article::published()->with('category')->latest('published_at')->take(20)->get();
        return response()->view('seo.feed', compact('articles'), 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
