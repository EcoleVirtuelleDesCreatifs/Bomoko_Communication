<?php

namespace Tests\Feature;

use App\Mail\VisitorRequestMail;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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

    /** Deux administrateurs actifs, un désactivé, un rédacteur, et l'adresse des paramètres. */
    private function notifiedAddresses(): array
    {
        foreach ([['a2@example.com', 'admin', true], ['off@example.com', 'admin', false], ['redac@example.com', 'editor', true]] as [$email, $role, $active]) {
            User::create(['name' => $email, 'email' => $email, 'password' => 'motdepasse123', 'role' => $role, 'is_active' => $active]);
        }
        Setting::put(['notify_email' => 'Reception@example.com']);
        return ['reception@example.com'];
    }

    private function assertNotified(array $to, string $subject): void
    {
        Mail::assertSentCount(count($to));
        foreach ($to as $email) {
            Mail::assertSent(VisitorRequestMail::class, fn ($m) => $m->hasTo($email) && $m->hasSubject('[Site BOMOKO] ' . $subject));
        }
    }

    public function test_une_demande_previent_uniquement_l_adresse_de_reception(): void
    {
        $to = $this->notifiedAddresses();
        Mail::fake();
        $this->postJson('/contact', ['name' => "Awa\nKoné", 'email' => 'awa@example.ci', 'message' => "Bonjour <b>gras</b>\nSuite", 'consent' => 1])->assertOk();
        $this->assertNotified($to, 'Nouvelle demande de Awa Koné');
        $mail = Mail::sent(VisitorRequestMail::class)->first();
        $this->assertTrue($mail->hasReplyTo('awa@example.ci'));
        $mail->assertSeeInHtml('&lt;b&gt;gras&lt;/b&gt;', false);
        $mail->assertSeeInHtml('/admin/messages/' . ContactMessage::first()->id, false);
        $mail->assertSeeInText('Bonjour <b>gras</b>');
        $mail->assertSeeInHtml('logo-bomoko-blanc.png', false);
        $this->assertSame(['Répondre', 'Voir la demande'], array_column($mail->buttons, 0));
        $this->postJson('/contact', ['name' => 'Awa', 'email' => 'awa@example.ci', 'phone' => '+225 07 00 00 00 00', 'message' => 'Un projet.', 'consent' => 1])->assertOk();
        $this->assertContains(['WhatsApp', 'https://wa.me/2250700000000'], Mail::sent(VisitorRequestMail::class)->last()->buttons);
        Setting::put(['notify_email' => '']);               // champ vidé : jamais les administrateurs
        $this->assertSame(['afriquinfos.all@gmail.com'], \App\Support\AdminNotifier::recipients());
        \App\Support\AdminNotifier::testMail()->assertSeeInHtml('Les notifications fonctionnent');
    }

    public function test_la_newsletter_previent_uniquement_l_adresse_de_reception(): void
    {
        $to = $this->notifiedAddresses();      // des administrateurs existent : ils ne doivent rien recevoir
        Mail::fake();
        $this->postJson('/newsletter', ['email' => 'lecteur@example.com'])->assertOk();
        $this->postJson('/newsletter', ['email' => 'lecteur@example.com'])->assertOk();
        $this->assertNotified($to, 'Nouvelle inscription à la newsletter : lecteur@example.com');

        Mail::fake();
        $url = '/newsletter/desinscription/' . NewsletterSubscriber::first()->token;
        $this->get($url)->assertOk()->assertSee('Confirmer ma désinscription');
        Mail::assertNothingSent();                          // ouvrir le lien ne suffit pas
        $this->post($url)->assertOk()->assertSee('Désinscription confirmée');
        $this->post($url)->assertOk();
        $this->assertNotified($to, 'Désinscription de la newsletter : lecteur@example.com');
    }

    public function test_un_robot_ou_une_messagerie_en_panne_ne_gene_pas_le_site(): void
    {
        Mail::fake();
        $this->postJson('/contact', ['website' => 'spam'])->assertOk();
        Mail::assertNothingSent();

        Mail::swap(new \Illuminate\Mail\MailManager($this->app));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $this->postJson('/contact', ['name' => 'Awa', 'email' => 'awa@example.ci', 'message' => 'Un projet.', 'consent' => 1])->assertOk();
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_creation_d_un_administrateur_puis_changement_du_mot_de_passe(): void
    {
        $email = 'bilebossombra@bomoko-africa.com';
        User::where('email', $email)->delete();
        \Illuminate\Support\Facades\Artisan::call('bomoko:admin');
        preg_match('/provisoire : (\S+)/', \Illuminate\Support\Facades\Artisan::output(), $m);
        $this->artisan('bomoko:admin')->assertFailed();      // ne touche pas à un compte existant

        $this->post('/admin/connexion', ['email' => $email, 'password' => $m[1]])->assertRedirect('/admin');
        $this->assertTrue(auth()->user()->isAdmin());
        $this->put('/admin/profil', ['name' => 'Bilé Bossombra', 'email' => $email, 'current_password' => $m[1],
            'password' => 'nouveaupasse2027', 'password_confirmation' => 'nouveaupasse2027'])->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('nouveaupasse2027', User::where('email', $email)->value('password')));
    }

    public function test_nettoyage_des_contenus_de_demonstration_et_d_essai(): void
    {
        \App\Models\TeamMember::create(['name' => '[Prénom Nom]', 'role' => 'Direction']);
        \App\Models\TeamMember::create(['name' => 'Awa Koné', 'role' => 'Direction']);
        Setting::put(['phone_tel' => '+225XXXXXXXXXX', 'whatsapp' => '2250700000000']);
        foreach (['Essai', 'Vrai client'] as $name) {
            ContactMessage::create(['name' => $name, 'email' => 'x@example.com', 'message' => 'Bonjour']);
        }
        NewsletterSubscriber::create(['email' => 'abonne@example.com', 'status' => 'active']);
        $articles = Article::count();
        $id = ContactMessage::where('name', 'Essai')->value('id');
        $ask = 'Numéros à supprimer, séparés par des virgules (« tout » pour tout, Entrée pour ne rien supprimer)';

        $this->artisan('bomoko:nettoyer')
            ->expectsQuestion($ask, (string) $id)
            ->expectsConfirmation("Supprimer définitivement 1 ligne(s) : n° {$id} ?", 'yes')
            ->expectsQuestion($ask, '')
            ->assertSuccessful();

        $this->assertSame(['Awa Koné'], \App\Models\TeamMember::pluck('name')->all());
        $this->assertSame(['Vrai client'], ContactMessage::pluck('name')->all());
        $this->assertSame(1, NewsletterSubscriber::count());
        $this->assertSame('', (string) setting('phone_tel'));
        $this->assertSame('2250700000000', setting('whatsapp'));
        $this->assertSame($articles, Article::count());
        $this->get('/contact')->assertOk()->assertDontSee('XX XX');
        $this->get('/equipe')->assertOk()->assertSee('Awa Koné');
    }

    public function test_invitation_et_choix_du_mot_de_passe(): void
    {
        $admin = User::where('role', 'admin')->first();
        Mail::fake();
        $this->actingAs($admin)->get('/admin/utilisateurs/create')->assertOk()->assertDontSee('name="password"', false);
        $this->post('/admin/utilisateurs', ['name' => 'Awa', 'email' => 'awa@example.com', 'role' => 'admin', 'is_active' => 1])
            ->assertRedirect('/admin/utilisateurs')->assertSessionHas('status', 'Invitation envoyée à awa@example.com.');
        $mail = Mail::sent(\App\Mail\InvitationMail::class)->first();
        $this->assertTrue($mail->hasTo('awa@example.com'));
        $mail->assertSeeInHtml('Choisir mon mot de passe');
        $this->get('/admin/utilisateurs')->assertSee('Renvoyer');

        auth()->logout();
        $this->get($mail->url)->assertOk()->assertSee('Bienvenue Awa');
        $this->get($mail->url . 'x')->assertOk()->assertSee('plus valable');
        $this->post($mail->url, ['password' => 'court12', 'password_confirmation' => 'court12'])->assertSessionHasErrors('password');
        $this->post($mail->url, ['password' => 'bonjours', 'password_confirmation' => 'bonjours'])->assertRedirect('/admin');
        $this->assertSame('awa@example.com', auth()->user()->email);
        $this->get('/admin')->assertOk();

        auth()->logout();                                   // le lien ne sert qu'une fois
        $this->post($mail->url, ['password' => 'autrepasse', 'password_confirmation' => 'autrepasse']);
        $this->assertGuest();
        $this->post('/admin/connexion', ['email' => 'awa@example.com', 'password' => 'bonjours'])->assertRedirect('/admin');
    }

    public function test_invitation_expiree_desactivee_ou_sans_messagerie(): void
    {
        $admin = User::where('role', 'admin')->first();
        config(['mail.default' => 'log']);
        $this->actingAs($admin)->post('/admin/utilisateurs', ['name' => 'Awa', 'email' => 'awa@example.com', 'role' => 'editor', 'is_active' => 1]);
        $url = session('invitation')['url'];
        $this->get('/admin/utilisateurs')->assertSee($url)->assertSee('MAIL_MAILER=log');
        $this->get($url)->assertSee('Bienvenue Awa');
        $user = User::where('email', 'awa@example.com')->first();
        $user->update(['is_active' => false]);
        $this->get($url)->assertSee('plus valable');
        $user->update(['is_active' => true]);
        $this->travel(6)->days();
        $this->get($url)->assertSee('Bienvenue Awa');
        $this->travel(2)->days();
        $this->get($url)->assertSee('plus valable');

        $this->flushSession();
        $this->actingAs($user)->post('/admin/utilisateurs/' . $admin->id . '/invitation')->assertForbidden();
    }

    public function test_vider_les_demandes(): void
    {
        foreach (['Un', 'Deux', 'Arrivée entre-temps'] as $name) {
            ContactMessage::create(['name' => $name, 'email' => 'x@example.com', 'message' => 'Bonjour']);
        }
        $editor = User::create(['name' => 'Rédac', 'email' => 'redac@example.com', 'password' => 'motdepasse123', 'role' => 'editor']);
        $this->actingAs($editor)->delete('/admin/messages', ['last_id' => 99])->assertForbidden();
        $this->actingAs($editor)->get('/admin/messages')->assertOk()->assertDontSee('Tout supprimer');
        $this->flushSession();
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/admin/messages')->assertOk()->assertSee('Tout supprimer');
        $this->delete('/admin/messages', ['last_id' => ContactMessage::where('name', 'Deux')->value('id')])->assertRedirect('/admin/messages');
        $this->assertSame(['Arrivée entre-temps'], ContactMessage::pluck('name')->all());
    }

    public function test_audit_seo(): void
    {
        $this->actingAs(User::where('role', 'admin')->first());
        // Petits mots, accents et pluriels ne comptent pas ; un autre mot-clé reste signalé
        $msgs = fn ($kw) => collect(\App\Support\Seo\SeoAnalyzer::analyze(['title' => 'BOMOKO, agences de communication à Abidjan', 'description' => '', 'keyword' => $kw])['checks'])->pluck('msg');
        $this->assertContains('Le mot-clé est dans le titre SEO.', $msgs('agence de communication Abidjan'));
        $this->assertContains("Le mot-clé n'apparaît pas dans le titre SEO.", $msgs('agence de publicité Abidjan'));
        $this->assertContains("Le mot-clé n'apparaît pas dans le titre SEO.", $msgs('gence'));
        // Un téléphone vide n'est plus annoncé comme renseigné
        $tech = fn () => collect($this->get('/admin/seo/audit')->assertOk()->viewData('tech'))->firstWhere(0, 'Téléphone renseigné');
        Setting::put(['phone_tel' => '', 'phone_display' => '']);
        $this->assertFalse($tech()[1]);
        Setting::put(['phone_tel' => '+2250700000000', 'phone_display' => '+225 07 00 00 00 00']);
        $this->assertTrue($tech()[1]);
        foreach ($this->get('/admin/seo/audit')->viewData('rows')->where('type', 'Page') as $r) {
            $this->assertSame(100, $r['score'], $r['label']);
        }
    }

    public function test_la_correction_seo_respecte_les_textes_modifies(): void
    {
        $migration = require database_path('migrations/2026_12_17_000001_improve_seo_content.php');
        $page = \App\Models\SeoPage::where('key', 'agence')->first();
        $article = Article::where('slug', 'like', 'radio-television%')->first();
        $fixed = $article->content;
        $page->update(['title' => "L'agence : mission, vision et offre", 'description' => 'Texte écrit par BOMOKO']);
        $article->update(['content' => preg_replace('#<p>À lire aussi : .*?</p>\n#', '', $fixed)]);
        $this->assertNotSame($fixed, $article->content);
        $migration->up();
        $migration->up();
        $this->assertSame('Agence de communication panafricaine à Abidjan', $page->fresh()->title);
        $this->assertSame('Texte écrit par BOMOKO', $page->fresh()->description);
        $this->assertSame($fixed, $article->fresh()->content);
        foreach (Article::all() as $a) {                 // aucun lien interne mort
            preg_match_all('#href="(/[^"]+)"#', $a->content, $m);
            foreach (array_unique($m[1]) as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_le_visiteur_recoit_une_copie_de_sa_demande(): void
    {
        Mail::fake();
        $copies = fn () => Mail::sent(\App\Mail\VisitorCopyMail::class);
        $form = fn (array $x = []) => $x + ['name' => 'Awa', 'email' => 'awa@example.ci', 'message' => "Un projet <b>à Bouaké</b>.", 'budget' => '5 – 20 M FCFA', 'consent' => 1, 'shown_at' => encrypt(time() - 30)];

        $this->postJson('/contact', $form())->assertOk();
        $mail = $copies()->first();
        $this->assertTrue($mail->hasTo('awa@example.ci') && $mail->hasReplyTo(setting('notify_email')));
        $mail->assertSeeInHtml('Un projet &lt;b&gt;à Bouaké', false);
        $mail->assertSeeInHtml('5 – 20 M FCFA');
        $mail->assertSeeInText('Un projet <b>à Bouaké</b>.');

        // Lien dans le message : accusé de réception, sans recopier le texte
        $this->postJson('/contact', $form(['email' => 'cible@example.com', 'message' => 'Achetez sur www.spam-exemple.top']))->assertOk();
        $this->assertCount(2, $copies());
        $copies()->last()->assertDontSeeInHtml('spam-exemple');

        // Robots : formulaire envoyé aussitôt, ou sans heure d'affichage
        $this->postJson('/contact', $form(['email' => 'b1@example.com', 'shown_at' => encrypt(time())]))->assertOk();
        $this->postJson('/contact', $form(['email' => 'b2@example.com', 'shown_at' => 'faux']))->assertOk();
        $this->assertCount(2, $copies());
        $this->assertSame(4, ContactMessage::count());      // rien n'est perdu

        // Trois e-mails par adresse et par jour au plus
        $this->travel(2)->minutes();
        foreach (range(1, 4) as $i) {
            $this->postJson('/contact', $form())->assertOk();
        }
        $this->assertCount(4, $copies());
    }

    public function test_l_abonne_recoit_une_confirmation_avec_lien_de_desinscription(): void
    {
        Mail::fake();
        $this->get('/')->assertSee('name="shown_at"', false);
        $this->postJson('/newsletter', ['email' => 'lecteur@example.com', 'shown_at' => encrypt(time() - 30)])->assertOk();
        $mail = Mail::sent(\App\Mail\VisitorCopyMail::class)->first();
        $this->assertTrue($mail->hasTo('lecteur@example.com'));
        $mail->assertSeeInHtml('/newsletter/desinscription/' . NewsletterSubscriber::first()->token, false);
    }

    public function test_comptage_des_lectures(): void
    {
        $article = Article::first();
        $updated = $article->updated_at;
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get($article->url())->assertOk();
        $this->assertSame(0, (int) $article->fresh()->views);      // un robot n'est pas un lecteur
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone)')->get($article->url())->assertOk();
        $this->assertSame(1, (int) $article->fresh()->views);
        $this->assertSame(1, \App\Models\PageView::count());
        $this->assertEquals($updated, $article->fresh()->updated_at);     // une lecture n'est pas une mise à jour
    }

    public function test_donnees_personnelles_et_coherence_des_pages(): void
    {
        $this->postJson('/contact', ['name' => 'Awa', 'email' => 'awa@example.ci', 'message' => 'Un projet.', 'consent' => 1])->assertOk();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('contact_messages', 'ip'));
        $this->get('/confidentialite')->assertSee('puis suppression automatique');
        $this->get('/mentions-legales')->assertDontSee('publiés avec leur accord')->assertSee('ne publie sur le Site ni le nom ni le logo de ses clients');
        $this->get('/')->assertDontSee('class="lang"', false)->assertSee('mission-oeuvre-988.webp', false);
        foreach ([600, 760, 988] as $w) {
            $this->assertFileExists(public_path("assets/img/visuels/mission-oeuvre-{$w}.webp"));
        }
    }

    public function test_les_demandes_sont_supprimees_apres_trois_ans(): void
    {
        $old = ContactMessage::create(['name' => 'Ancienne', 'email' => 'x@example.com', 'message' => 'Bonjour']);
        $followed = ContactMessage::create(['name' => 'Suivie', 'email' => 'x@example.com', 'message' => 'Bonjour']);
        $this->travel(2)->years();
        $followed->update(['notes' => 'Relance']);          // un échange repousse l'échéance
        $this->get('/')->assertOk();
        $this->assertSame(2, ContactMessage::count());
        $this->travel(13)->months();
        $this->get('/')->assertOk();
        $this->assertSame(['Suivie'], ContactMessage::pluck('name')->all());
    }

    public function test_un_visiteur_propose_un_creneau_de_rendez_vous(): void
    {
        $this->travelTo('2027-01-04 09:00:00');             // un lundi
        Mail::fake();
        $form = fn (array $x = []) => $x + ['date' => '2027-01-06', 'time' => '10:00', 'meeting_mode' => 'visio', 'name' => 'Awa', 'email' => 'awa@example.ci', 'consent' => 1, 'shown_at' => encrypt(time() - 30)];
        $this->get('/contact')->assertOk()->assertSee('Proposer ce créneau')->assertSee('min="2027-01-05"', false);
        foreach ([['date' => '2027-01-04'], ['date' => '2027-01-09'], ['date' => '2028-01-05'], ['date' => 'demain'], ['time' => '03:00'], ['meeting_mode' => 'x'], ['consent' => null]] as $bad) {
            $this->postJson('/rendez-vous', $form($bad))->assertStatus(422);
            $this->travel(1)->minutes();
        }
        $this->postJson('/rendez-vous', $form())->assertOk()->assertJsonFragment(['message' => 'Merci, votre créneau nous est bien parvenu. Nous vous confirmons le rendez-vous par e-mail.']);
        $msg = ContactMessage::sole();
        $this->assertSame('mercredi 6 janvier 2027 à 10:00 (GMT), en visio', $msg->meetingLabel());
        Mail::assertSent(VisitorRequestMail::class, fn ($m) => $m->hasSubject('[Site BOMOKO] Demande de rendez-vous de Awa'));
        Mail::sent(VisitorRequestMail::class)->first()->assertSeeInHtml('mercredi 6 janvier 2027 à 10:00');
        Mail::sent(\App\Mail\VisitorCopyMail::class)->first()->assertSeeInHtml('mercredi 6 janvier 2027 à 10:00');
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/admin/messages/' . $msg->id)->assertOk()->assertSee('mercredi 6 janvier 2027 à 10:00');
        $this->get('/admin/messages')->assertOk()->assertSee('Rendez-vous · 06/01/2027 10:00');
        $this->assertStringContainsString('mercredi 6 janvier', $this->get('/admin/messages/export')->streamedContent());
        Setting::put(['booking_url' => 'https://calendly.com/x']);
        $this->get('/contact')->assertSee('Choisir un créneau')->assertDontSee('Proposer ce créneau');
    }

    public function test_chaque_page_a_son_role_et_les_services_gardent_leur_nom(): void
    {
        $pages = ['/', '/agence', '/references', '/equipe', '/expertises/creation-de-sens', '/expertises/communication-a-impact', '/expertises/production-de-contenu'];
        foreach ($pages as $url) {                          // le catalogue n'existe que sur Expertises
            $this->get($url)->assertOk()->assertDontSee('offer-col', false)->assertDontSee('Conception de contenu');
        }
        $this->get('/')->assertDontSee('Employee advocacy');      // la liste des savoir-faire : Expertises seulement
        $this->get('/agence')->assertDontSee('Notre valeur ajoutée');
        $this->get('/equipe')->assertSee('Notre valeur ajoutée');
        foreach (['/', '/agence', '/expertises', '/references', '/equipe', '/analyses', '/contact'] as $url) {
            $this->get($url)->assertSee('hs-controls', false);     // diaporamas d'en-tête
        }
        $this->get('/expertises')->assertSee('offer-col', false)->assertSee('id="offre"', false);
        $this->get('/contact')->assertSee('<option value="Production de contenu">', false)->assertDontSee('<option>Communication de crise', false);
    }

    public function test_version_anglaise_automatique(): void
    {
        $o = 'https://' . str_replace(['-', '.'], ['--', '-'], parse_url(config('app.url'), PHP_URL_HOST)) . '.translate.goog';
        $this->get('/agence')->assertSee($o . '/agence?_x_tr_sl=fr&amp;_x_tr_tl=en&amp;_x_tr_hl=en', false);
        $this->assertSame('https://bomoko--africa-com.translate.goog', translated_origin('https://bomoko-africa.com'));
        $this->postJson('/newsletter', ['email' => 'reader@example.com'], ['Origin' => $o])->assertOk()->assertHeader('Access-Control-Allow-Origin', $o);
        $this->postJson('/newsletter', ['email' => 'x@example.com'], ['Origin' => 'https://autre.example'])->assertHeader('Access-Control-Allow-Origin', $o);
        $this->get('/admin/connexion', ['Origin' => $o])->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_mentions_legales_completes_ou_signalees(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->get('/mentions-legales')->assertDontSee('. Hébergement')->assertDontSee('Directeur de la publication')->assertDontSee('Unsplash')->assertSeeInOrder(['société par actions simplifiée (SAS) au capital de 10 000 000 FCFA.', 'Abidjan Plateau 01, Boîte Postale 12662', 'Immeuble Émeraude', 'CI-ABJ-03-2022-B16-00105', 'CI-2022-0032003-D', '2243445-Y', '2. Propriété intellectuelle', '2016-555', '2013-450', '9. Droit applicable']);
        Setting::put(['rccm' => '', 'capital' => '5 000 000']);     // champ enregistré vide : rempli ; valeur saisie : respectée
        (require database_path('migrations/2026_12_28_000002_fill_legal_information.php'))->up();
        $this->assertSame(['CI-ABJ-03-2022-B16-00105', '5 000 000'], [setting('rccm'), setting('capital')]);
        $this->actingAs($admin)->get('/admin')->assertSee('Mentions légales incomplètes')->assertSee('À renseigner : directeur de la publication, hébergeur.');
        Setting::put(['legal_form' => 'SARL', 'capital' => '1 000 000', 'rccm' => 'RCCM-TEST', 'ncc' => 'NCC-TEST', 'publication_director' => 'Awa Koné', 'host_info' => 'Hébergeur test, Abidjan']);
        $this->get('/mentions-legales')->assertSeeInOrder(['SARL au capital de 1 000 000 FCFA.', 'RCCM-TEST', 'NCC-TEST', 'Awa Koné', '2. Hébergement', 'Hébergeur test, Abidjan', '3. Propriété intellectuelle']);
        $this->get('/admin')->assertDontSee('Mentions légales incomplètes');
    }
}
