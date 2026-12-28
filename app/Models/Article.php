<?php

namespace App\Models;

use App\Support\Seo\SeoAnalyzer;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Article extends Model
{
    use FlushesSiteCache;

    protected $fillable = ['category_id', 'user_id', 'title', 'slug', 'subtitle', 'excerpt', 'content', 'cover_image', 'cover_alt',
        'author_name', 'tags', 'status', 'published_at', 'is_featured', 'reading_time', 'seo_title', 'seo_description',
        'focus_keyword', 'canonical_url', 'noindex'];

    protected $casts = ['published_at' => 'datetime', 'is_featured' => 'boolean', 'noindex' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (Article $a) {
            if (!$a->slug) {
                $a->slug = static::uniqueSlug($a->title, $a->id);
            }
            $a->reading_time = max(1, (int) ceil($a->wordCount() / 220));
            if ($a->status === 'published' && !$a->published_at) {
                $a->published_at = now();
            }
        });
        // Version anglaise : les textes nouveaux ou modifiés sont proposés à la traduction dès l'enregistrement
        static::saved(function (Article $a) {
            if (!$a->isLive()) {
                return;
            }
            defer(fn () => rescue(function () use ($a) {
                $t = new \App\Support\I18n\Translator();
                $t->page('<title>' . e($a->metaTitle()) . '</title><h1>' . e($a->title) . '</h1><p>' . e($a->subtitle) . '</p><p>' . e($a->excerpt) . '</p><p>' . e($a->metaDescription()) . '</p>'
                    . '<img alt="' . e($a->cover_alt) . '"><p>' . implode('</p><p>', array_map('e', $a->tagList())) . '</p>' . $a->contentWithToc()[0]);
                if (Translation::note($t->missing(), '/analyses/' . $a->slug)) {
                    \App\Support\I18n\DeepL::pending();
                }
            }, report: false));
        });
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'article';
        $base = Str::limit($base, 80, '');
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function wordCount(): int
    {
        $text = trim(html_entity_decode(strip_tags((string) $this->content)));
        return $text === '' ? 0 : count(preg_split('/\s+/u', $text));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')->where('published_at', '<=', now());
    }

    public function url(): string
    {
        return route('analyses.show', $this->slug);
    }

    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    public function coverUrl(int $w = 1000): ?string
    {
        return media_url($this->cover_image, $w);
    }

    public function metaTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function metaDescription(): string
    {
        return $this->seo_description ?: Str::limit(strip_tags($this->excerpt ?: $this->content), 158);
    }

    public function tagList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->tags))));
    }

    /** Sommaire automatique : ajoute des ancres aux <h2> et renvoie [contenu, sommaire]. */
    public function contentWithToc(): array
    {
        $toc = [];
        $i = 0;
        $html = preg_replace_callback('#<h2([^>]*)>(.*?)</h2>#is', function ($m) use (&$toc, &$i) {
            $i++;
            $text = trim(strip_tags($m[2]));
            $id = preg_match('/id="([^"]+)"/', $m[1], $mm) ? $mm[1] : 's' . $i . '-' . Str::slug(Str::limit($text, 40, ''));
            $toc[] = ['id' => $id, 'text' => $text];
            $attrs = preg_replace('/\s*(id|class)="[^"]*"/', '', $m[1]);
            return '<h2 id="' . e($id) . '" class="spy"' . $attrs . '>' . $m[2] . '</h2>';
        }, (string) $this->content);
        // Images du site : adresse complète (y compris dans un sous-dossier) et version légère pour mobile
        $html = preg_replace_callback('#<img\b[^>]*\bsrc="/((?:assets|uploads)/[^"]+)"[^>]*>#', function ($m) {
            $set = str_contains($m[0], 'srcset=') ? null : media_srcset($m[1]);
            return str_replace('src="/' . $m[1] . '"', 'src="' . e(asset($m[1])) . '"' . ($set ? ' srcset="' . e($set) . '" sizes="(min-width: 992px) 800px, 100vw"' : ''), $m[0]);
        }, $html);
        return [$html, $toc];
    }

    public function seoScore(): array
    {
        return SeoAnalyzer::article($this);
    }
}
