<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SessionExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['inertia.ssr.enabled' => false]);
        Cache::flush();
    }

    private function member(): User
    {
        $user = User::factory()->create(['password' => 'motdepasse']);
        $user->forceFill(['role' => 'journaliste', 'status' => 'actif'])->save();

        return $user;
    }

    /** Réactive le contrôle CSRF, que Laravel désactive pendant les tests. */
    private function enforceCsrf(): void
    {
        $this->app['env'] = 'local';
    }

    public function test_browsing_the_public_site_does_not_block_login(): void
    {
        $user = $this->member();
        for ($i = 0; $i < 12; $i++) {
            $this->postJson('/flash-event', ['flash' => 'x'.$i, 'type' => 'imp']);
            $this->postJson('/ad-event', ['ad' => 'x'.$i, 'slot' => 'habillage', 'type' => 'imp']);
        }

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'motdepasse'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_colleagues_sharing_an_ip_do_not_block_each_other(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $user = $this->member();
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'motdepasse'])
                ->assertRedirect(route('admin.dashboard'));
            Auth::logout();
        }
    }

    public function test_repeated_failures_are_still_limited_with_a_readable_message(): void
    {
        $user = $this->member();
        for ($i = 0; $i < 5; $i++) {
            $this->from('/admin/login')->post('/admin/login', ['email' => $user->email, 'password' => 'mauvais-mdp']);
        }

        // Même avec le bon mot de passe, la tentative suivante est refusée, sans page d'erreur 429.
        $this->from('/admin/login')->post('/admin/login', ['email' => strtoupper($user->email), 'password' => 'motdepasse'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_one_ip_cannot_try_unlimited_accounts(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->from('/admin/login')->post('/admin/login', ['email' => "inconnu{$i}@example.com", 'password' => 'mauvais-mdp']);
        }
        $user = $this->member();
        $this->from('/admin/login')->post('/admin/login', ['email' => $user->email, 'password' => 'motdepasse']);
        $this->assertGuest();
    }

    public function test_expired_login_page_returns_to_a_fresh_form(): void
    {
        $this->enforceCsrf();

        foreach ([[], ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html, application/xhtml+xml']] as $headers) {
            $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'motdepasse'], $headers)
                ->assertRedirect(route('admin.login'))
                ->assertSessionHasErrors('email');
        }
    }

    public function test_logout_after_expiry_returns_to_login(): void
    {
        $this->enforceCsrf();

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
    }

    public function test_expired_admin_api_calls_keep_their_json_status(): void
    {
        $this->getJson('/admin/api/articles')->assertUnauthorized();
        $this->enforceCsrf();
        $this->postJson('/admin/api/state', [])->assertStatus(419);
    }
}
