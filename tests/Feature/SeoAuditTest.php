<?php

namespace Tests\Feature;

use App\Http\Middleware\CanonicalPath;
use App\Models\Article;
use App\Models\Region;
use App\Models\Rubrique;
use App\Models\User;
use App\Support\ArticleSeo;
use App\Support\ImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Corrections de l'audit technique & SEO de décembre 2026. */
class SeoAuditTest extends TestCase
{
    use RefreshDatabase;

    private const META = 'La BOAD a approuvé cent milliards de francs CFA de financements lors de sa 153e session, pour des projets d’énergie et de routes.';

    private function rub(string $slug = 'economie', string $label = 'Économie'): Rubrique
    {
        return Rubrique::firstOrCreate(['slug' => $slug], ['label' => $label, 'tagline' => 'Toute l’économie du continent']);
    }

    private function article(array $attrs = []): Article
    {
        $this->rub();

        return Article::create($attrs + [
            'slug' => 'boad-153e-session', 'title' => 'BOAD : 100 milliards FCFA approuvés à la 153e session du conseil',
            'rubrique_slug' => 'economie', 'status' => 'publie', 'published_at' => now()->subHours(3),
            'content_updated_at' => now()->subHours(3), 'author_name' => 'Awa Koné',
            'chapo' => 'Lomé (© 2026 Afriquinfos)- Le conseil d’administration de la Banque ouest-africaine de développement a approuvé de nouveaux financements.',
            'body' => ['<p>'.str_repeat('mot ', 460).'</p>'],
        ]);
    }

    public function test_title_meta_slug_and_reading_time_rules(): void
    {
        $short = new Article(['title' => 'Kemi Seba arrêté à Cotonou']);
        $this->assertSame('Kemi Seba arrêté à Cotonou — Afriquinfos', ArticleSeo::pageTitle($short));
        $long = new Article(['title' => str_repeat('Titre très long ', 8), 'seo_title' => 'Titre SEO court et précis']);
        $this->assertSame('Titre SEO court et précis — Afriquinfos', ArticleSeo::pageTitle($long));

        $a = $this->article(['meta_desc' => 'BOAD : 100 milliards FCFA approuvés à la 153e session du conseil']);
        $description = ArticleSeo::description($a);
        $this->assertStringStartsWith('Le conseil d’administration', $description, 'meta = titre : repli sur le chapô sans mention d’agence');
        $this->assertLessThanOrEqual(160, mb_strlen($description));

        $this->assertSame('tshisekedi-discours-sur-etat-de-la-nation', ArticleSeo::slug('Tshisekedi : discours sur l’état de la nation en'));
        $this->assertSame('electrify-egypt-2026-conference-majeure', ArticleSeo::slug('Electrify Egypt 2026 : conférence majeure des'));
        $this->assertLessThanOrEqual(70, strlen(ArticleSeo::slug(str_repeat('developpement durable ', 10))));

        // 200 mots + une image encodée lourde : 1 minute, pas 22
        $body = ['<p>'.str_repeat('mot ', 200).'</p><figure><img src="data:image/jpeg;base64,'.str_repeat('QUJD ', 5000).'"><figcaption>Légende</figcaption></figure>'];
        $this->assertSame(1, ArticleSeo::readTime($body));
        $this->assertSame(2, ArticleSeo::readTime($a->body));

        $this->assertNotNull(ArticleSeo::metaError('', 'Titre'));
        $this->assertNotNull(ArticleSeo::metaError('Titre identique au H1', 'Titre identique au H1'));
        $this->assertNull(ArticleSeo::metaError(self::META, 'BOAD'));
    }

    public function test_article_page_has_complete_schema_author_breadcrumb_and_real_image_size(): void
    {
        $a = $this->article(['meta_desc' => self::META, 'image_path' => 'medias/boad.jpg']);
        $a->forceFill(['image_meta' => [
            'v' => ImageVariants::VERSION, 'w' => 1600, 'h' => 1000,
            'sizes' => [400 => 'medias/variants/ab/x-400w.webp', 800 => 'medias/variants/ab/x-800w.webp', 1200 => 'medias/variants/ab/x-1200w.webp'],
            'og' => ['path' => 'medias/variants/ab/x-og.jpg', 'w' => 1200, 'h' => 630],
            'crops' => ['16x9' => ['path' => 'medias/variants/ab/x-16x9.webp', 'w' => 1200, 'h' => 675],
                '4x3' => ['path' => 'medias/variants/ab/x-4x3.webp', 'w' => 1200, 'h' => 900],
                '1x1' => ['path' => 'medias/variants/ab/x-1x1.webp', 'w' => 1000, 'h' => 1000]],
        ]])->save();
        $html = $this->get('/article/'.$a->slug)->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="description" content="'.e(self::META).'">', $html);
        $this->assertStringContainsString('x-og.jpg', $html);
        $this->assertStringContainsString('<meta property="og:image:height" content="630">', $html);
        $this->assertStringContainsString('imagesrcset=', $html);
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $ld = collect($m[1])->map(fn ($j) => json_decode($j, true));
        $news = $ld->firstWhere('@type', 'NewsArticle');
        $this->assertSame('Person', $news['author'][0]['@type']);
        $this->assertSame(url('/auteur/awa-kone'), $news['author'][0]['url']);
        $this->assertCount(3, $news['image']);
        $this->assertSame(self::META, $news['description']);
        $this->assertNotNull($ld->firstWhere('@type', 'BreadcrumbList'));

        // signature générique : la rédaction (organisation), jamais une fausse personne
        $b = $this->article(['slug' => 'depeche', 'author_name' => 'Afriquinfos Editeur']);
        $html = $this->get('/article/'.$b->slug)->assertOk()->getContent();
        $this->assertStringContainsString('"@type":"NewsMediaOrganization","name":"Afriquinfos","url":"'.url('/auteur/redaction-afriquinfos').'"', $html);
        $this->get('/auteur/redaction-afriquinfos')->assertOk()->assertSee('ProfilePage', false);
    }

