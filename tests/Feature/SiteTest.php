<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_pages_publiques(): void
    {
        foreach (['/', '/agence', '/expertises', '/expertises/creation-de-sens', '/references', '/equipe', '/analyses',
                  '/contact', '/mentions-legales', '/confidentialite', '/plan-du-site', '/sitemap.xml', '/robots.txt', '/feed'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(Article::first()->url())->assertOk()->assertSee('BlogPosting', false);
    }

    public function test_redirections_et_404(): void
    {
        $this->get('/agence.html')->assertRedirect('/agence');
        $this->get('/page-inexistante')->assertNotFound();
    }

    public function test_formulaire_de_contact(): void
    {
        $this->postJson('/contact', ['name' => 'Awa', 'email' => 'awa@example.ci', 'message' => 'Un projet de campagne.', 'consent' => 1])->assertOk();
        $this->assertSame(1, ContactMessage::count());
        $this->postJson('/contact', ['name' => 'Awa'])->assertStatus(422);
    }

    public function test_newsletter(): void
    {
        $this->postJson('/newsletter', ['email' => 'lecteur@example.com'])->assertOk();
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'lecteur@example.com', 'status' => 'active']);
    }

    public function test_tableau_de_bord(): void
    {
        $this->get('/admin')->assertRedirect('/admin/connexion');
        $admin = User::where('role', 'admin')->first();
        foreach (['/admin', '/admin/statistiques', '/admin/articles', '/admin/articles/create', '/admin/clients', '/admin/equipe',
                  '/admin/messages', '/admin/newsletter', '/admin/seo', '/admin/seo/audit', '/admin/redirections', '/admin/parametres', '/admin/utilisateurs'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_un_redacteur_n_accede_pas_aux_parametres(): void
    {
        $editor = User::create(['name' => 'Rédac', 'email' => 'redac@example.com', 'password' => 'motdepasse123', 'role' => 'editor']);
        $this->actingAs($editor)->get('/admin/articles')->assertOk();
        $this->actingAs($editor)->get('/admin/parametres')->assertForbidden();
    }

    public function test_optimisations_seo(): void
    {
        $this->get('/notre-credo')->assertStatus(301)->assertRedirect('/agence');
        $this->get('/nos-solutions')->assertStatus(301)->assertRedirect('/expertises');
        $this->get('/agence')->assertOk()->assertSee('assets/img/og/agence.jpg', false);
        // Les chiffres clés sont présents dans le HTML, sans JavaScript
        $this->get('/')->assertOk()->assertSee('data-to="20">20<', false);
    }
}
