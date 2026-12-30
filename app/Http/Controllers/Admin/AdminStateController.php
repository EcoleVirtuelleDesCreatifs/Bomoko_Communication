<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TeamInvitation;
use App\Models\Article;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\Debate;
use App\Models\Event;
use App\Models\Region;
use App\Models\Rubrique;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\UserEvent;
use App\Support\ArticleHtml;
use App\Support\ArticleSeo;
use App\Support\CloudflarePurge;
use App\Support\EditorialStats;
use App\Support\GoogleAnalytics;
use App\Support\ImageVariants;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AdminStateController extends Controller
{
    /** Articles dont les variantes d'image et le cache CDN sont à mettre à jour après la transaction. */
    private array $touchedArticles = [];

    private const BLOB_KEYS = ['flash', 'medias', 'ads', 'campaigns', 'slots', 'settings', 'log', 'history'];

    public function app(Request $request)
    {
        return view('admin', [
            'state' => $this->state(),
            'me' => $request->user()?->only('name', 'email'),
        ]);
    }

    public function show()
    {
        return response()->json($this->state());
    }

    public function gaStats(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'chef'], true), 403);
        $validated = $request->validate([
            'start' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:end'],
            'end' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        return response()->json(app(GoogleAnalytics::class)->summary($validated['start'] ?? null, $validated['end'] ?? null));
    }

    public function article(string $slug)
    {
        $a = $this->visibleArticles()->where('slug', $slug)->firstOrFail();

        return response()->json([
            'body' => array_map(fn ($block) => is_string($block) && str_starts_with(ltrim($block), '<')
                ? app(ArticleHtml::class)->sanitize($block) : $block, $a->body ?? []),
            'person' => $a->person,
            'image_path' => $a->image_path,
        ]);
    }

    public function articles(Request $request)
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $rows = $this->visibleArticles()->orderByDesc('published_at');
        if (mb_strlen($q) >= 2) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $rows->where(fn ($w) => $w->where('title', 'like', $like)
                ->orWhere('slug', 'like', $like)
                ->orWhere('author_name', 'like', $like))
                ->limit(40);
        } else {
            $rows->limit(1500);
        }
        $rows = $rows
            ->get(['id', 'slug', 'rubrique_slug', 'region_slug', 'country', 'ph', 'img',
                'image_path', 'views', 'title', 'chapo', 'author_name', 'published_at',
                'updated_at', 'read_time', 'tags', 'status', 'meta_desc', 'seo_title', 'is_une',
                'person', 'icon', 'media_id', 'user_id']);

        return response()->json($rows->map(fn ($a) => $this->articleItem($a))->all());
    }

    private function articleItem(Article $a): array
    {
        return array_filter([
            'id' => $a->slug,
            'userId' => $a->user_id ? 'u'.$a->user_id : null,
            'slug' => $a->slug,
            'rub' => $a->rubrique_slug,
            'region' => $a->region_slug,
            'country' => $a->country,
            'ph' => $a->ph,
            'img' => $a->img,
            'src' => $a->image_path ? asset('storage/'.$a->image_path) : null,
            'views' => $a->views,
            'title' => $a->title,
            'chapo' => $a->chapo,
            'author' => $a->author_name,
            'date' => optional($a->published_at)->toIso8601String(),
            'updated' => optional($a->updated_at)->toIso8601String(),
            'read' => $a->read_time,
            'tags' => $a->tags ?? [],
            'status' => $a->status,
            'meta' => $a->meta_desc,
            'seoTitle' => $a->seo_title,
            'une' => (bool) $a->is_une,
            'person' => $a->person,
            'icon' => $a->icon,
            'mediaId' => $a->media_id,
        ], fn ($v) => $v !== null);
    }

    /** $remote=false : aucune requête réseau vers Google Analytics, seules les données en cache sont lues. */
    private function state(bool $remote = true): array
    {
        $blob = DB::table('admin_data')->pluck('value', 'key')
            ->map(fn ($v) => json_decode($v, true))->all();

        $state = [
            'v' => 1,
            'generatedAt' => now()->toIso8601String(),
            'users' => User::all()->map(fn ($u) => [
                'id' => 'u'.$u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role ?? 'journaliste',
                'status' => $u->status ?? 'actif',
                'last' => optional($u->last_login_at)->toIso8601String(),
                // profil public (page /auteur/{slug})
                'bio' => $u->bio ?? '',
                'specialties' => $u->specialties ?? '',
                'photo' => $u->photo_path ? asset('storage/'.$u->photo_path) : '',
            ])->values()->all(),
            'sessions' => UserEvent::with('user:id,name,email')
                ->latest('created_at')->limit(300)->get()
                ->map(fn ($e) => [
                    'who' => $e->user?->name ?? 'Compte supprimé',
                    'email' => $e->user?->email ?? '',
                    'event' => $e->event,
                    'at' => optional($e->created_at)->toIso8601String(),
                    'ip' => $e->ip,
                ])->values()->all(),
            'rubriques' => Rubrique::all()->map(fn ($r) => [
                'id' => $r->slug, 'label' => $r->label, 'tagline' => $r->tagline,
                'menu' => (bool) $r->in_menu, 'order' => $r->sort,
            ])->values()->all(),
            'regions' => Region::all()->map(fn ($r) => [
                'id' => $r->slug, 'label' => $r->label, 'order' => $r->sort,
            ])->values()->all(),
            'articles' => $this->visibleArticles()->orderByDesc('published_at')->limit(1500)
                ->get(['id', 'slug', 'rubrique_slug', 'region_slug', 'country', 'ph', 'img',
                    'image_path', 'views', 'title', 'chapo', 'author_name', 'published_at',
                    'updated_at', 'read_time', 'tags', 'status', 'meta_desc', 'seo_title', 'is_une',
                    'person', 'icon', 'media_id', 'user_id'])
                ->map(fn ($a) => $this->articleItem($a))->values()->all(),
            'agenda' => Event::all()->map(fn ($e) => [
                'id' => $e->slug,
                'date' => $e->start_date->toDateString(),
                'end' => $e->end_date?->toDateString(),
                'title' => $e->title,
                'city' => $e->city,
                'country' => $e->country,
                'cat' => $e->cat,
                'desc' => $e->desc,
            ])->values()->all(),
            'comments' => Comment::with('article:id,slug')->get()->map(fn ($c) => [
                'id' => 'c'.$c->id,
                'articleId' => $c->article?->slug,
                'author' => $c->author,
                'email' => $c->email,
                'text' => $c->text,
                'date' => $c->created_at?->toIso8601String(),
                'status' => $c->status,
                'reply' => $c->reply,
            ])->values()->all(),
            'messages' => ContactMessage::latest()->limit(200)->get()->map(fn ($m) => [
                'id' => 'msg'.$m->id,
                'name' => $m->name,
                'email' => $m->email,
                'subject' => $m->subject,
                'message' => $m->message,
                'date' => $m->created_at?->toIso8601String(),
                'read' => (bool) $m->read,
            ])->values()->all(),
            'subscribers' => Subscriber::all()->map(fn ($s) => [
                'id' => 's'.$s->id,
                'name' => $s->name,
                'email' => $s->email,
                'country' => $s->country,
                'since' => $s->created_at?->toIso8601String(),
                'status' => $s->status,
            ])->values()->all(),
            'debats' => Debate::orderBy('start_date', 'desc')->get()->map(fn ($d) => [
                'id' => 'd'.$d->id,
                'question' => $d->question,
                'pour' => ['text' => $d->pour_text, 'who' => $d->pour_who],
                'contre' => ['text' => $d->contre_text, 'who' => $d->contre_who],
                'votes' => ['pour' => $d->votes_pour, 'contre' => $d->votes_contre],
                'start' => $d->start_date?->toDateString(),
                'end' => $d->end_date?->toDateString(),
            ])->values()->all(),
        ];

        foreach (self::BLOB_KEYS as $key) {
            $state[$key] = $blob[$key] ?? $this->defaultBlob($key);
        }

        $legacyCampaigns = array_map(fn ($c) => array_merge($c, ['status' => 'historique_non_verifie']), $state['campaigns'] ?? []);
        $state['campaigns'] = array_merge(app(NewsletterController::class)->items(), $legacyCampaigns);

        if (is_array($state['medias'] ?? null)) {
            $state['medias'] = array_values(array_filter($state['medias'], function ($m) {
                $d = $m['data'] ?? '';

                return str_starts_with($d, 'data:image/') || str_starts_with($d, 'http') || str_starts_with($d, '/');
            }));
        }

        $state['adMetrics'] = DB::table('ad_metrics')->get()
            ->mapWithKeys(fn ($m) => [$m->ad_key => ['imp' => (int) $m->impressions, 'clk' => (int) $m->clicks]])->all();
        $state['flashMetrics'] = DB::table('flash_metrics')->get()
            ->mapWithKeys(fn ($m) => [$m->flash_key => ['imp' => (int) $m->impressions, 'clk' => (int) $m->clicks]])->all();
        $admin = auth()->user()->role === 'admin';
        $editor = in_array(auth()->user()->role, ['admin', 'chef'], true);
        if (! $admin) {
            $state['sessions'] = [];
        }
        if (! $editor) {
            foreach (['subscribers', 'messages', 'comments', 'adMetrics', 'flashMetrics', 'log', 'ads', 'campaigns', 'slots', 'settings', 'flash', 'debats', 'agenda'] as $key) {
                $state[$key] = [];
            }
            $state['users'] = array_map(fn ($u) => array_intersect_key($u, array_flip(['id', 'name', 'role', 'status'])), $state['users']);
            foreach ($state['users'] as &$u) {
                if ($u['id'] === 'u'.auth()->id()) {
                    $u['email'] = auth()->user()->email;
                }
            }
            unset($u);
        }
        if ($editor) {
            $audit = DB::table('admin_audit_events')->orderByDesc('id')->limit(200)->get()
                ->map(fn ($e) => ['who' => $e->who, 'what' => $e->action, 'at' => Carbon::parse($e->created_at)->toIso8601String()])->all();
            $state['log'] = array_slice(array_merge($audit, $state['log'] ?? []), 0, 200);
        }
        $state['revisions'] = [];
        foreach (['rubriques', 'regions', 'agenda', 'comments', 'subscribers', 'messages', 'debats', 'users', 'flash', 'medias', 'ads', 'campaigns', 'slots', 'settings'] as $key) {
            $value = $state[$key] ?? [];
            if ($key === 'users') {
                $value = array_map(function ($u) {
                    unset($u['last']);

                    return $u;
                }, $value);
            }
            if ($key === 'debats') {
                $value = array_map(function ($d) {
                    unset($d['votes']);

                    return $d;
                }, $value);
            }
            $state['revisions'][$key] = hash('sha256', json_encode($value, JSON_THROW_ON_ERROR));
        }
        $state['teamStats'] = $editor ? $this->teamStats() : [];
        $stats = app(EditorialStats::class);
        $me = auth()->user();
        $state['publicationStats'] = $stats->publications($editor ? null : $me);
        $state['weekdayStats'] = $stats->weekdayProduction($editor ? null : $me);
        $state['dashboardStats'] = $stats->dashboard($editor ? null : $me);
        $state['gaStats'] = $editor && $remote ? app(GoogleAnalytics::class)->summary() : [];
        $geoData = app(GoogleAnalytics::class)->geo($remote);
        $state['readerStats'] = [];
        $state['readerGeo'] = [];
        if (! $editor) {
            $own = Article::published();
            $this->ownArticles($own, $me);
            $state['readerStats'] = ['readers' => (int) $own->sum('views'), 'articles' => (int) $own->clone()->count()];
            $state['readerGeo'] = $geoData;
        }
        $cityRows = collect($geoData['articleCities'] ?? []);
        $countryRows = collect($geoData['articleCountries'] ?? []);
        $publishedQuery = Article::published()->whereBetween('published_at', [now()->startOfDay(), now()->endOfDay()]);
        if (! $editor) {
            $this->ownArticles($publishedQuery, $me);
        }
        $state['publishedToday'] = $publishedQuery
            ->orderByDesc('published_at')->get(['id', 'slug', 'rubrique_slug', 'region_slug', 'country', 'ph', 'img',
                'image_path', 'views', 'title', 'chapo', 'author_name', 'published_at', 'updated_at', 'read_time',
                'tags', 'status', 'meta_desc', 'is_une', 'person', 'icon', 'media_id', 'user_id'])
            ->map(fn ($a) => $this->articleItem($a))->all();
        $topQuery = Article::published()->orderByDesc('views')->limit(5);
        if (! $editor) {
            $this->ownArticles($topQuery, $me);
        }
        $state['topMine'] = $topQuery->get(['id', 'slug', 'rubrique_slug', 'country', 'ph', 'img', 'image_path', 'views', 'title', 'author_name', 'published_at', 'updated_at', 'status', 'user_id'])
            ->map(function ($a) use ($cityRows, $countryRows) {
                $item = $this->articleItem($a);
                $item['cities'] = $cityRows->filter(fn ($r) => str_ends_with($r[0], '/article/'.$a->slug))->groupBy(1)
                    ->map(fn ($g, $c) => ['city' => $c, 'users' => (int) round(collect($g)->sum(2))])
                    ->sortByDesc('users')->take(3)->values()->all();
                $item['countries'] = $countryRows->filter(fn ($r) => str_ends_with($r[0], '/article/'.$a->slug))->groupBy(1)
                    ->map(fn ($g, $c) => ['country' => $c, 'users' => (int) round(collect($g)->sum(2))])
                    ->sortByDesc('users')->take(3)->values()->all();

                return $item;
            })->all();
        $loaded = array_flip(array_column($state['articles'], 'id'));
        foreach ($state['publishedToday'] as $item) {
            if (! isset($loaded[$item['id']])) {
                $state['articles'][] = $item;
            }
        }

        return $state;
    }

    private function teamStats(): array
    {
        $start = now()->startOfDay();
        $end = now()->endOfDay();
        $totals = Article::published()->select('user_id', 'author_name')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN published_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS today', [$start, $end])
            ->groupBy('user_id', 'author_name')->get();
        $logins = DB::table('user_events')->where('event', 'connexion')->whereBetween('created_at', [$start, $end])
            ->select('user_id')->selectRaw('COUNT(*) AS total')->groupBy('user_id')->pluck('total', 'user_id');
        $users = User::all(['id', 'name']);

        return $users->mapWithKeys(function ($user) use ($users, $totals, $logins) {
            $unique = $users->where('name', $user->name)->count() === 1;
            $rows = $totals->filter(fn ($a) => (int) $a->user_id === $user->id ||
                (! $a->user_id && $unique && $a->author_name === $user->name));

            return ['u'.$user->id => ['total' => (int) $rows->sum('total'), 'today' => (int) $rows->sum('today'),
                'logins' => (int) ($logins[$user->id] ?? 0)]];
        })->all();
    }

    private function ownArticles($query, User $user)
    {
        $unique = User::where('name', $user->name)->count() === 1;

        return $query->where(fn ($q) => $q->where('user_id', $user->id)
            ->when($unique, fn ($q) => $q->orWhere(
                fn ($q) => $q->whereNull('user_id')->where('author_name', $user->name))));
    }

    private function visibleArticles()
    {
        $query = Article::query();
        $user = auth()->user();
        if (! in_array($user->role, ['admin', 'chef'], true)) {
            $this->ownArticles($query, $user);
        }

        return $query;
    }

    private function defaultBlob(string $key)
    {
        return match ($key) {
            'settings' => [
                'name' => 'Afriquinfos',
                'timezone' => 'Africa/Abidjan',
                'slogan' => 'L’actualité africaine, par des journalistes africains.',
                'emailRedaction' => 'redaction@afriquinfos.com',
                'emailPub' => 'pub@afriquinfos.com',
                'facebook' => 'https://facebook.com/afriquinfos',
                'x' => 'https://x.com/afriquinfos',
                'linkedin' => 'https://linkedin.com/company/afriquinfos',
                'youtube' => 'https://youtube.com/@afriquinfos',
                'perPage' => 12,
                'moderation' => true,
                'maintenance' => false,
            ],
            'slots' => [
                ['id' => 'billboard', 'name' => 'Billboard accueil', 'where' => 'Accueil, sous la rubrique Politique', 'w' => 970, 'h' => 250, 'format' => '970 × 250'],
                ['id' => 'pave', 'name' => 'Pavé article', 'where' => 'Colonne de droite des articles', 'w' => 300, 'h' => 250, 'format' => '300 × 250'],
                ['id' => 'sky', 'name' => 'Skyscraper rubrique', 'where' => 'Pages rubriques, colonne de droite', 'w' => 160, 'h' => 600, 'format' => '160 × 600'],
                ['id' => 'habillage', 'name' => 'Habillage accueil', 'where' => 'Fond de page de l’accueil', 'w' => 1920, 'h' => 1080, 'format' => '1920 × 1080'],
                ['id' => 'mobile', 'name' => 'Bannière mobile', 'where' => 'Haut des pages sur téléphone', 'w' => 320, 'h' => 100, 'format' => '320 × 100'],
                ['id' => 'newsletter', 'name' => 'Bannière newsletter', 'where' => 'Le brief panafricain', 'w' => 600, 'h' => 200, 'format' => '600 × 200'],
                ['id' => 'top', 'name' => 'Bannière haut de page', 'where' => 'Sous la barre du haut, toutes les pages', 'w' => 970, 'h' => 90, 'format' => '970 × 90'],
            ],
            'flash' => Article::published()->orderByDesc('published_at')->limit(5)->get()
                ->map(fn ($a) => ['id' => 'f'.$a->id, 'articleId' => $a->slug, 'text' => $a->title, 'auto' => true, 'active' => true])
                ->values()->all(),
            'medias' => Article::whereNotNull('image_path')->orderByDesc('published_at')
                ->limit(300)->get(['image_path', 'img'])
                ->unique('image_path')->values()
                ->map(fn ($a, $i) => [
                    'id' => 'm'.$i,
                    'name' => mb_convert_encoding($a->img ?: basename($a->image_path), 'UTF-8', 'UTF-8'),
                    'ph' => 'ink',
                    'data' => asset('storage/'.$a->image_path),
                ])->all(),
            'history' => null,
            default => [],
        };
    }

    public function save(Request $request)
    {
        abort_unless($request->input('protocol') === 2, 409, 'Rechargez l’administration avant de sauvegarder.');
        $s = $request->json()->all();
        abort_if(array_key_exists('campaigns', $s), 422, 'Rechargez l’administration et utilisez le formulaire newsletter dédié.');
        $admin = $request->user()->role === 'admin';
        $editor = in_array($request->user()->role, ['admin', 'chef'], true);
        $methods = ['rubriques' => 'syncRubriques', 'regions' => 'syncRegions', 'agenda' => 'syncEvents',
            'comments' => 'syncComments', 'subscribers' => 'syncSubscribers', 'messages' => 'syncMessages', 'debats' => 'syncDebates'];
        $keys = array_merge(array_keys($methods), ['users', 'articles', 'flash', 'medias', 'ads', 'campaigns', 'slots', 'settings']);
        foreach ($keys as $key) {
            if (! array_key_exists($key, $s)) {
                continue;
            }
            abort_unless(is_array($s[$key]), 422, 'Format invalide : '.$key);
            abort_unless($key === 'articles' || $key === 'medias' || ($editor && ! in_array($key, ['users', 'settings', 'slots'], true)) || $admin, 403);
        }
        $request->validate([
            'articles' => 'sometimes|array|max:100', 'articles.*.id' => 'required|string|max:255',
            'articles.*.title' => 'required|string|max:255', 'articles.*.status' => 'required|in:publie,programme,relecture,brouillon,corbeille',
            'articles.*.date' => 'nullable|date', 'articles.*.body' => 'sometimes|array',
            'articles.*.body.*' => 'string', 'articles.*.rub' => 'required|exists:rubriques,slug',
            'articles.*.region' => 'nullable|exists:regions,slug', 'revisions' => 'present|array',
            'articles.*.seoTitle' => 'nullable|string|max:'.ArticleSeo::TITLE_MAX, 'articles.*.meta' => 'nullable|string|max:300',
            'articles.*.slug' => 'nullable|string|max:255', 'articles.*.renameSlug' => 'sometimes|boolean',
            'users.*.id' => 'required|string', 'users.*.name' => 'required|string|max:255',
            'users.*.email' => 'required|email|max:255', 'users.*.role' => 'required|in:admin,chef,journaliste,contributeur',
            'users.*.status' => 'required|in:actif,invite,suspendu',
            'users.*.resend' => 'nullable|boolean',
            'usersDeleted' => 'sometimes|array', 'usersDeleted.*' => 'required|string|max:255|distinct',
            'flash.*.id' => 'required|string|max:255', 'flash.*.active' => 'required|boolean',
            'flash.*.text' => 'required|string|max:1000', 'flash.*.start' => 'nullable|date_format:Y-m-d',
            'flash.*.end' => 'nullable|date_format:Y-m-d', 'flash.*.url' => 'nullable|url|max:500',
            'medias.*.id' => 'required|string|max:255', 'medias.*.data' => 'required|string',
            'mediaSync' => 'sometimes|in:delta', 'mediaBase' => 'required_if:mediaSync,delta|array',
            'mediaBase.*' => 'nullable|array', 'mediaDeleted' => 'sometimes|array', 'mediaDeleted.*' => 'required|string|max:255|distinct',
        ]);
        $this->warnings = [];
        $this->invitations = [];
        $saved = [];
        try {
            DB::transaction(function () use ($s, $request, $methods, $keys, &$saved) {
                DB::table('admin_data')->insertOrIgnore(['key' => '_sync_lock', 'value' => '{}', 'updated_at' => now()]);
                DB::table('admin_data')->where('key', '_sync_lock')->lockForUpdate()->first();
                $current = $this->state(remote: false);
                $mediaDelta = ($s['mediaSync'] ?? null) === 'delta';
                if ($mediaDelta) {
                    $storedMedias = DB::table('admin_data')->where('key', 'medias')->value('value');
                    $mediaRows = $storedMedias === null ? $current['medias'] : json_decode($storedMedias, true, 512, JSON_THROW_ON_ERROR);
                    $s['medias'] = $this->mergeMediaChanges($mediaRows, $s['medias'] ?? [], $s['mediaBase'], $s['mediaDeleted'] ?? []);
                }
                foreach ($keys as $key) {
                    if (! array_key_exists($key, $s) || $key === 'articles' || ($key === 'medias' && $mediaDelta)) {
                        continue;
                    }
                    abort_unless(($s['revisions'][$key] ?? null) === ($current['revisions'][$key] ?? null), 409,
                        'Conflit sur '.$key.' : rechargez les données avant de réessayer.');
                    if (isset($methods[$key]) || $key === 'users') {
                        $missing = array_diff(array_column($current[$key], 'id'), array_column($s[$key], 'id'));
                        if ($key === 'users') {
                            $missing = array_diff($missing, $s['usersDeleted'] ?? []);
                        }
                        abort_if($missing !== [], 422, 'La suppression implicite est désactivée pour préserver les données : '.$key);
                    }
                }
                foreach ($methods as $key => $method) {
                    if (array_key_exists($key, $s)) {
                        $this->{$method}($s[$key]);
                    }
                }
                if (isset($s['users'])) {
                    $this->syncUsers($s['users'], $request->user(), $s['usersDeleted'] ?? []);
                }
                if (isset($s['articles'])) {
                    $saved = $this->syncArticles($s['articles'], $s['medias'] ?? $current['medias'] ?? []);
                }
                foreach (['flash', 'medias', 'ads', 'campaigns', 'slots', 'settings'] as $key) {
                    if (! array_key_exists($key, $s)) {
                        continue;
                    }
                    $value = $s[$key];
                    if ($key === 'medias') {
                        $paths = $this->resolveMedias($value);
                        foreach ($value as &$media) {
                            if (isset($paths[$media['id']]['path'])) {
                                $media['data'] = asset('storage/'.$paths[$media['id']]['path']);
                            }
                        }
                        unset($media);
                    }
                    if ($key === 'ads') {
                        $value = $this->storeAdVisuals($value);
                    }
                    DB::table('admin_data')->updateOrInsert(['key' => $key], [
                        'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now(),
                    ]);
                }
                foreach ($keys as $key) {
                    if ($key !== 'articles' && array_key_exists($key, $s)) {
                        $this->audit('Modification de la section '.$key);
                    }
                }
            });
        } catch (HttpExceptionInterface $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], $e->getStatusCode());
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'Sauvegarde annulée. Consultez le journal serveur.'], 500);
        }
        $this->sendInvitations();
        $this->afterArticlesSaved();
        $state = $this->state(remote: false);

        return response()->json(['ok' => true, 'articles' => $saved, 'revisions' => $state['revisions'],
            'resources' => array_intersect_key($state, array_diff_key($s, ['articles' => true, 'revisions' => true, 'protocol' => true])),
            'log' => $state['log'], 'teamStats' => $state['teamStats'], 'publishedToday' => $state['publishedToday'], 'topMine' => $state['topMine'], 'publicationStats' => $state['publicationStats'], 'dashboardStats' => $state['dashboardStats'], 'warnings' => $this->warnings]);
    }

    /** Hors transaction : variantes d'image (WebP, og:image) et purge du cache CDN. */
    private function afterArticlesSaved(): void
    {
        foreach ($this->touchedArticles as $id => $info) {
            $article = Article::with(['rubrique', 'region'])->find($id);
            if (! $article) {
                continue;
            }
            if ($article->image_path && (($article->image_meta['v'] ?? null) !== ImageVariants::VERSION || $info['imageChanged'])) {
                try {
                    ImageVariants::refresh($article);
                } catch (\Throwable $e) {
                    report($e); // l'article reste publié avec l'image d'origine
                }
            }
            if ($info['public']) {
                CloudflarePurge::article($article, $info['oldSlug']);
            }
        }
        $this->touchedArticles = [];
    }

    private function audit(string $action): void
    {
        DB::table('admin_audit_events')->insert([
            'user_id' => auth()->id(), 'who' => auth()->user()->name,
            'action' => $action, 'created_at' => now(),
        ]);
    }

    private array $warnings = [];

    /** @var array<int, array{User, string}> */
    private array $invitations = [];

    /** Après la transaction : un SMTP lent ne bloque pas les autres sauvegardes, une annulation n'envoie rien. */
    private function sendInvitations(): void
    {
        foreach ($this->invitations as [$user, $label]) {
            try {
                Mail::to($user->email)->send(new TeamInvitation($user));
            } catch (\Throwable $e) {
                report($e);
                $this->warnings[] = 'Invitation '.$label.' à '.$user->email.' : '.$e->getMessage();
            }
        }
        $this->invitations = [];
    }

    private function syncRubriques(array $items): void
    {
        $ids = collect($items)->pluck('id')->filter()->all();
        foreach ($items as $r) {
            Rubrique::updateOrCreate(['slug' => $r['id']], [
                'label' => $r['label'] ?? $r['id'],
                'tagline' => $r['tagline'] ?? null,
                'in_menu' => $r['menu'] ?? true,
                'sort' => $r['order'] ?? 0,
            ]);
        }

    }

    private function syncRegions(array $items): void
    {
        $ids = collect($items)->pluck('id')->filter()->all();
        foreach ($items as $r) {
            Region::updateOrCreate(['slug' => $r['id']], [
                'label' => $r['label'] ?? $r['id'],
                'sort' => $r['order'] ?? 0,
            ]);
        }

    }

    private function mergeMediaChanges(array $current, array $changes, array $bases, array $deleted): array
    {
        $items = collect($current)->keyBy('id')->all();
        abort_if(count($items) !== count($current), 409, 'La médiathèque contient des identifiants en double : vérification nécessaire avant modification.');
        $updates = collect($changes)->keyBy('id')->all();
        abort_if(count($updates) !== count($changes) || array_intersect(array_keys($updates), $deleted) !== [], 422, 'Opérations média contradictoires.');
        foreach (array_merge(array_keys($updates), $deleted) as $id) {
            abort_unless(array_key_exists($id, $bases), 422, 'Version initiale du média manquante.');
            $existing = $items[$id] ?? null;
            $incoming = $updates[$id] ?? null;
            abort_if($existing != $bases[$id] && $existing != $incoming, 409,
                'Conflit sur le média '.$id.' : ce visuel a été modifié par un autre rédacteur. Votre article reste conservé dans cet onglet.');
            if ($incoming === null) {
                unset($items[$id]);
            } else {
                $items[$id] = $incoming;
            }
        }

        return array_values($items);
    }

    private function syncArticles(array $items, array $medias = []): array
    {
        $mediaMap = $this->resolveMedias($medias);
        $mediaSources = array_map(fn ($media) => isset($media['path']) ? asset('storage/'.$media['path']) : $media['img'], $mediaMap);
        $saved = [];
        foreach ($items as $a) {
            $media = $mediaMap[$a['mediaId'] ?? ''] ?? null;
            $slug = $a['id'];
            $existing = Article::where('slug', $slug)->lockForUpdate()->first();
            $editor = in_array(auth()->user()->role, ['admin', 'chef'], true);
            if ($existing) {
                $uniqueName = User::where('name', auth()->user()->name)->count() === 1;
                abort_unless($editor || $existing->user_id === auth()->id() ||
                    (! $existing->user_id && $uniqueName && $existing->author_name === auth()->user()->name), 403,
                    'Cet article appartient à un autre membre.');
                // version plus récente en base (autre administrateur ou onglet) : ne pas écraser
                abort_unless(($a['baseUpdated'] ?? null) === $existing->updated_at?->toIso8601String(), 409,
                    'Conflit sur « '.$existing->title.' ». Votre texte est conservé dans cet onglet ; rechargez la version serveur avant de fusionner.');
            } else {
                abort_if(DB::table('slug_redirects')->where('old_slug', $slug)->exists(), 409, 'Cette ancienne URL a été renommée. Rechargez l’article.');
            }
            abort_unless($editor || in_array($a['status'], ['brouillon', 'relecture'], true) ||
                (auth()->user()->role === 'journaliste' && $a['status'] === 'programme'), 403,
                'Publication immédiate réservée à la rédaction en chef ; programmation réservée aux journalistes et à la rédaction en chef.');
            if ($a['status'] === 'programme') {
                abort_if(empty($a['date']), 422, 'Choisissez une date et une heure pour la programmation.');
                $scheduledAt = Carbon::parse($a['date'])->utc()->startOfSecond();
                $unchangedSchedule = $existing?->status === 'programme' && $existing->published_at?->equalTo($scheduledAt);
                abort_unless($scheduledAt->isFuture() || $unchangedSchedule, 422, 'Une nouvelle programmation doit avoir une date et une heure futures.');
                $a['date'] = $scheduledAt->toIso8601String();
            }
            $oldStatus = $existing?->status;
            $publishing = in_array($a['status'], ['publie', 'programme'], true);
            $wasPublic = in_array($oldStatus, ['publie', 'programme'], true);
            // meta description obligatoire à la mise en ligne (120–160 car., distincte du titre) ;
            // une simple mise à jour d'un ancien article déjà en ligne n'est pas bloquée si la meta ne change pas
            if ($publishing && (! $wasPublic || trim((string) ($a['meta'] ?? '')) !== trim((string) $existing?->meta_desc))
                && ($error = ArticleSeo::metaError($a['meta'] ?? null, $a['title'] ?? ''))) {
                abort(422, '« '.($a['title'] ?? 'Article').' » : '.$error);
            }
            // image principale : 1 200 px de large au minimum pour les grands aperçus (Google Discover)
            if ($publishing && $media && isset($media['path']) && ($a['mediaId'] ?? null) !== $existing?->media_id) {
                $dims = ImageVariants::dimensions($media['path']);
                abort_if($dims && $dims['w'] < 1200, 422, '« '.($a['title'] ?? 'Article').' » : l’image principale fait '.$dims['w']
                    .' px de large. Choisissez une image d’au moins 1 200 px pour la publication.');
            }
            $authors = $editor ? User::where('name', $a['author'] ?? '')->get(['id']) : collect();
            $owner = $editor ? ($authors->count() === 1 ? $authors->first()->id : null) : auth()->id();
            $article = $existing ?? new Article(['slug' => $slug, 'user_id' => $owner]);
            // un article validé appartient à son créateur : ne jamais réassigner un propriétaire existant
            if (! $existing && $owner) {
                $article->user_id = $owner;
            } elseif ($existing && ! $article->user_id && $owner) {
                $article->user_id = $owner;
            }
            $article->fill([
                'slug' => $a['id'] ?? $slug,
                'rubrique_slug' => $a['rub'] ?? $article->rubrique_slug ?? 'politique',
                'region_slug' => $a['region'] ?? null,
                'country' => $a['country'] ?? null,
                'title' => $a['title'] ?? 'Sans titre',
                'chapo' => $a['chapo'] ?? null,
                'author_name' => $editor ? (($a['author'] ?? null) ?: $article->author_name) : ($article->author_name ?: auth()->user()->name),
                'published_at' => $a['date'] ?? null,
                'read_time' => $a['read'] ?? 4,
                'tags' => $a['tags'] ?? [],
                'ph' => $a['ph'] ?? 'ink',
                'img' => ($a['img'] ?? '') !== '' ? $a['img'] : ($media ? ($media['img'] ?? $media['name'] ?? null) : $article->img),
                'icon' => $a['icon'] ?? null,
                'person' => $a['person'] ?? null,
                'media_id' => $a['mediaId'] ?? $article->media_id,
                'views' => $article->views ?? 0,
                'is_une' => ! empty($a['une']),
                'status' => $a['status'] ?? 'brouillon',
                'meta_desc' => ($a['meta'] ?? '') !== '' ? trim($a['meta']) : null,
                'seo_title' => ($a['seoTitle'] ?? '') !== '' ? trim($a['seoTitle']) : null,
            ]);
            if (array_key_exists('body', $a)) {
                $article->body = collect($a['body'])->map(function ($b) use ($mediaMap, $mediaSources) {
                    if (str_starts_with(ltrim($b), '<')) {
                        return app(ArticleHtml::class)->sanitize($b, $mediaSources);
                    }
                    if (is_string($b) && preg_match('/^\[img:([^\]|]+)\|?(.*)\]$/', $b, $mm) && isset($mediaMap[$mm[1]])) {
                        return '[img:'.$mediaMap[$mm[1]]['path'].($mm[2] !== '' ? '|'.$mm[2] : '').']';
                    }

                    return $b;
                })->all();
            }
            // temps de lecture calculé sur le texte seul (mots ÷ 230), jamais sur le HTML ou les images encodées
            if (array_key_exists('body', $a) || ! $existing) {
                $article->read_time = ArticleSeo::readTime($article->body);
            }
            $oldImage = $article->image_path;
            if (($a['removeCover'] ?? false) === true) {
                $article->image_path = null;
                $article->media_id = null;
                $article->img = null;
            } elseif ($media) {
                $article->image_path = $media['path'] ?? $article->image_path;
            }
            $article->updated_at = now()->startOfSecond();
            if ($existing && $article->updated_at->lte($existing->getOriginal('updated_at'))) {
                $article->updated_at = Carbon::parse($existing->getOriginal('updated_at'))->addSecond();
            }
            // date de modification éditoriale (lastmod, dateModified) : seulement si le contenu change
            if (! $existing || ! $article->content_updated_at) {
                $article->content_updated_at = $article->published_at ?? now();
            } elseif ($article->isDirty(['title', 'seo_title', 'chapo', 'body', 'meta_desc', 'image_path'])) {
                $article->content_updated_at = now()->startOfSecond();
            }
            if ($article->published_at && $article->content_updated_at->lt($article->published_at)) {
                $article->content_updated_at = $article->published_at;
            }
            $oldSlug = null;
            if ($existing && ($a['renameSlug'] ?? false) === true) {
                $oldSlug = $this->renameSlug($article, (string) ($a['slug'] ?? ''));
            }
            $imageChanged = $article->image_path !== $oldImage || $article->isDirty('image_path');
            $article->save();
            $this->touchedArticles[$article->id] = ['imageChanged' => $imageChanged || ! $existing,
                'public' => $publishing || $wasPublic, 'oldSlug' => $oldSlug];
            $this->audit('Article « '.$article->title.' » — '.($oldStatus ?? 'nouveau').' → '.$article->status.' — sauvegarde confirmée');
            $saved[] = array_filter(['id' => $slug, 'updated' => $article->updated_at->toIso8601String(),
                'slug' => $article->slug !== $slug ? $article->slug : null, 'read' => $article->read_time]);
        }

        return $saved;
    }

    /**
     * Modifie l'adresse d'un article déjà enregistré et crée la redirection 301 depuis l'ancienne.
     * Renvoie l'ancien slug, ou null si rien ne change.
     */
    private function renameSlug(Article $article, string $requested): ?string
    {
        $old = $article->getOriginal('slug');
        $new = ArticleSeo::slug($requested);
        if ($new === $old || $new === '') {
            return null;
        }
        abort_unless(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $new), 422, 'Adresse de page invalide.');
        abort_if(Article::where('slug', $new)->whereKeyNot($article->id)->exists(), 422,
            'L’adresse « '.$new.' » est déjà utilisée par un autre article.');
        // l'ancienne adresse redirige vers la nouvelle ; les redirections plus anciennes sont raccourcies
        DB::table('slug_redirects')->where('old_slug', $new)->delete();
        DB::table('slug_redirects')->where('new_slug', $old)->update(['new_slug' => $new, 'updated_at' => now()]);
        DB::table('slug_redirects')->updateOrInsert(['old_slug' => $old], ['new_slug' => $new, 'updated_at' => now(), 'created_at' => now()]);
        $article->slug = $new;
        $this->audit('Adresse modifiée : '.$old.' → '.$new.' (redirection 301 créée)');

        return $old;
    }

    private function mergeFlash(array $items, ?string $loadedAt): array
    {
        $server = json_decode(DB::table('admin_data')->where('key', 'flash')->value('value') ?? '[]', true) ?: [];
        $serverById = collect($server)->keyBy('id');
        $submitted = collect($items)->pluck('id')->filter()->all();
        $base = $loadedAt ? Carbon::parse($loadedAt) : null;
        $out = [];

        foreach ($items as $f) {
            $id = $f['id'] ?? null;
            $old = $id ? ($serverById[$id] ?? null) : null;
            // la version serveur est plus récente (désactivée/modifiée par un autre admin) : la garder
            if ($old && ! empty($old['updated']) && Carbon::parse($old['updated'])->gt(Carbon::parse($f['updated'] ?? '2000-01-01'))) {
                $out[] = $old;

                continue;
            }
            $f['created'] = $f['created'] ?? ($old['created'] ?? ($old ? '2000-01-01' : now()->toIso8601String()));
            $out[] = $f;
        }

        // flash absent de l'état reçu mais ajouté après son chargement : le conserver
        foreach ($server as $f) {
            $id = $f['id'] ?? null;
            if (! $id || in_array($id, $submitted, true)) {
                continue;
            }
            $created = ! empty($f['created']) ? Carbon::parse($f['created']) : null;
            if ($created && $base && $created->gt($base)) {
                $out[] = $f;
            }
        }

        return $out;
    }

    private function resolveMedias(array $medias): array
    {
        $out = [];
        foreach ($medias as $m) {
            $data = $m['data'] ?? '';
            $name = $m['name'] ?? null;
            if (str_starts_with($data, 'data:image/') && preg_match('/^data:image\/([a-z0-9+.-]+);base64,(.+)$/is', $data, $mm)) {
                $bytes = base64_decode(preg_replace('/\s+/', '', $mm[2]), true);
                abort_unless(is_string($bytes) && strlen($bytes) <= 10 * 1024 * 1024, 422, 'Image invalide ou supérieure à 10 Mo.');
                $info = @getimagesizefromstring($bytes);
                $ext = match ($info['mime'] ?? '') {
                    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', default => null,
                };
                abort_unless($ext && preg_match('/^[a-zA-Z0-9_-]+$/', $m['id'] ?? ''), 422, 'Format ou identifiant média invalide.');
                $file = 'medias/'.$m['id'].'.'.$ext;
                $abs = storage_path('app/public/'.$file);
                if (! is_file($abs)) {
                    if (! is_dir(dirname($abs))) {
                        mkdir(dirname($abs), 0775, true);
                    }
                    file_put_contents($abs, base64_decode(preg_replace('/\s+/', '', $mm[2])));
                }
                $out[$m['id']] = ['path' => $file, 'name' => $name];
            } elseif ($data) {
                $path = parse_url($data, PHP_URL_PATH) ?: '';
                $out[$m['id']] = ['img' => $data, 'name' => $name];
                if (str_starts_with($path, '/storage/') && ! str_contains($path, '..')) {
                    $out[$m['id']]['path'] = substr($path, 9);
                }
            }
        }

        return $out;
    }

    /**
     * Visuels publicitaires reçus en base64 → fichiers sous /storage/medias/pubs, octets inchangés
     * (un GIF reste animé). Sans cela, chaque page publique embarquerait l'image entière.
     * Le nom dépend du contenu : un visuel remplacé change d'adresse, donc pas de cache périmé.
     */
    private function storeAdVisuals(array $ads): array
    {
        foreach ($ads as &$ad) {
            $visual = $ad['visual'] ?? '';
            if (! is_string($visual) || ! str_starts_with($visual, 'data:image/')) {
                continue;
            }
            $bytes = base64_decode(explode(',', $visual, 2)[1] ?? '', true);
            abort_unless(is_string($bytes) && strlen($bytes) <= 10 * 1024 * 1024, 422, 'Visuel publicitaire invalide ou supérieur à 10 Mo.');
            $ext = match (@getimagesizefromstring($bytes)['mime'] ?? '') {
                'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', default => null,
            };
            abort_unless($ext, 422, 'Format de visuel publicitaire non pris en charge.');
            $file = 'medias/pubs/'.substr(hash('sha256', $bytes), 0, 32).'.'.$ext;
            $abs = storage_path('app/public/'.$file);
            if (! is_file($abs)) {
                if (! is_dir(dirname($abs))) {
                    mkdir(dirname($abs), 0775, true);
                }
                abort_unless(file_put_contents($abs, $bytes) === strlen($bytes), 500, 'Le visuel publicitaire n’a pas pu être enregistré.');
            }
            $ad['visual'] = asset('storage/'.$file);
        }

        return $ads;
    }

    private function syncEvents(array $items): void
    {
        $ids = collect($items)->pluck('id')->filter()->all();
        foreach ($items as $e) {
            Event::updateOrCreate(['slug' => $e['id']], [
                'start_date' => $e['date'] ?? now(),
                'end_date' => $e['end'] ?? null,
                'title' => $e['title'] ?? 'Événement',
                'city' => $e['city'] ?? null,
                'country' => $e['country'] ?? null,
                'cat' => $e['cat'] ?? null,
                'desc' => $e['desc'] ?? null,
            ]);
        }

    }

    private function syncComments(array $items): void
    {
        $kept = [];
        foreach ($items as $c) {
            $data = [
                'author' => $c['author'] ?? 'Anonyme',
                'email' => $c['email'] ?? null,
                'text' => $c['text'] ?? '',
                'status' => $c['status'] ?? 'attente',
                'reply' => $c['reply'] ?? null,
            ];
            if (preg_match('/^c(\d+)$/', $c['id'] ?? '', $m) && ($comment = Comment::find($m[1]))) {
                $comment->update($data);
                $kept[] = (int) $m[1];
            } elseif (! empty($c['articleId'])) {
                $article = Article::where('slug', $c['articleId'])->first();
                if ($article) {
                    $comment = $article->comments()->create($data + ['article_id' => $article->id]);
                    $kept[] = $comment->id;
                }
            }
        }

    }

    private function syncSubscribers(array $items): void
    {
        $kept = [];
        foreach ($items as $sub) {
            $data = [
                'name' => $sub['name'] ?? null,
                'country' => $sub['country'] ?? null,
                'status' => $sub['status'] ?? 'actif',
            ];
            if (preg_match('/^s(\d+)$/', $sub['id'] ?? '', $m) && ($row = Subscriber::find($m[1]))) {
                $row->update($data);
                $kept[] = (int) $m[1];
            } elseif (! empty($sub['email'])) {
                $row = Subscriber::updateOrCreate(['email' => $sub['email']], $data);
                $kept[] = $row->id;
            }
        }

    }

    private function syncMessages(array $items): void
    {
        $kept = [];
        foreach ($items as $m) {
            if (preg_match('/^msg(\d+)$/', $m['id'] ?? '', $mm) && ($row = ContactMessage::find($mm[1]))) {
                $row->update(['read' => ! empty($m['read'])]);
                $kept[] = (int) $mm[1];
            }
        }

    }

    private function syncDebates(array $items): void
    {
        $kept = [];
        foreach ($items as $d) {
            $data = [
                'question' => $d['question'] ?? 'Question',
                'pour_text' => $d['pour']['text'] ?? '',
                'pour_who' => $d['pour']['who'] ?? '',
                'contre_text' => $d['contre']['text'] ?? '',
                'contre_who' => $d['contre']['who'] ?? '',
                'start_date' => $d['start'] ?? null,
                'end_date' => $d['end'] ?? null,
            ];
            if (preg_match('/^d(\d+)$/', $d['id'] ?? '', $m) && ($row = Debate::find($m[1]))) {
                $row->update($data);
                $kept[] = (int) $m[1];
            } else {
                $row = Debate::create($data);
                $kept[] = $row->id;
            }
        }

        $today = now()->toDateString();
        $current = Debate::where('start_date', '<=', $today)->where('end_date', '>=', $today)
            ->orderBy('start_date', 'desc')->first();
        Debate::query()->update(['is_current' => false]);
        $current?->update(['is_current' => true]);
    }

    private function syncUsers(array $items, ?User $me, array $deleted = []): void
    {
        $kept = [];
        foreach ($items as $u) {
            $data = [
                'name' => $u['name'] ?? 'Membre',
                'email' => $u['email'] ?? '',
                'role' => $u['role'] ?? 'journaliste',
                'status' => $u['status'] ?? 'actif',
            ];
            // profil public de l'auteur : biographie, spécialités, photo de la médiathèque
            if (array_key_exists('bio', $u)) {
                $data['bio'] = mb_substr(trim(strip_tags((string) $u['bio'])), 0, 1500) ?: null;
            }
            if (array_key_exists('specialties', $u)) {
                $data['specialties'] = mb_substr(trim(strip_tags((string) $u['specialties'])), 0, 255) ?: null;
            }
            if (array_key_exists('photo', $u)) {
                $path = parse_url((string) $u['photo'], PHP_URL_PATH) ?: '';
                $data['photo_path'] = str_starts_with($path, '/storage/') && ! str_contains($path, '..') ? substr($path, 9) : null;
            }
            if (preg_match('/^u(\d+)$/', $u['id'] ?? '', $m) && ($row = User::find($m[1]))) {
                abort_if($row->id === $me?->id && ($data['role'] !== $row->role || $data['status'] !== 'actif'), 422,
                    'Vous ne pouvez pas retirer votre propre accès administrateur.');
                if ($row->email !== $data['email'] && User::where('email', $data['email'])->where('id', '!=', $row->id)->exists()) {
                    $this->warnings[] = 'L’adresse '.$data['email'].' est déjà utilisée par un autre compte.';
                    $kept[] = (int) $m[1];

                    continue;
                }
                $oldName = $row->name;
                $oldNameAlone = User::where('name', $oldName)->count() === 1;
                $row->update($data);
                if ($oldName !== $row->name) {
                    Article::where('user_id', $row->id)->where('author_name', $oldName)->update(['author_name' => $row->name]);
                    if ($oldNameAlone) {
                        Article::whereNull('user_id')->where('author_name', $oldName)
                            ->update(['author_name' => $row->name, 'user_id' => $row->id]);
                    }
                }
                if (! empty($u['resend']) && $row->status === 'invite') {
                    $this->invitations[] = [$row, 'non renvoyée'];
                }
                $kept[] = (int) $m[1];
            } elseif (! empty($data['email'])) {
                // jamais d'updateOrCreate : il écraserait le mot de passe et le rôle du compte existant
                if (User::where('email', $data['email'])->exists()) {
                    $this->warnings[] = 'L’adresse '.$data['email'].' est déjà utilisée par un autre compte.';

                    continue;
                }
                try {
                    $row = User::create($data + ['password' => Hash::make(Str::random(24))]);
                } catch (\Throwable $e) {
                    report($e);
                    $this->warnings[] = 'Création du compte '.$data['email'].' impossible : '.$e->getMessage();

                    continue;
                }
                $this->invitations[] = [$row, 'non envoyée'];
                if (in_array(config('mail.default'), ['log', 'array'], true)) {
                    $this->warnings[] = 'Le mailer est « '.config('mail.default').' » : configurez MAIL_MAILER=smtp dans le .env pour envoyer de vrais e-mails.';
                }
                $kept[] = $row->id;
            }
        }
        $gone = collect($deleted)
            ->map(fn ($id) => preg_match('/^u(\d+)$/', (string) $id, $m) ? (int) $m[1] : null)
            ->filter()->unique()->diff([$me?->id])->values();
        if ($gone->isNotEmpty()) {
            Article::whereIn('user_id', $gone)->update(['user_id' => null]);
            User::whereIn('id', $gone)->delete();
        }
    }
}
