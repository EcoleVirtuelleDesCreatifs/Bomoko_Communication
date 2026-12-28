<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Support\Seo\SeoMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function index(Request $request, ?Category $category = null)
    {
        $q = trim((string) $request->query('q'));
        $page = (int) $request->query('page', 1);

        $query = Article::published()->with('category')->latest('published_at')
            ->when($category, fn ($qq) => $qq->where('category_id', $category->id))
            ->when($q && is_english(), fn ($qq) => $qq->whereIn('id', $this->searchEnglish($q)))
            ->when($q && !is_english(), fn ($qq) => $qq->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('excerpt', 'like', "%$q%")->orWhere('content', 'like', "%$q%")->orWhere('tags', 'like', "%$q%")));

        $featured = (!$q && !$category && $page === 1)
            ? (Article::published()->with('category')->where('is_featured', true)->latest('published_at')->first()
                ?? Article::published()->with('category')->latest('published_at')->first())
            : null;
        if ($featured) {
            $query->whereKeyNot($featured->id);
        }
        $articles = $query->paginate(9)->withQueryString();
        $categories = Category::withCount(['articles' => fn ($w) => $w->published()])->orderBy('position')->get()->filter(fn ($c) => $c->articles_count > 0);

        if ($category) {
            $seo = SeoMeta::make($category->seo_title ?: 'Analyses : ' . $category->name,
                $category->seo_description ?: ($category->description ?: "Les analyses de BOMOKO sur le thème « {$category->name} » : décryptages et tribunes sur la communication en Afrique."))
                ->crumbs([['Analyses', route('analyses.index')], [$category->name, null]]);
        } else {
            $seo = SeoMeta::page('analyses', 'Analyses : la communication institutionnelle',
                "Tribunes et décryptages de BOMOKO sur les politiques publiques, la RSE, la communication de crise et le personal branding en Afrique de l'Ouest.")
                ->crumbs([['Analyses', null]]);
        }
        if ($q || $page > 1) {
            $seo->noindex = (bool) $q;   // les pages de résultats de recherche ne sont pas indexées
            if ($page > 1) {
                $seo->title .= " – page {$page}";
            }
        }
        $seo->addSchema(['@type' => 'CollectionPage', 'name' => $seo->title, 'url' => url()->current(),
            'hasPart' => $articles->map(fn ($a) => ['@type' => 'BlogPosting', 'headline' => $a->title, 'url' => $a->url()])->all()]);

        $heroSlides = $category
            ? [['img' => optional($articles->first() ?? $featured)->cover_image ?? 'unsplash:1573164574308-edcb95e8b261', 'alt' => '', 'kicker' => 'Analyses', 'title' => e($category->name), 'lead' => e($category->description ?: 'Nos décryptages et tribunes sur ce thème.')]]
            : [
                ['img' => 'assets/img/visuels/cover-analyses-decryptages-1800.webp', 'cover' => 'assets/img/visuels/cover-analyses-decryptages', 'alt' => 'Éditrice annotant des planches photo, un journal à la main', 'kicker' => 'Analyses', 'title' => 'Nos <span class="gold">décryptages</span> et tribunes', 'lead' => 'Deux analyses par mois sur la communication des institutions, des entreprises et des décideurs africains.'],
                ['img' => 'assets/img/visuels/cover-analyses-crise-1800.webp', 'cover' => 'assets/img/visuels/cover-analyses-crise', 'alt' => 'Deux communicants gèrent une urgence, téléphone et document en main', 'kicker' => 'Communication de crise', 'title' => 'Les 72 premières heures se <span class="gold">préparent</span>.', 'lead' => 'Rumeurs, vidéos virales, mises en cause : nos méthodes pour garder la main.'],
                ['img' => 'assets/img/visuels/cover-analyses-rse-1800.webp', 'cover' => 'assets/img/visuels/cover-analyses-rse', 'alt' => 'Deux femmes contrôlent la qualité de l\'eau à un point d\'eau villageois', 'kicker' => 'RSE', 'title' => 'Sortir du chèque, <span class="gold">entrer dans la preuve</span>.', 'lead' => 'Ce qu\'une stratégie RSE crédible doit montrer, mesurer et raconter.'],
            ];

        return view('pages.analyses', compact('articles', 'categories', 'category', 'featured', 'q', 'seo', 'heroSlides'));
    }

    /** Recherche dans le texte anglais des analyses. @return array<int, int> */
    private function searchEnglish(string $q): array
    {
        $translator = app(\App\Support\I18n\Translator::class);
        return Article::published()->get()->filter(fn ($a) => mb_stripos(html_entity_decode(strip_tags(
            $translator->html(e($a->title) . '<p>' . e($a->excerpt) . '</p>' . $a->content . '<p>' . implode('</p><p>', array_map('e', $a->tagList())) . '</p>')
        ), ENT_QUOTES), $q) !== false)->pluck('id')->all();
    }

    public function show(Request $request, Article $article)
    {
        $preview = $request->user() !== null;
        abort_unless($article->isLive() || $preview, 404);
        if ($article->isLive() && !$preview && !\App\Http\Middleware\TrackPageView::isBot($request)) {
            Article::whereKey($article->id)->toBase()->increment('views');     // une lecture ne change pas la date de mise à jour
        }
        $article->load('category');

        $related = Article::published()->with('category')->whereKeyNot($article->id)
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$article->category_id])
            ->latest('published_at')->take(3)->get();

        $seo = SeoMeta::make($article->metaTitle(), $article->metaDescription());
        $seo->type = 'article';
        $seo->canonical = $article->canonical_url ?: $article->url();
        $seo->image = $article->cover_image ? media_share_url($article->cover_image) : null;
        $seo->noindex = $article->noindex || !$article->isLive();
        $seo->publishedTime = $article->published_at?->toAtomString();
        $seo->modifiedTime = $article->updated_at?->toAtomString();
        $seo->section = $article->category?->name;
        $seo->tags = $article->tagList();
        $crumbs = [['Analyses', route('analyses.index')]];
        if ($article->category) {
            $crumbs[] = [$article->category->name, route('analyses.category', $article->category)];
        }
        $crumbs[] = [$article->title, null];
        $seo->crumbs($crumbs)->addSchema(array_filter([
            '@type' => 'BlogPosting',
            'mainEntityOfPage' => $article->url(),
            'headline' => Str::limit($article->title, 110, ''),
            'description' => $article->metaDescription(),
            'image' => $seo->image ? [$seo->image] : null,
            'datePublished' => $seo->publishedTime,
            'dateModified' => $seo->modifiedTime,
            'author' => ['@type' => 'Organization', 'name' => $article->author_name, 'url' => route('equipe')],
            'publisher' => ['@id' => rtrim(config('app.url'), '/') . '/#organisation'],
            'articleSection' => $article->category?->name,
            'keywords' => $article->tags ?: null,
            'wordCount' => $article->wordCount(),
            'inLanguage' => 'fr-FR',
        ]));

        return view('pages.article', compact('article', 'related', 'seo'));
    }
}
