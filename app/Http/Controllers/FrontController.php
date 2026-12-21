<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Debate;
use App\Models\Event;
use App\Models\Region;
use App\Models\Rubrique;
use App\Models\User;
use App\Support\ArticleSeo;
use App\Support\ImageVariants;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class FrontController extends Controller
{
    /** Articles par page des listes paginées (rubriques, régions, auteurs). */
    public const PER_PAGE = 20;

    private const LIST_COLUMNS = ['id', 'slug', 'rubrique_slug', 'region_slug', 'country', 'title', 'chapo',
        'author_name', 'published_at', 'content_updated_at', 'read_time', 'tags', 'ph', 'img',
        'image_path', 'image_meta', 'icon', 'views', 'is_une', 'status'];

    private function pub()
    {
        return Article::published()->with(['rubrique', 'region'])->orderByDesc('published_at');
    }

    private function list($query, int $limit = 60)
    {
        return $query->limit($limit)->get(self::LIST_COLUMNS)->map->toPublicArray()->values();
    }

    /**
     * Liste paginée en vraies URL (?page=N) : contenu distinct par page, canonical vers
     * elle-même et liens <a href> précédent/suivant (audit SEO 12/2026).
     */
    private function paginate($query, Request $request, string $baseUrl, array $keep = []): array
    {
        $raw = $request->query('page', 1);
        abort_unless(is_scalar($raw) && preg_match('/^[1-9]\d{0,5}$/', (string) $raw), 404);
        $page = (int) $raw;
        $total = (clone $query)->reorder()->count();
        $last = max(1, (int) ceil($total / self::PER_PAGE));
        abort_if($page > $last, 404);
        $items = $query->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE)
            ->get(self::LIST_COLUMNS)->map->toPublicArray()->values();
        $url = function (int $p) use ($baseUrl, $keep) {
            $q = array_filter($keep + ['page' => $p > 1 ? $p : null], fn ($v) => $v !== null && $v !== '');

            return $baseUrl.($q ? '?'.http_build_query($q) : '');
        };

        return [
            'items' => $items,
            'pagination' => [
                'page' => $page, 'last' => $last, 'total' => $total,
                'prev' => $page > 1 ? $url($page - 1) : null,
                'next' => $page < $last ? $url($page + 1) : null,
                'url' => $url($page),
            ],
        ];
    }

    /** Filtre de liste (?region= / ?rub=) : page de filtre non indexée, canonical vers la liste. */
    private function filterValue(Request $request, string $key, array $allowed): ?string
    {
        $v = $request->query($key);

        return is_string($v) && in_array($v, $allowed, true) ? $v : null;
    }

    private function breadcrumb(array $items): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
            'itemListElement' => collect([['Accueil', url('/')], ...$items])->values()
                ->map(fn ($it, $i) => array_filter(['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it[0], 'item' => $it[1] ?? null]))->all()];
    }

    private function collectionSchema(string $name, string $url, array $articles): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $name, 'url' => $url, 'inLanguage' => 'fr',
            'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => collect($articles)->values()
                ->map(fn ($a, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $a['url']])->all()]];
    }

    private function pageSuffix(array $pagination): string
    {
        return $pagination['page'] > 1 ? ' — page '.$pagination['page'] : '';
    }

    /** Rubrique, région ou toutes les Afriques : liste paginée + filtres + métadonnées. */
    private function listing(Request $request, array $opts)
    {
        $filterKey = $opts['mode'] === 'rubrique' ? 'region' : 'rub';
        $column = $filterKey === 'region' ? 'region_slug' : 'rubrique_slug';
        $counts = (clone $opts['query'])->reorder()->whereNotNull($column)
            ->selectRaw($column.' as v, COUNT(*) as n')->groupBy($column)->pluck('n', 'v');
        $filter = $this->filterValue($request, $filterKey, $counts->keys()->all());
        $query = $filter ? (clone $opts['query'])->where($column, $filter) : $opts['query'];
        // total de la liste non filtrée, compté avant la pagination (qui ajoute offset/limit à la requête)
        $total = (clone $opts['query'])->reorder()->count();
        $data = $this->paginate(clone $query, $request, $opts['url'], [$filterKey => $filter]);
        $p = $data['pagination'];

        return Inertia::render('Rubrique', [
            'mode' => $opts['mode'],
            'slug' => $opts['slug'],
            'title' => $opts['title'],
            'tagline' => $opts['tagline'],
            'articles' => $data['items'],
            'pagination' => $p,
            'filter' => ['key' => $filterKey, 'value' => $filter, 'total' => $total,
                'options' => $counts->map(fn ($n, $v) => ['value' => $v, 'count' => $n])->values()],
            'top' => $this->mostRead(),
        ])->withViewData($this->meta([
            'title' => $opts['title'].$this->pageSuffix($p).' — Afriquinfos',
            'description' => $opts['description'].($p['page'] > 1 ? ' Page '.$p['page'].'.' : ''),
            'canonical' => $filter ? $opts['url'] : $p['url'],
            'robots' => $filter ? 'noindex, follow' : null,
            'prev' => $filter ? null : $p['prev'],
            'next' => $filter ? null : $p['next'],
            'jsonld' => [
                $this->breadcrumb($opts['crumbs']),
                $this->collectionSchema($opts['title'], $p['url'], $data['items']->all()),
            ],
        ]));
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
        $meta = array_filter($meta, fn ($v) => $v !== null);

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
                // le choix du visiteur est demandé après affichage (/debat/{id}/mon-vote) : la page reste identique pour tous
                'voted' => null,
                'open' => (! $debate->start_date || $debate->start_date->toDateString() <= now()->toDateString())
                    && (! $debate->end_date || $debate->end_date->toDateString() >= now()->toDateString()),
                'question' => $debate->question,
                'pour' => ['text' => $debate->pour_text, 'who' => $debate->pour_who],
                'contre' => ['text' => $debate->contre_text, 'who' => $debate->contre_who],
                'base' => ['pour' => $debate->votes_pour, 'contre' => $debate->votes_contre],
            ] : null,
        ])->withViewData($this->meta([
            'canonical' => url('/'),
            // image du 1er article à la une (même choix que Home.vue) : demandée avant le CSS et le JS
            'preload' => $this->heroPreload($articles),
            'jsonld' => [
                ['@context' => 'https://schema.org', '@type' => 'NewsMediaOrganization', 'name' => 'Afriquinfos', 'url' => url('/'),
                    'logo' => asset('assets/img/logo-afriquinfos.png'), 'slogan' => 'Ni totems, ni tabous',
                    'sameAs' => ['https://www.facebook.com/afriquinfoscom/', 'https://x.com/AfriquinfosActu']],
                ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Afriquinfos', 'url' => url('/'), 'inLanguage' => 'fr',
                    'potentialAction' => ['@type' => 'SearchAction', 'target' => url('/recherche').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
            ],
        ]));
    }

    public function rubrique(Request $request, string $slug)
    {
        $rub = Rubrique::findOrFail($slug);
        if ($slug === 'portraits') {
            return redirect()->route('portraits', status: 301);
        }

        return $this->listing($request, [
            'mode' => 'rubrique', 'slug' => $slug, 'title' => $rub->label, 'tagline' => $rub->tagline,
            'query' => $this->pub()->where('rubrique_slug', $slug),
            'url' => url('/rubrique/'.$slug),
            'description' => $rub->tagline ?: 'Toute l’actualité '.$rub->label.' sur Afriquinfos.',
            'crumbs' => [[$rub->label, url('/rubrique/'.$slug)]],
        ]);
    }

    public function afriques(Request $request, ?string $region = null)
    {
        if ($region) {
            $reg = Region::findOrFail($region);

            return $this->listing($request, [
                'mode' => 'region', 'slug' => $region, 'title' => $reg->label,
                'tagline' => 'Toute l’actualité de la région, toutes rubriques confondues',
                'query' => $this->pub()->where('region_slug', $region),
                'url' => url('/afriques/'.$region),
                'description' => 'Toute l’actualité '.$reg->label.' : politique, économie, société, culture et sports de la région.',
                'crumbs' => [['Les Afriques', url('/afriques')], [$reg->label, url('/afriques/'.$region)]],
            ]);
        }

        return $this->listing($request, [
            'mode' => 'afriques', 'slug' => 'afriques', 'title' => 'Les Afriques', 'tagline' => 'Toutes les Afriques, sans détour',
            'query' => $this->pub()->whereNotNull('region_slug'),
            'url' => url('/afriques'),
            'description' => 'L’actualité des six régions du continent : Afrique australe, centrale, de l’Est, du Nord, de l’Ouest et océan Indien.',
            'crumbs' => [['Les Afriques', url('/afriques')]],
        ]);
    }

    /** Signatures distinctes des articles publiés (mises en cache 10 min). */
    private function authorNames()
    {
        return collect(Cache::remember('front.author-names', 600,
            fn () => Article::published()->whereNotNull('author_name')->distinct()->pluck('author_name')->all()));
    }

    private function heroPreload($articles): ?array
    {
        $hero = collect($articles)->filter(fn ($a) => ! empty($a['une']))->sortByDesc('date')->first();
        if (! $hero || empty($hero['src'])) {
            return null;
        }

        return array_filter(['src' => $hero['src'], 'srcset' => $hero['srcset'] ?? null, 'sizes' => '(min-width: 992px) 58vw, 100vw']);
    }

    /** Page auteur : identité, biographie, articles paginés, schema ProfilePage + Person. */
    public function author(Request $request, string $slug)
    {
        $generic = $slug === 'redaction-afriquinfos';
        if ($generic) {
            $names = $this->authorNames()->filter(fn ($n) => ArticleSeo::isGenericAuthor($n))->values()->all();
            $name = 'La rédaction d’Afriquinfos';
            $user = null;
        } else {
            // les signatures sont libres : retrouver le nom exact à partir du slug
            $name = User::all(['name'])->pluck('name')->first(fn ($n) => ArticleSeo::authorSlug($n) === $slug)
                ?? $this->authorNames()->first(fn ($n) => ArticleSeo::authorSlug($n) === $slug);
            abort_unless($name && ! ArticleSeo::isGenericAuthor($name), 404);
            $names = [$name];
            $user = User::where('name', $name)->where('status', '!=', 'suspendu')->first();
        }
        $query = $this->pub()->whereIn('author_name', $names);
        abort_if(! $user && ! $generic && ! (clone $query)->exists(), 404);
        $url = route('author', $slug);
        $data = $this->paginate($query, $request, $url);
        $p = $data['pagination'];
        $bio = $user?->bio ?: ($generic
            ? 'Les dépêches, synthèses et articles collectifs de la rédaction d’Afriquinfos, média panafricain d’information.'
            : null);
        $photo = $user?->photo_path ? asset('storage/'.$user->photo_path) : null;
        $specialties = collect(explode(',', (string) $user?->specialties))->map(fn ($x) => trim($x))->filter()->values();
        $person = array_filter([
            '@type' => $generic ? 'NewsMediaOrganization' : 'Person',
            'name' => $generic ? 'Afriquinfos' : $name,
            'url' => $url,
            'description' => $bio,
            'image' => $photo,
            'jobTitle' => $generic ? null : 'Journaliste',
            'knowsAbout' => $specialties->all() ?: null,
            'worksFor' => $generic ? null : ['@type' => 'NewsMediaOrganization', 'name' => 'Afriquinfos', 'url' => url('/')],
        ]);

        return Inertia::render('Auteur', [
            'author' => ['name' => $name, 'slug' => $slug, 'bio' => $bio, 'photo' => $photo,
                'specialties' => $specialties, 'generic' => $generic, 'role' => $generic ? 'Rédaction' : 'Journaliste à Afriquinfos'],
            'articles' => $data['items'],
            'pagination' => $p,
        ])->withViewData($this->meta([
            'title' => $name.$this->pageSuffix($p).' — Afriquinfos',
            'description' => $bio ? ArticleSeo::excerpt($bio) : 'Tous les articles de '.$name.' sur Afriquinfos, le média panafricain.',
            'canonical' => $p['url'],
            'og_type' => 'profile',
            'image' => $photo,
            'prev' => $p['prev'],
            'next' => $p['next'],
            'jsonld' => [
                ['@context' => 'https://schema.org', '@type' => 'ProfilePage', 'url' => $p['url'], 'mainEntity' => $person],
                $this->breadcrumb([[$name, $url]]),
            ],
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
        if ($a->slug !== $slug) {
            // la comparaison SQL ignore la casse : /article/COCODY-RIVIERA → forme canonique
            return redirect()->to(route('article.show', $a->slug).($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }
        // la lecture est comptée par /article/{slug}/vue après affichage : la page peut être mise en cache
        $article = $a->toPublicArray();
        $sameRub = $this->pub()->where('rubrique_slug', $a->rubrique_slug)->limit(50)->get(self::LIST_COLUMNS);
        $idx = $sameRub->search(fn ($x) => $x->id === $a->id);
        $related = $sameRub->reject(fn ($x) => $x->id === $a->id)->take(3)->map->toPublicArray()->values();
        $sameRegion = $a->region_slug
            ? $this->list($this->pub()->where('region_slug', $a->region_slug)->where('id', '!=', $a->id))->take(3)->values()
            : [];

        $canonical = route('article.show', $a->slug);
        $meta = $a->image_meta ?? [];
        $og = $meta['og'] ?? null;
        $image = $og ? asset('storage/'.$og['path']) : ($a->image_path ? asset('storage/'.$a->image_path) : asset('assets/img/og-default.jpg'));
        [$imageW, $imageH] = $og ? [$og['w'], $og['h']] : ($a->image_path ? [$meta['w'] ?? null, $meta['h'] ?? null] : [1200, 630]);
        $schemaImages = collect($meta['crops'] ?? [])->map(fn ($c) => asset('storage/'.$c['path']))->values()->all()
            ?: [$a->image_path ? asset('storage/'.$a->image_path) : asset('assets/img/og-default.jpg')];
        $description = ArticleSeo::description($a);
        $modified = $a->content_updated_at ?? $a->published_at ?? $a->updated_at;
        $author = ArticleSeo::isGenericAuthor($a->author_name)
            ? ['@type' => 'NewsMediaOrganization', 'name' => 'Afriquinfos', 'url' => ArticleSeo::authorUrl($a->author_name)]
            : ['@type' => 'Person', 'name' => $a->author_name, 'url' => ArticleSeo::authorUrl($a->author_name)];
        $rubUrl = $a->rubrique_slug === 'portraits' ? url('/portraits') : url('/rubrique/'.$a->rubrique_slug);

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
            'title' => ArticleSeo::pageTitle($a),
            'description' => $description,
            'canonical' => $canonical,
            'og_type' => 'article',
            'image' => $image,
            'image_w' => $imageW,
            'image_h' => $imageH,
            'image_alt' => $a->img ?: $a->title,
            'preload' => $a->image_path ? array_filter([
                'src' => asset('storage/'.$a->image_path),
                'srcset' => ImageVariants::publicSrcset($a->image_meta),
                'sizes' => '(min-width: 992px) 760px, 100vw',
            ]) : null,
            'extra' => array_filter([
                'article:published_time' => optional($a->published_at)->toIso8601String(),
                'article:modified_time' => optional($modified)->toIso8601String(),
                'article:section' => $a->rubrique?->label,
                'article:author' => ArticleSeo::authorUrl($a->author_name),
            ]),
            'jsonld' => [
                array_filter(['@context' => 'https://schema.org', '@type' => 'NewsArticle',
                    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
                    'headline' => mb_substr($a->title, 0, 110), 'description' => $description, 'image' => $schemaImages,
                    'datePublished' => optional($a->published_at)->toIso8601String(),
                    'dateModified' => optional($modified)->toIso8601String(), 'inLanguage' => 'fr',
                    'author' => [$author],
                    'articleSection' => $a->rubrique?->label, 'keywords' => implode(', ', $a->tags ?? []) ?: null,
                    'wordCount' => ArticleSeo::wordCount(ArticleSeo::bodyText($a->body)),
                    'publisher' => ['@type' => 'NewsMediaOrganization', 'name' => 'Afriquinfos', 'url' => url('/'),
                        'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/img/logo-afriquinfos.png'), 'width' => 600, 'height' => 214]]]),
                $this->breadcrumb(array_values(array_filter([
                    [$a->rubrique?->label ?? 'Actualité', $rubUrl],
                    $a->region ? [$a->region->label, url('/afriques/'.$a->region_slug)] : null,
                    [$a->title, $canonical],
                ]))),
            ],
        ]));
    }

    /** Compte une lecture après affichage (POST, jamais mis en cache). */
    public function view(Request $request, string $slug)
    {
        $a = Article::published()->where('slug', $slug)->first(['id', 'slug', 'views']);
        abort_unless($a, 404);
        $this->recordView($request, $a);

        return response()->noContent();
    }

    public function portraits()
    {
        $rub = Rubrique::find('portraits');

        $data = $this->paginate($this->pub()->where('rubrique_slug', 'portraits'), request(), url('/portraits'));
        $p = $data['pagination'];

        return Inertia::render('Portraits', [
            'articles' => $data['items'],
            'pagination' => $p,
            'tagline' => $rub?->tagline,
        ])->withViewData($this->meta([
            'title' => 'Portraits'.$this->pageSuffix($p).' — Afriquinfos',
            'description' => $rub?->tagline,
            'canonical' => $p['url'],
            'prev' => $p['prev'],
            'next' => $p['next'],
            'jsonld' => [$this->breadcrumb([['Portraits', url('/portraits')]]),
                $this->collectionSchema('Portraits', $p['url'], $data['items']->all())],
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

    /** Adresses qui ne doivent jamais recevoir la page 404 éditoriale (Inertia). */
    public static function isTechnicalPath(Request $request): bool
    {
        return $request->expectsJson() || ! $request->isMethodSafe()
            || $request->is('admin', 'admin/*', 'storage/*', 'build/*', 'sitemaps/*')
            || (bool) preg_match('/\.(xml|txt|json|js|css|map|png|jpe?g|webp|avif|gif|svg|ico|woff2?)$/i', $request->path());
    }

    /**
     * Page introuvable dans la mise en page du site (statut 404 conservé) : rubrique proche de
     * l'adresse demandée, articles dont le titre reprend ses mots, derniers articles publiés.
     */
    public function notFound(Request $request)
    {
        // ressources techniques (assets, sitemaps, admin…) : 404 brute, sans page éditoriale
        abort_if(self::isTechnicalPath($request), 404);

        $segments = array_values(array_filter(explode('/', strtolower(trim($request->path(), '/')))));
        $last = (string) (end($segments) ?: '');
        $suggest = [];
        // rubrique ou région proche (faute de frappe, adresse tronquée : /rubrique/politi)
        $places = Rubrique::all(['slug', 'label'])->map(fn ($r) => ['label' => $r->label, 'url' => $r->slug === 'portraits' ? url('/portraits') : url('/rubrique/'.$r->slug), 'slug' => $r->slug])
            ->concat(Region::all(['slug', 'label'])->map(fn ($r) => ['label' => $r->label, 'url' => url('/afriques/'.$r->slug), 'slug' => $r->slug]));
        if (strlen($last) >= 3) {
            foreach ($places as $p) {
                if (str_starts_with($p['slug'], $last) || str_starts_with($last, $p['slug']) || levenshtein($last, $p['slug']) <= 2) {
                    $suggest[] = ['label' => $p['label'], 'url' => $p['url']];
                }
            }
        }
        // articles dont le titre contient les mots les plus longs de l'adresse
        $words = collect(preg_split('/[-_.]+/', $last))->filter(fn ($w) => mb_strlen($w) >= 4 && ! in_array($w, ArticleSeo::STOP_WORDS, true) && ! ctype_digit($w))
            ->sortByDesc(fn ($w) => mb_strlen($w))->take(3)->values();
        $matches = collect();
        if ($words->count() >= 1 && ! in_array($segments[0] ?? '', ['rubrique', 'afriques', 'admin'], true)) {
            $q = $this->pub();
            foreach ($words->take(2) as $w) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $w).'%';
                // le slug (sans accents) rattrape « presidentiel » contre « présidentiel »
                $q->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('slug', 'like', $like));
            }
            $matches = $this->list($q, 4);
        }

        return Inertia::render('Erreur', [
            'path' => '/'.implode('/', $segments),
            'query' => $words->implode(' '),
            'suggestions' => array_values(array_slice(array_unique($suggest, SORT_REGULAR), 0, 4)),
            'matches' => $matches,
            'latest' => $this->list($this->pub(), 6),
        ])->withViewData($this->meta([
            'title' => 'Page introuvable — Afriquinfos',
            'description' => 'Cette adresse n’existe pas ou plus sur Afriquinfos.',
            'robots' => 'noindex, follow',
            'canonical' => url('/'),
        ]))->toResponse($request)->setStatusCode(404);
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
