<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Support\ImageUploader;
use App\Support\Seo\SeoAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $articles = Article::with('category')
            ->when($request->q, fn ($q, $s) => $q->where('title', 'like', "%$s%"))
            ->when($request->statut, fn ($q, $s) => $q->where('status', $s))
            ->when($request->rubrique, fn ($q, $c) => $q->where('category_id', $c))
            ->orderByRaw("CASE WHEN status = 'draft' THEN 0 ELSE 1 END")
            ->latest('published_at')->latest('id')->paginate(20)->withQueryString();
        $categories = Category::orderBy('position')->get();
        return view('admin.articles.index', compact('articles', 'categories'));
    }

    public function create()
    {
        return $this->form(new Article(['status' => 'draft', 'author_name' => 'La rédaction BOMOKO', 'published_at' => now()]));
    }

    public function store(Request $request)
    {
        $article = new Article();
        $this->save($request, $article);
        return redirect()->route('admin.articles.edit', $article)->with('status', 'Analyse créée.');
    }

    public function edit(Article $article)
    {
        return $this->form($article);
    }

    public function update(Request $request, Article $article)
    {
        $this->save($request, $article);
        return redirect()->route('admin.articles.edit', $article)->with('status', 'Analyse enregistrée.');
    }

    public function destroy(Article $article)
    {
        ImageUploader::delete($article->cover_image);
        $article->delete();
        return redirect()->route('admin.articles.index')->with('status', 'Analyse supprimée.');
    }

    public function duplicate(Article $article)
    {
        $copy = $article->replicate(['views', 'slug']);
        $copy->title = $article->title . ' (copie)';
        $copy->status = 'draft';
        $copy->is_featured = false;
        $copy->slug = Article::uniqueSlug($copy->title);
        $copy->save();
        return redirect()->route('admin.articles.edit', $copy)->with('status', 'Copie créée (brouillon).');
    }

    /** Analyse SEO en direct (appelée par l'éditeur). */
    public function analyze(Request $request)
    {
        return response()->json(SeoAnalyzer::analyze([
            'title' => (string) ($request->seo_title ?: $request->title),
            'description' => (string) ($request->seo_description ?: Str::limit(strip_tags((string) ($request->excerpt ?: $request->content)), 158)),
            'keyword' => (string) $request->focus_keyword,
            'slug' => (string) ($request->slug ?: Str::slug((string) $request->title)),
            'content' => (string) $request->content,
            'cover' => (bool) $request->has_cover,
            'cover_alt' => (bool) $request->cover_alt,
        ]));
    }

    private function form(Article $article)
    {
        $categories = Category::orderBy('position')->get();
        return view('admin.articles.form', compact('article', 'categories'));
    }

    private function save(Request $request, Article $article): void
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('articles', 'slug')->ignore($article->id)],
            'subtitle' => 'nullable|string|max:400',
            'excerpt' => 'nullable|string|max:600',
            'content' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'author_name' => 'required|string|max:120',
            'tags' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'is_featured' => 'boolean',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'cover_image_url' => 'nullable|string|max:255',
            'remove_cover' => 'boolean',
            'cover_alt' => 'nullable|string|max:200',
            'seo_title' => 'nullable|string|max:90',
            'seo_description' => 'nullable|string|max:320',
            'focus_keyword' => 'nullable|string|max:80',
            'canonical_url' => 'nullable|url|max:255',
            'noindex' => 'boolean',
        ], ['slug.regex' => "L'adresse ne doit contenir que des minuscules, chiffres et tirets."],
            ['title' => 'titre', 'content' => 'contenu', 'cover' => 'image de couverture', 'published_at' => 'date de publication']);

        if ($request->hasFile('cover')) {
            ImageUploader::delete($article->cover_image);
            $data['cover_image'] = ImageUploader::store($request->file('cover'), 'articles')['path'];
        } elseif ($request->boolean('remove_cover')) {
            ImageUploader::delete($article->cover_image);
            $data['cover_image'] = null;
        } elseif ($request->filled('cover_image_url')) {
            $data['cover_image'] = $data['cover_image_url'];
        }
        unset($data['cover'], $data['remove_cover'], $data['cover_image_url']);

        $data['content'] = $this->clean($data['content'] ?? '');
        $data['slug'] = $data['slug'] ?: Article::uniqueSlug($data['title'], $article->id);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['noindex'] = $request->boolean('noindex');
        $article->user_id = $article->user_id ?: $request->user()->id;

        if ($data['is_featured']) {
            Article::where('id', '!=', $article->id ?? 0)->update(['is_featured' => false]);
        }
        $article->fill($data)->save();
    }

    /** Nettoyage du HTML de l'éditeur : balises autorisées, pas de script ni d'attribut d'événement. */
    private function clean(string $html): string
    {
        $allowed = '<p><br><h2><h3><h4><strong><b><em><i><u><a><ul><ol><li><blockquote><figure><figcaption><img><hr><table><thead><tbody><tr><th><td><div><span><sup><sub><iframe>';
        $html = strip_tags($html, $allowed);
        $html = preg_replace('#\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        $html = preg_replace('#\s+style\s*=\s*("[^"]*"|\'[^\']*\')#i', '', $html);           // styles collés depuis Word
        $html = preg_replace('#<p>(\s|<br\s*/?>|&nbsp;)*</p>#i', '', $html);                      // paragraphes vides
        $html = preg_replace('#(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2#i', '$1="#"', $html);
        // iframes : uniquement YouTube, Vimeo, OpenStreetMap
        $html = preg_replace_callback('#<iframe[^>]*src="([^"]+)"[^>]*>.*?</iframe>#is', function ($m) {
            return preg_match('#^https://(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com|openstreetmap\.org)/#', $m[1])
                ? '<div class="ratio ratio-16x9 my-4"><iframe src="' . e($m[1]) . '" loading="lazy" allowfullscreen title="Vidéo"></iframe></div>' : '';
        }, $html);
        // liens externes : nouvel onglet + sécurité
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $html = preg_replace_callback('#<a\s([^>]*href="(https?://[^"]+)"[^>]*)>#i', function ($m) use ($host) {
            if ($host && str_contains($m[2], $host)) {
                return $m[0];
            }
            $attrs = preg_replace('/\s*(target|rel)="[^"]*"/', '', $m[1]);
            return '<a ' . $attrs . ' target="_blank" rel="noopener">';
        }, $html);
        return trim($html);
    }
}