    public function test_author_pages(): void
    {
        $user = User::factory()->create(['name' => 'Awa Koné', 'role' => 'journaliste', 'status' => 'actif',
            'bio' => 'Journaliste économique basée à Abidjan.', 'specialties' => 'Économie, Banques']);
        $this->article(['user_id' => $user->id]);
        $html = $this->get('/auteur/awa-kone')->assertOk()->assertSee('Journaliste économique basée à Abidjan.')->getContent();
        $this->assertStringContainsString('"@type":"ProfilePage"', $html);
        $this->assertStringContainsString('"knowsAbout":["Économie","Banques"]', $html);
        $this->get('/auteur/inconnu')->assertNotFound();
    }

    public function test_rubrique_pagination_uses_real_urls_with_distinct_content(): void
    {
        $this->rub();
        Region::create(['slug' => 'afrique-de-l-ouest', 'label' => 'Afrique de l’Ouest']);
        for ($i = 1; $i <= 25; $i++) {
            Article::create(['slug' => 'eco-'.$i, 'title' => 'Économie numéro '.$i, 'rubrique_slug' => 'economie',
                'region_slug' => $i % 2 ? 'afrique-de-l-ouest' : null, 'status' => 'publie',
                'published_at' => now()->subMinutes($i), 'body' => ['Texte']]);
        }
        $p1 = $this->get('/rubrique/economie')->assertOk();
        $p1->assertSee('<link rel="canonical" href="'.url('/rubrique/economie').'">', false)
            ->assertSee('<link rel="next" href="'.url('/rubrique/economie?page=2').'">', false)
            ->assertSee('/article/eco-1', false)->assertDontSee('/article/eco-25"', false);
        $this->get('/rubrique/economie?page=2')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/rubrique/economie?page=2').'">', false)
            ->assertSee('Économie — page 2 — Afriquinfos', false)
            ->assertSee('/article/eco-25', false)->assertDontSee('/article/eco-1"', false);
        $this->get('/rubrique/economie?page=3')->assertNotFound();
        $this->get('/rubrique/economie?page=abc')->assertNotFound();
        // filtre : page non indexée, canonical vers la liste
        $this->get('/rubrique/economie?region=afrique-de-l-ouest')->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/rubrique/economie').'">', false);
    }

    public function test_public_html_is_cacheable_without_cookies_and_csp_has_no_unsafe_inline(): void
    {
        $a = $this->article(['meta_desc' => self::META]);
        $r = $this->get('/article/'.$a->slug)->assertOk();
        $this->assertStringContainsString('s-maxage=120', $r->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', $r->headers->get('Cache-Control'));
        $this->assertEmpty($r->headers->getCookies());
        $csp = $r->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'sha256-[A-Za-z0-9+\\/=]+'/", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $this->assertStringNotContainsString('fonts.googleapis.com', $r->getContent());
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $r->getContent());

        // la session est ouverte à la demande, avant un envoi de formulaire
        $csrf = $this->get('/session/csrf')->assertNoContent();
        $this->assertContains('XSRF-TOKEN', collect($csrf->headers->getCookies())->map->getName()->all());
        // les mesures d'audience fonctionnent sans session ni jeton
        $this->post('/article/'.$a->slug.'/vue')->assertNoContent();
        $this->assertSame(1, $a->fresh()->views);

        // un visiteur avec session (message après envoi) n'est jamais servi depuis le cache
        $this->withCookie(config('session.cookie'), 'x')->get('/article/'.$a->slug)->assertOk()
            ->assertHeader('Cache-Control', 'must-revalidate, no-cache, private');
        $this->get('https://localhost/article/'.$a->slug)->assertHeader('Strict-Transport-Security', 'max-age=63072000; includeSubDomains; preload');
    }

