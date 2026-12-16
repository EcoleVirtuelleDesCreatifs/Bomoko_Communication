<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Debate;
use App\Models\Event;
use App\Models\Region;
use App\Models\Rubrique;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class FrontController extends Controller
{
    private function pub()
    {
        return Article::published()->with(['rubrique', 'region'])->orderByDesc('published_at');
    }

    private function list($query, int $limit = 60)
    {
        return $query->limit($limit)
            ->get(['id', 'slug', 'rubrique_slug', 'region_slug', 'country', 'title', 'chapo',
                'author_name', 'published_at', 'read_time', 'tags', 'ph', 'img',
                'image_path', 'icon', 'views', 'is_une', 'status'])
            ->map->toPublicArray()->values();
    }

    private function mostRead(int $limit = 5)
    {
        // reorder : pub() trie déjà par date, un second orderBy ne classerait pas par lectures
        return $this->list($this->pub()->reorder('views', 'desc')->orderByDesc('published_at'), $limit);
    }

    private function recordView(Request $request, Article $article): void
    {
        // une lecture compte une fois par visiteur et par jour (empreinte IP + agent, jamais stockée en clair)
        $day = now()->toDateString();
        $fp = hash('sha256', $request->ip().'|'.($request->userAgent() ?? '').'|'.$article->id);
        try {
            $firstView = (bool) DB::table('article_view_fingerprints')->insertOrIgnore([
                'article_id' => $article->id, 'day' => $day, 'fp' => $fp, 'created_at' => now(),
            ]);
            if ($firstView) {
                Article::withoutTimestamps(fn () => $article->increment('views'));
                DB::table('article_daily_views')->insertOrIgnore(['day' => $day, 'views' => 0]);
                DB::table('article_daily_views')->where('day', $day)->increment('views');
            }
        } catch (QueryException $e) {
            // la mesure d'audience ne doit jamais empêcher la lecture de l'article
            report($e);
        }
    }

    private function meta(array $meta = []): array
    {
        return ['meta' => $meta + [
            'title' => 'Afriquinfos — L’actualité du jour sur l’Afrique',
            'description' => 'L’actualité du jour sur l’Afrique : politique, économie, sports, société, culture, opinion et les faits marquants des six régions du continent.',
        ]];
    }

    public function home()
    {
        $articles = $this->list($this->pub());
        // les rubriques à faible volume sortent du flux des 60 derniers : quota dédié pour ne jamais afficher une section vide
        $extra = collect(['societe', 'opinion', 'portraits', 'tips'])
            ->flatMap(fn ($rub) => $this->list($this->pub()->where('rubrique_slug', $rub), 6));
        $articles = $articles->concat($extra)->unique('id')->values();
        $debate = Debate::current()->latest('id')->first() ?? Debate::latest('id')->first();
        $voter = request()->cookie('aq-voter') ?: request()->session()->get('debate_voter');
        $voted = $debate && is_string($voter) ? DB::table('debate_votes')->where('debate_id', $debate->id)
            ->where('voter_hash', hash('sha256', $voter))->value('side') : null;

        $flashRaw = json_decode(DB::table('admin_data')->where('key', 'flash')->value('value') ?? '', true);
        if (! is_array($flashRaw)) {
            $flashRaw = Article::published()->orderByDesc('published_at')->limit(5)->get()
                ->map(fn ($a) => ['id' => 'f'.$a->id, 'articleId' => $a->slug, 'text' => $a->title, 'auto' => true, 'active' => true])
                ->all();
        }
        $refs = collect($flashRaw)->pluck('articleId')->filter()->all();
        $ids = collect($refs)->map(fn ($s) => preg_replace('/^[a-z]+/', '', (string) $s))->filter(fn ($x) => ctype_digit((string) $x))->all();
        $linkedArts = Article::whereIn('slug', $refs)->orWhereIn('id', $ids)->get();
        $bySlug = $linkedArts->keyBy('slug');
        $byId = $linkedArts->keyBy('id');
        $today = now()->toDateString();
        $flashes = collect($flashRaw)
            ->filter(fn ($f) => ($f['active'] ?? true) && ($f['id'] ?? null)
                && (empty($f['start']) || $f['start'] <= $today)
                && (empty($f['end']) || $f['end'] >= $today))
            ->map(function ($f) use ($bySlug, $byId) {
                $ref = $f['articleId'] ?? '';
                $a = $bySlug[$ref] ?? $byId[(int) preg_replace('/^[a-z]+/', '', (string) $ref)] ?? null;
                if (! $a && ! empty($f['text'])) {
                    $a = Article::where('title', $f['text'])->first();
                }

                return [
                    'id' => (string) $f['id'],
                    'text' => $f['text'] ?? $a?->title ?? '',
                    'url' => $a && in_array($a->status, ['publie', 'programme'], true)
                        && (! $a->published_at || $a->published_at->lte(now())) ? route('article.show', $a->slug)
                        : (! $a && Str::isUrl($f['url'] ?? null, ['http', 'https']) ? $f['url'] : null),
                    'external' => ! $a,
                ];
            })
            ->filter(fn ($f) => $f['text'] !== '')
            ->values()->all();

        return Inertia::render('Home', [
            'articles' => $articles,
            'flashes' => $flashes,
            'events' => Event::upcoming()->limit(6)->get()->map(fn ($e) => [
                'slug' => $e->slug, 'start_date' => $e->start_date->format('Y-m-d'),
                'end_date' => $e->end_date?->format('Y-m-d'), 'title' => $e->title,
                'city' => $e->city, 'country' => $e->country, 'cat' => $e->cat, 'desc' => $e->desc,
            ]),
            'debate' => $debate ? [
                'id' => $debate->id,
                'voted' => $voted,
                'open' => (! $debate->start_date || $debate->start_date->toDateString() <= now()->toDateString())
                    && (! $debate->end_date || $debate->end_date->toDateString() >= now()->toDateString()),
                'question' => $debate->question,
                'pour' => ['text' => $debate->pour_text, 'who' => $debate->pour_who],
                'contre' => ['text' => $debate->contre_text, 'who' => $debate->contre_who],
                'base' => ['pour' => $debate->votes_pour, 'contre' => $debate->votes_contre],
            ] : null,
        ])->withViewData($this->meta([
            'canonical' => url('/'),
            'jsonld' => [
                ['@context' => 'https://schema.org', '@type' => 'NewsMediaOrganization', 'name' => 'Afriquinfos', 'url' => url('/'),
                    'logo' => asset('assets/img/logo-afriquinfos.png'), 'slogan' => 'Ni totems, ni tabous',
                    'sameAs' => ['https://www.facebook.com/afriquinfoscom/', 'https://x.com/AfriquinfosActu']],
                ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Afriquinfos', 'url' => url('/'), 'inLanguage' => 'fr',
                    'potentialAction' => ['@type' => 'SearchAction', 'target' => url('/recherche').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
            ],
        ]));
    }

    public function rubrique(string $slug)
    {
        $rub = Rubrique::findOrFail($slug);
        if ($slug === 'portraits') {
            return redirect()->route('portraits', status: 301);
        }
        $articles = $this->list($this->pub()->where('rubrique_slug', $slug));
        $top = $this->mostRead();

        return Inertia::render('Rubrique', [
            'mode' => 'rubrique',
            'slug' => $slug,
            'title' => $rub->label,
            'tagline' => $rub->tagline,
            'articles' => $articles,
            'top' => $top,
        ])->withViewData($this->meta([
            'title' => $rub->label.' — Afriquinfos',
            'description' => $rub->tagline,
            'canonical' => url('/rubrique/'.$slug),
        ]));
    }

    public function afriques(?string $region = null)
    {
        if ($region) {
            $reg = Region::findOrFail($region);
            $articles = $this->list($this->pub()->where('region_slug', $region));

            return Inertia::render('Rubrique', [
                'mode' => 'region',
                'slug' => $region,
                'title' => $reg->label,
                'tagline' => 'Toute l’actualité de la région, toutes rubriques confondues',
                'articles' => $articles,
                'top' => $this->mostRead(),
            ])->withViewData($this->meta([
                'title' => $reg->label.' — Afriquinfos',
                'description' => 'Toute l’actualité '.$reg->label.' : politique, économie, société, culture et sports de la région.',
                'canonical' => url('/afriques/'.$region),
            ]));
        }

        return Inertia::render('Rubrique', [
            'mode' => 'afriques',
            'slug' => 'afriques',
            'title' => 'Les Afriques',
            'tagline' => 'Toutes les Afriques, sans détour',
            'articles' => $this->list($this->pub()->whereNotNull('region_slug')),
            'top' => $this->mostRead(),
        ])->withViewData($this->meta([
            'title' => 'Les Afriques — Afriquinfos',
            'description' => 'L’actualité des six régions du continent : Afrique australe, centrale, de l’Est, du Nord, de l’Ouest et océan Indien.',
            'canonical' => url('/afriques'),
        ]));
    }

    private function redirectArticle(string $slug)
    {
        $seen = [];
        for ($i = 0; $i < 20; $i++) {
            abort_if(isset($seen[$slug]), 404);
            $seen[$slug] = true;
            $slug = DB::table('slug_redirects')->where('old_slug', $slug)->value('new_slug');
            abort_unless($slug, 404);
            if (Article::published()->where('slug', $slug)->exists()) {
                return redirect()->route('article.show', $slug, 301);
            }
        }
        abort(404);
    }

    public function legacyArticle(string $rubrique, string $slug)
    {
        $a = Article::published()->where('slug', $slug)->first();
        if (! $a) {
            return $this->redirectArticle($slug);
        }

        return redirect()->route('article.show', $a->slug, 301);
    }

    public function article(Request $request, string $slug)
    {
        $a = Article::published()->with(['rubrique', 'region'])->where('slug', $slug)->first();
        if (! $a) {
            return $this->redirectArticle($slug);
        }
        $this->recordView($request, $a);
        $article = $a->toPublicArray();
        $sameRub = $this->pub()->where('rubrique_slug', $a->rubrique_slug)->limit(50)
            ->get(['id', 'slug', 'rubrique_slug', 'region_slug', 'country', 'title', 'chapo',
                'author_name', 'published_at', 'read_time', 'tags', 'ph', 'img',
                'image_path', 'icon', 'views', 'is_une', 'status']);
        $idx = $sameRub->search(fn ($x) => $x->id === $a->id);
        $related = $sameRub->reject(fn ($x) => $x->id === $a->id)->take(3)->map->toPublicArray()->values();
        $sameRegion = $a->region_slug
            ? $this->list($this->pub()->where('region_slug', $a->region_slug)->where('id', '!=', $a->id))->take(3)->values()
            : [];

        $canonical = route('article.show', $a->slug);
        $image = $a->image_path ? asset('storage/'.$a->image_path) : asset('assets/img/og-default.jpg');

        return Inertia::render('Article', [
            'article' => $article,
            'newer' => $idx > 0 ? $sameRub[$idx - 1]->toPublicArray() : null,
            'older' => $idx !== false && $idx < $sameRub->count() - 1 ? $sameRub[$idx + 1]->toPublicArray() : null,
            'related' => $related,
            'sameRegion' => $sameRegion,
            'comments' => $a->comments()->where('status', 'approuve')->latest()->get()->map(fn ($c) => [
                'author' => $c->author, 'text' => $c->text, 'reply' => $c->reply,
                'date' => $c->created_at?->toIso8601String(),
            ])->values(),
            'top' => $this->mostRead(),
        ])->withViewData($this->meta([
            'title' => $a->title.' — Afriquinfos',
            'description' => $a->meta_desc ?: $a->chapo,
            'canonical' => $canonical,
            'og_type' => 'article',
            'image' => $image,
            'image_alt' => $a->img ?: $a->title,
            'extra' => [
                'article:published_time' => optional($a->published_at)->toIso8601String(),
                'article:section' => $a->rubrique?->label,
            ],
            'jsonld' => [
                ['@context' => 'https://schema.org', '@type' => 'NewsArticle',
                    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
                    'headline' => $a->title, 'description' => $a->chapo, 'image' => [$image],
                    'datePublished' => optional($a->published_at)->toIso8601String(),
                    'dateModified' => $a->updated_at->toIso8601String(), 'inLanguage' => 'fr',
                    'author' => ['@type' => 'Person', 'name' => $a->author_name],
                    'articleSection' => $a->rubrique?->label, 'keywords' => implode(', ', $a->tags ?? []),
                    'publisher' => ['@type' => 'NewsMediaOrganization', 'name' => 'Afriquinfos',
                        'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/img/logo-afriquinfos.png'), 'width' => 600, 'height' => 214]]],
            ],
        ]));
    }

    public function portraits()
    {
        $rub = Rubrique::find('portraits');

        return Inertia::render('Portraits', [
            'articles' => $this->list($this->pub()->where('rubrique_slug', 'portraits')),
            'tagline' => $rub?->tagline,
        ])->withViewData($this->meta([
            'title' => 'Portraits — Afriquinfos',
            'description' => $rub?->tagline,
            'canonical' => url('/portraits'),
        ]));
    }

    public function agendas()
    {
        return Inertia::render('Agendas', [
            'events' => Event::upcoming()->get()->map(fn ($e) => [
                'slug' => $e->slug, 'start_date' => $e->start_date->format('Y-m-d'),
                'end_date' => $e->end_date?->format('Y-m-d'), 'title' => $e->title,
                'city' => $e->city, 'country' => $e->country, 'cat' => $e->cat, 'desc' => $e->desc,
            ]),
        ])->withViewData($this->meta([
            'title' => 'Agendas — Afriquinfos',
            'description' => 'Les rendez-vous politiques, économiques, culturels et sportifs du continent.',
            'canonical' => url('/agendas'),
        ]));
    }

    public function recherche(Request $request)
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $query = $this->pub();
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query->where(fn ($w) => $w->where('title', 'like', $like)
                ->orWhere('chapo', 'like', $like)->orWhere('country', 'like', $like));
        }

        return Inertia::render('Recherche', [
            'q' => $q,
            'articles' => $this->list($query, 200),
        ])->withViewData($this->meta([
            'title' => 'Recherche — Afriquinfos',
            'description' => 'Rechercher une actualité, un pays, un sujet sur Afriquinfos.',
            'canonical' => url('/recherche'),
            'robots' => 'noindex',
        ]));
    }

    public function legal(Request $request, string $page)
    {
        $titles = [
            'mentions-legales' => 'Mentions légales',
            'confidentialite' => 'Politique de confidentialité',
            'cookies' => 'Gestion des cookies',
        ];
        abort_unless(isset($titles[$page]), 404);

        return Inertia::render('Legal', [
            'page' => $page,
            'title' => $titles[$page],
        ])->withViewData($this->meta([
            'title' => $titles[$page].' — Afriquinfos',
            'description' => $titles[$page].' du média panafricain Afriquinfos.',
            'canonical' => url('/'.$page),
        ]));
    }

    public function contact(Request $request)
    {
        return Inertia::render('Contact', [
            'sujet' => is_string($request->query('sujet')) ? $request->query('sujet') : '',
        ])->withViewData($this->meta([
            'title' => 'Contact — Afriquinfos',
            'description' => 'Contactez la rédaction ou la régie publicitaire d’Afriquinfos.',
            'canonical' => url('/contact'),
        ]));
    }
}
