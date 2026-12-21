<?php

namespace Tests\Feature;

use App\Http\Controllers\FrontController;
use App\Models\Article;
use App\Models\Rubrique;
use App\Support\ArticleSeo;
use App\Support\InlineScripts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Page 404 refondue et corrections de l'audit global de décembre 2026. */
class GlobalFixesTest extends TestCase
{
    use RefreshDatabase;

    private function seedRubrique(int $articles = 0): void
    {
        Rubrique::firstOrCreate(['slug' => 'politique'], ['label' => 'Politique', 'tagline' => 'La politique africaine']);
        for ($i = 1; $i <= $articles; $i++) {
            Article::create([
                'slug' => 'scrutin-presidentiel-'.$i, 'title' => 'Scrutin présidentiel numéro '.$i.' au Bénin',
                'rubrique_slug' => 'politique', 'status' => 'publie', 'published_at' => now()->subHours($i),
                'content_updated_at' => now()->subHours($i), 'author_name' => 'Rédaction',
                'chapo' => 'Cotonou - Le scrutin se prépare.', 'body' => ['<p>Texte.</p>'],
            ]);
        }
    }

    public function test_unknown_rubrique_renders_the_404_page_with_a_suggestion(): void
    {
        $this->seedRubrique(2);

        $this->get('/rubrique/politi')->assertStatus(404)
            ->assertSee('noindex, follow', false)
            ->assertInertia(fn (Assert $page) => $page->component('Erreur')
                ->where('path', '/rubrique/politi')
                ->where('suggestions.0.label', 'Politique')
                ->has('latest', 2));
    }

    public function test_unknown_url_uses_the_fallback_and_finds_matching_articles(): void
    {
        $this->seedRubrique(1);

        $this->get('/scrutin-presidentiel-benin')->assertStatus(404)
            ->assertInertia(fn (Assert $page) => $page->component('Erreur')
                ->where('matches.0.id', 'scrutin-presidentiel-1'));
    }

    public function test_technical_urls_keep_a_plain_404(): void
    {
        $this->get('/build/inexistant.js')->assertStatus(404)->assertDontSee('data-page', false);
        $this->getJson('/nimporte-quoi')->assertStatus(404)->assertJsonStructure(['message']);
    }

    public function test_listing_total_is_correct_on_page_two(): void
    {
        $this->seedRubrique(FrontController::PER_PAGE + 3);

        $this->get('/rubrique/politique?page=2')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('filter.total', FrontController::PER_PAGE + 3)
                ->has('articles', 3));
    }

    public function test_clean_lead_strips_the_at_sign_credit(): void
    {
        $this->assertSame('Le texte commence ici.', ArticleSeo::cleanLead('Paris (@Afriquinfos 2026) - Le texte commence ici.'));
        $this->assertSame('Le texte commence ici.', ArticleSeo::cleanLead('CLARK, Philippines (@Afriquinfos 2026) - Le texte commence ici.'));
        $this->assertSame('La BCEAO (Banque centrale) - relève ses taux.', ArticleSeo::cleanLead('La BCEAO (Banque centrale) - relève ses taux.'));
    }

    public function test_google_analytics_waits_for_consent(): void
    {
        config(['services.google_analytics.id' => 'G-TEST123']);
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('<script async src="https://www.googletagmanager.com', $html);
        $this->assertStringContainsString('aq_consent=all', InlineScripts::analytics('G-TEST123'));
    }

    public function test_csp_allows_cloudflare_web_analytics(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://static.cloudflareinsights.com', $csp);
        $this->assertStringContainsString('https://cloudflareinsights.com', $csp);
    }
}
