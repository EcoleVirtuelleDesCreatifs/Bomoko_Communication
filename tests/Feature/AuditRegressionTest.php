<?php

namespace Tests\Feature;

use App\Mail\TeamInvitation;
use App\Models\Article;
use App\Models\Rubrique;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['inertia.ssr.enabled' => false]);
        Mail::fake();
    }

    private function article(string $slug, int $views, int $daysAgo): Article
    {
        Rubrique::firstOrCreate(['slug' => 'politique'], ['label' => 'Politique']);

        return Article::create(['slug' => $slug, 'title' => $slug, 'rubrique_slug' => 'politique', 'status' => 'publie',
            'published_at' => now()->subDays($daysAgo), 'views' => $views, 'body' => []]);
    }

    public function test_most_read_is_ranked_by_views_and_not_by_date(): void
    {
        $this->article('ancien-tres-lu', 900, 10);
        $this->article('moyen', 50, 5);
        $this->article('recent-peu-lu', 1, 1);

        $top = $this->get('/article/moyen')->assertOk()->viewData('page')['props']['top'];

        $this->assertSame(['ancien-tres-lu', 'moyen', 'recent-peu-lu'], collect($top)->pluck('id')->all());
    }

    public function test_array_query_parameters_do_not_crash_public_pages(): void
    {
        $this->get('/recherche?q[]=a')->assertOk();
        $this->get('/contact?sujet[]=a')->assertOk();
        $this->get('/article.html?id[]=a')->assertRedirect('/');
        $this->get('/rubrique.html?r[]=a')->assertRedirect('/');
        $this->get('/recherche.html?q[]=a')->assertRedirect('/recherche');
        $this->get('/recherche.html?q=mali')->assertRedirect('/recherche?q=mali');
    }

    public function test_article_stays_readable_when_view_tracking_fails(): void
    {
        $this->article('lisible', 3, 1);
        Schema::drop('article_view_fingerprints');

        $this->get('/article/lisible')->assertOk();
    }

    public function test_inviting_an_existing_email_preserves_the_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'actif', 'name' => 'Admin']);
        $chief = User::factory()->create(['role' => 'chef', 'status' => 'actif', 'name' => 'Chef', 'password' => 'secret-123']);
        $state = $this->actingAs($admin)->getJson('/admin/api/state')->json();
        $users = $state['users'];
        $users[] = ['id' => 'n1', 'name' => 'Doublon', 'email' => $chief->email, 'role' => 'contributeur', 'status' => 'invite'];
        $users[] = ['id' => 'n2', 'name' => 'Nouveau', 'email' => 'nouveau@example.com', 'role' => 'contributeur', 'status' => 'invite'];

        $response = $this->postJson('/admin/api/state', ['protocol' => 2, 'revisions' => $state['revisions'], 'users' => $users])->assertOk();

        $chief->refresh();
        $this->assertSame(['chef', 'actif', 'Chef'], [$chief->role, $chief->status, $chief->name]);
        $this->assertTrue(Hash::check('secret-123', $chief->password));
        $this->assertStringContainsString($chief->email, implode(' ', $response->json('warnings')));
        Mail::assertSent(TeamInvitation::class, 1);
        Mail::assertSent(TeamInvitation::class, fn ($mail) => $mail->hasTo('nouveau@example.com'));
    }

    public function test_cancelled_save_does_not_send_invitations(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'actif']);
        $this->article('conflit', 0, 1);
        $state = $this->actingAs($admin)->getJson('/admin/api/state')->json();
        $users = [...$state['users'], ['id' => 'n1', 'name' => 'Nouveau', 'email' => 'nouveau@example.com', 'role' => 'contributeur', 'status' => 'invite']];

        $this->postJson('/admin/api/state', ['protocol' => 2, 'revisions' => $state['revisions'], 'users' => $users,
            'articles' => [['id' => 'conflit', 'title' => 'x', 'status' => 'publie', 'rub' => 'politique', 'baseUpdated' => 'périmé']]])->assertConflict();

        $this->assertDatabaseMissing('users', ['email' => 'nouveau@example.com']);
        Mail::assertNothingSent();
    }

    public function test_accepting_an_invitation_marks_the_email_as_verified(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'journaliste', 'status' => 'invite']);
        $url = URL::temporarySignedRoute('admin.invitation.accept', now()->addHour(), ['user' => $user->id]);

        $this->post($url, ['password' => 'mot-de-passe-1', 'password_confirmation' => 'mot-de-passe-1'])->assertRedirect('/admin');

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('actif', $user->status);
        $this->assertTrue(Hash::check('mot-de-passe-1', $user->password));
    }

    public function test_only_web_links_are_exposed_for_flashes_and_ads(): void
    {
        $today = now()->toDateString();
        $ad = fn ($id, $url) => ['id' => $id, 'slot' => $id, 'start' => $today, 'end' => $today, 'url' => $url];
        foreach ([
            'flash' => [['id' => 'f1', 'text' => 'Piégé', 'url' => 'javascript://x/%0aalert(1)'], ['id' => 'f2', 'text' => 'Externe', 'url' => 'https://example.com/a']],
            'ads' => [$ad('a1', 'javascript:alert(1)'), $ad('a2', 'https://example.com')],
        ] as $key => $value) {
            DB::table('admin_data')->insert(['key' => $key, 'value' => json_encode($value)]);
        }

        $props = $this->get('/')->assertOk()->viewData('page')['props'];

        $this->assertSame([null, 'https://example.com/a'], array_column($props['flashes'], 'url'));
        $this->assertTrue($props['flashes'][1]['external']);
        $this->assertSame(['', 'https://example.com'], array_column($props['ads'], 'url'));
    }

    public function test_demo_seeder_works_on_a_fresh_database_but_never_in_production(): void
    {
        $this->seed();
        $this->assertDatabaseHas('users', ['role' => 'admin']);

        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        $this->app->make(DatabaseSeeder::class)->run();
    }
}