    public function test_canonical_redirects_and_sitemaps(): void
    {
        $a = $this->article(['meta_desc' => self::META]);
        $this->get('/rubrique/Economie/')->assertRedirect(url('/rubrique/economie'))->assertStatus(301);
        // barre oblique finale (le client de test la retire : appel direct du middleware)
        $redirect = (new CanonicalPath)->handle(Request::create('/article/'.$a->slug.'/?utm_source=x'), fn () => response('ok'));
        $this->assertSame(301, $redirect->getStatusCode());
        $this->assertStringEndsWith('/article/'.$a->slug.'?utm_source=x', $redirect->headers->get('Location'));

        $index = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString(route('sitemap.news'), $index);
        $news = $this->get('/sitemaps/news.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<news:title>'.e($a->title).'</news:title>', $news);
        $this->get('/news-sitemap.xml')->assertRedirect(route('sitemap.news'));

        // lastmod = modification éditoriale, pas la date technique (import, renommage)
        DB::table('articles')->where('id', $a->id)->update(['updated_at' => '2026-11-01 10:00:00', 'content_updated_at' => '2026-12-18 17:23:08']);
        $articles = $this->get('/sitemaps/articles-1.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<lastmod>2026-12-18T17:23:08+00:00</lastmod>', $articles);
        $this->assertStringNotContainsString('<changefreq>', $articles);
        $this->assertStringContainsString(url('/auteur/awa-kone'), $this->get('/sitemaps/pages.xml')->getContent());
        $this->assertStringContainsString('Disallow: /recherche', $this->get('/robots.txt')->getContent());
    }

    public function test_publication_requires_meta_and_slug_change_creates_a_301(): void
    {
        $this->rub();
        $chief = User::factory()->create(['role' => 'chef', 'status' => 'actif']);
        $item = ['id' => 'nouvel-article-test', 'title' => 'Nouvel article pour tester la publication', 'rub' => 'economie',
            'status' => 'publie', 'date' => now()->subMinute()->toIso8601String(), 'body' => ['<p>'.str_repeat('mot ', 230).'</p>']];
        $this->actingAs($chief)->postJson('/admin/api/state', ['protocol' => 2, 'revisions' => [], 'articles' => [$item]])
            ->assertStatus(422)->assertJsonPath('error', fn ($e) => str_contains($e, '120 à 160'));
        $item['meta'] = $item['title'];
        $this->postJson('/admin/api/state', ['protocol' => 2, 'revisions' => [], 'articles' => [$item]])->assertStatus(422);
        $item['meta'] = self::META;
        $item['seoTitle'] = 'Titre SEO de l’article test';
        $saved = $this->postJson('/admin/api/state', ['protocol' => 2, 'revisions' => [], 'articles' => [$item]])->assertOk()->json('articles.0');
        $article = Article::where('slug', 'nouvel-article-test')->firstOrFail();
        $this->assertSame(1, $article->read_time);
        $this->assertSame('Titre SEO de l’article test', $article->seo_title);

        // un brouillon reste enregistrable sans meta
        $this->postJson('/admin/api/state', ['protocol' => 2, 'revisions' => [], 'articles' => [[
            'id' => 'brouillon-sans-meta', 'title' => 'Brouillon sans description', 'rub' => 'economie', 'status' => 'brouillon', 'body' => ['x'],
        ]]])->assertOk();

        // adresse modifiée : redirection 301 depuis l'ancienne, sans mot vide final
        $item = ['baseUpdated' => $saved['updated'], 'slug' => 'nouvelle adresse de l’article de', 'renameSlug' => true] + $item;
        $row = $this->postJson('/admin/api/state', ['protocol' => 2, 'revisions' => [], 'articles' => [$item]])->assertOk()->json('articles.0');
        $this->assertSame('nouvelle-adresse-de-article', $row['slug']);
        $this->get('/article/nouvel-article-test')->assertStatus(301)->assertRedirect(route('article.show', 'nouvelle-adresse-de-article'));
        $this->get('/article/nouvelle-adresse-de-article')->assertOk();
    }

    public function test_image_variants_are_webp_with_exact_og_dimensions(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD sans WebP');
        }
        $path = 'medias/test-'.bin2hex(random_bytes(4)).'.jpg';
        $abs = storage_path('app/public/'.$path);
        @mkdir(dirname($abs), 0775, true);
        $img = imagecreatetruecolor(1600, 1000);
        imagejpeg($img, $abs, 90);
        try {
            $meta = ImageVariants::build($path);
            $this->assertSame([400, 800, 1200], array_keys($meta['sizes']));
            $this->assertSame(['w' => 1200, 'h' => 630], array_intersect_key($meta['og'], ['w' => 1, 'h' => 1]));
            $this->assertSame([1200, 630], array_slice(getimagesize(storage_path('app/public/'.$meta['og']['path'])), 0, 2));
            $this->assertSame('image/webp', getimagesize(storage_path('app/public/'.$meta['sizes'][800]))['mime']);
            $this->assertSame(1000, $meta['crops']['1x1']['w']);
        } finally {
            foreach (array_merge([$path], array_values($meta['sizes'] ?? []), [$meta['og']['path'] ?? null], array_column($meta['crops'] ?? [], 'path')) as $p) {
                if ($p) {
                    @unlink(storage_path('app/public/'.$p));
                }
            }
        }
    }
}
