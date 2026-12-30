<?php

namespace Tests\Feature;

use App\Mail\RadarNoteMail;
use App\Mail\TenderDigestMail;
use App\Models\RadarAsset;
use App\Models\RadarNotification;
use App\Models\RadarService;
use App\Models\Tender;
use App\Models\TenderRun;
use App\Models\TenderSource;
use App\Models\User;
use App\Support\Veille\Config;
use App\Support\Veille\Matcher;
use App\Support\Veille\Notice;
use App\Support\Veille\Runner;
use App\Support\Veille\Scorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Scénarios de recette du cahier des charges V3. */
class RadarV3Test extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    private const URL = '/admin/appels-d-offres';

    /** @var array<string, string> contenu servi par site */
    private array $web = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-29 09:00:00');
        Http::preventStrayRequests();
        Http::fake(fn ($r) => isset($this->web[$h = parse_url($r->url(), PHP_URL_HOST)]) ? (is_int($this->web[$h]) ? Http::response('', $this->web[$h]) : Http::response($this->web[$h])) : Http::response('', 404));
        Mail::fake();
        TenderSource::query()->update(['is_active' => false]);
    }

    private function catalogue(string $status = 'direct'): void
    {
        RadarService::query()->update(['status' => $status]);
    }

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => "{$role}@example.ci", 'password' => 'secret-1234', 'role' => $role === 'admin' ? 'admin' : 'editor', 'radar_role' => $role === 'rien' ? null : ($role === 'admin' ? null : $role), 'is_active' => true]);
    }

    /** Change de compte : la session précédente est vidée, comme après une déconnexion. */
    private function login(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    private function source(string $host, array $more = []): TenderSource
    {
        return TenderSource::create($more + ['name' => $host, 'type' => 'page', 'url' => "https://{$host}/avis", 'country' => 'CI', 'is_active' => true]);
    }

    /** @param array<int, array{0: string, 1: string, 2?: string}> $rows [intitulé, date limite, référence] */
    private function publish(string $host, array $rows): void
    {
        $this->web[$host] = '<table><tr><th>Référence</th><th>Objet</th><th>Date limite</th></tr>' . implode('', array_map(fn ($r, $i) => '<tr><td>' . ($r[2] ?? '') . "</td><td><a href=\"/avis/{$i}\">{$r[0]}</a></td><td>{$r[1]}</td></tr>", $rows, array_keys($rows))) . '</table>';
    }

    private function tender(array $more = []): Tender
    {
        $title = $more['title'] ?? 'Recrutement d\'une agence de communication pour la campagne nationale';
        return Tender::create($more + (new Scorer())->rate($title, $more['summary'] ?? null) + ['tender_source_id' => TenderSource::value('id'), 'hash' => sha1(uniqid()), 'title' => $title, 'country' => 'CI', 'url' => 'https://exemple.ci/1', 'published_at' => '2026-12-28', 'deadline_at' => '2027-01-28', 'last_seen_at' => now()]);
    }

    public function test_rien_ne_part_sans_catalogue_valide(): void
    {
        $this->assertSame(['pending'], RadarService::distinct()->pluck('status')->all());
        $this->publish('a.example', [['Recrutement d’une agence de communication pour le ministère', '28/01/2027']]);
        $this->source('a.example');
        Runner::all('search');
        $t = Tender::sole();
        $this->assertSame('verify', $t->relevance);
        $this->assertStringContainsString('pas encore validée', implode(' ', $t->matched));
        Mail::assertNothingSent();
        $this->login($this->user('direction'));
        $this->get(self::URL)->assertOk()->assertSee('aucune alerte ne part')->assertDontSee('agence de communication pour le minist');
        $this->get(self::URL . '?vue=verifier')->assertSee('agence de communication pour le minist');

        // La direction valide : le marché déjà trouvé passe dans « Pour BOMOKO »
        $all = RadarService::all()->mapWithKeys(fn ($s) => [$s->id => ['status' => 'direct', 'priority' => 5]])->all();
        $this->get(self::URL . '/catalogue')->assertOk()->assertSee('Stratégie et plan de communication');
        $this->put(self::URL . '/catalogue', ['services' => $all])->assertSessionHasNoErrors();
        $this->assertSame('direct', $t->fresh()->relevance);
        $this->get(self::URL)->assertSee('agence de communication pour le minist')->assertDontSee('aucune alerte ne part');
        Runner::alert();
        Mail::assertSent(TenderDigestMail::class, 2);
    }

    public function test_classement_selon_le_catalogue(): void
    {
        $this->catalogue();
        $s = new Scorer();
        $class = fn ($t, $d = null) => (new Scorer())->rate($t, $d)['relevance'];
        foreach (['Programme agricole : recrutement d’une agence de sensibilisation, campagne de sensibilisation des producteurs' => 'direct', 'Acquisition de tracteurs pour le programme agricole' => 'off', 'Construction d’une école avec panneau de chantier' => 'off',
            'Travaux de réhabilitation et campagne de communication du projet' => 'partial', 'Appui au forum national' => 'verify', 'Selection of a firm for media monitoring services' => 'direct', 'CONTRATACAO DE AGENCIA DE COMUNICACAO' => 'direct',
            'Contratación de una agencia de comunicación' => 'direct', 'طلب عروض: استراتيجية الاتصال للمشروع' => 'direct'] as $t => $want) {
            $this->assertSame($want, $class($t), $t);
        }
        // Lot de communication dans un marché multisectoriel
        $r = $s->rate('Mise en œuvre du programme d’eau potable', 'Lot 1 : forages. Lot 2 : campagne de sensibilisation des ménages.');
        $this->assertSame(['partial', 'Lot 2 : campagne de sensibilisation des ménages.'], [$r['relevance'], $r['evidence']]);
        $this->assertLessThan(Config::alertScore(), $r['score']);
        // Références et priorité interne
        $svc = RadarService::firstWhere('name', 'Stratégie et plan de communication');
        $before = $s->rate('Élaboration du plan de communication')['score'];
        $svc->update(['references' => 'Client X, 2025', 'priority' => 10]);
        $this->assertSame($before + 20, (new Scorer())->rate('Élaboration du plan de communication')['score']);
        $svc->update(['status' => 'partner']);
        $this->assertSame('partner', $class('Élaboration du plan de communication'));
        $svc->update(['status' => 'off']);
        $this->assertSame('off', $class('Élaboration d’un plan de comunicación'));
        $svc->update(['status' => 'direct', 'codes' => '79341']);
        $this->assertSame('direct', (new Scorer())->rate('Prestation de services divers', null, '79341400')['relevance']);
    }

    public function test_types_et_natures(): void
    {
        foreach (['Avis d’appel d’offres ouvert n° 12' => 'ao', 'Avis à manifestation d’intérêt pour une étude' => 'ami', 'Request for proposals: media services' => 'rfp', 'Demande de cotation, impression' => 'rfq', 'Avis de préqualification des agences' => 'prequal', 'Accord-cadre de services de communication' => 'framework', 'Appel à projets jeunesse' => 'grant', 'Constitution du répertoire des prestataires' => 'roster'] as $t => $k) {
            $this->assertSame($k, Notice::type($t), $t);
        }
        foreach (['General Procurement Notice' => 'forecast', 'Avis de Plan de passation des marchés' => 'forecast', 'Avis d’annulation de l’AO 12' => 'cancel', 'Résultats de l’appel d’offres' => 'award', 'Construction du plan incliné' => null, 'Étude des résultats scolaires' => null] as $t => $k) {
            $this->assertSame($k, Notice::nature($t), $t);
        }
    }

    public function test_doublons_versions_annulation_et_relance(): void
    {
        $this->catalogue();
        $title = 'Sélection d’un cabinet chargé de la campagne de communication sur la santé';
        $this->publish('a.example', [[$title . ', lot 1', '15/01/2027', 'AO-2026/0457'], [$title . ', lot 2', '20/01/2027', 'AO-2026/0457']]);
        $this->publish('b.example', [['Cabinet pour la campagne de communication sur la santé, lot 1', '15/01/2027', 'AO-2026/0457']]);
        [$a, $b] = [$this->source('a.example'), $this->source('b.example')];
        Runner::read($a);
        Runner::read($b);
        $this->assertSame(2, Tender::count());                      // deux lots, deux fiches ; la seconde source n'en crée pas
        $t = Tender::firstWhere('title', 'like', '%lot 1');
        $this->assertSame(2, $t->publications()->count());
        Runner::read($b);
        $this->assertSame([2, 0], [Tender::count(), $t->events()->count()]);

        // Une autre source se contredit : la fiche garde sa date et signale l'écart, une seule fois
        $this->publish('b.example', [['Cabinet pour la campagne de communication sur la santé, lot 1', '17/01/2027', 'AO-2026/0457']]);
        Runner::read($b);
        Runner::read($b);
        $this->assertSame('2027-01-15', $t->fresh()->deadline_at->toDateString());
        $this->assertStringContainsString('Date différente sur b.example', $t->events()->sole()->body);

        // La source d'origine prolonge : nouvelle date et version, même note visible par l'équipe
        $t->update(['status' => 'kept']);
        $this->publish('a.example', [[$title . ', lot 1', '30/01/2027', 'AO-2026/0457'], [$title . ', lot 2', '20/01/2027', 'AO-2026/0457']]);
        Runner::read($a);
        $this->assertSame('2027-01-30', $t->fresh()->deadline_at->toDateString());
        Runner::changes();
        Runner::changes();
        Mail::assertSent(TenderDigestMail::class, 2);               // deux destinataires, une fois chacun
        Mail::assertSent(TenderDigestMail::class, fn ($m) => $m->heading === '1 offre suivie a changé' && str_contains($m->render(), '15/01/2027 → 30/01/2027'));

        // Annulation annoncée à part
        $this->publish('a.example', [['Avis d’annulation de la procédure AO-2026/0457, lot 1', '30/01/2027']]);
        Runner::read($a);
        $this->assertSame(['cancelled', 'cancelled'], [$t->fresh()->official, $t->fresh()->officialStatus()]);
        $this->assertSame(1, Tender::open()->notices()->count());   // l'autre lot reste ouvert
        $this->assertSame(2, Tender::count());

        // Relance après clôture
        $x = Tender::firstWhere('title', 'like', '%lot 2');
        Carbon::setTestNow('2027-01-25 09:00:00');
        $this->assertSame('closed', $x->fresh()->officialStatus());
        $this->publish('a.example', [[$title . ', lot 2', '20/02/2027', 'AO-2026/0457']]);
        Runner::read($a);
        $this->assertSame('relaunched', $x->fresh()->officialStatus());
    }

    public function test_futures_opportunites_et_candidats(): void
    {
        $this->catalogue();
        $this->publish('a.example', [['Avis général de passation des marchés du projet de communication santé', '30/03/2027'], ['Recrutement d’un consultant individuel, spécialiste en stratégie de communication', '20/01/2027']]);
        Runner::read($this->source('a.example'));
        $f = Tender::firstWhere('kind', 'forecast');
        $this->assertSame(['forecast', 'plan'], [$f->officialStatus(), $f->type]);
        $i = Tender::firstWhere('candidate', 'individual');
        $this->assertSame(['no', 'direct'], [$i->eligibility, $i->relevance]);
        Runner::alert();
        Mail::assertNothingSent();                                  // réservé aux individus, ou pas encore ouvert
        $this->login($this->user('veille'));
        $this->get(self::URL)->assertDontSee('Avis général de passation');
        $this->get(self::URL . '?vue=futures')->assertSee('Avis général de passation');
    }

    public function test_sante_des_sources(): void
    {
        $rows = array_map(fn ($n) => ["Acquisition de matériel informatique pour le site numéro {$n}", '20/01/2027'], range(1, 12));
        $s = $this->source('a.example', ['priority' => 1]);
        $this->publish('a.example', $rows);
        Runner::read($s);
        $this->assertSame('ok', $s->last_status);
        \Illuminate\Support\Facades\Cache::flush();
        $this->publish('a.example', array_slice($rows, 0, 2));
        Runner::read($s);
        $this->assertSame('odd', $s->last_status);                  // chute anormale du volume
        $this->web['a.example'] = '<p>Aucun marché en cours pour le moment.</p>';
        $e = $this->source('vide.example');
        $this->web['vide.example'] = $this->web['a.example'];
        Runner::read($e);
        $this->assertSame('empty', $e->last_status);                // vide confirmé par le site
        $this->web['muet.example'] = '<div id="app"></div>';
        Runner::read($m = $this->source('muet.example'));
        $this->assertSame('blind', $m->last_status);
        $this->web['ferme.example'] = 403;
        Runner::read($r = $this->source('ferme.example'));
        $this->assertSame(['restricted', true], [$r->last_status, $r->resting()]);
        $this->web['a.example'] = 500;
        foreach ([1, 2, 3] as $n) {
            Runner::read($s);
        }
        Runner::remind();
        Runner::remind();
        Mail::assertSent(RadarNoteMail::class, 2);
        Mail::assertSent(RadarNoteMail::class, fn ($x) => $x->heading === 'Une source stratégique est en panne' && str_contains($x->render(), 'a.example'));
        $this->assertSame(5, $s->checks()->count());
        // Planificateur arrêté
        TenderRun::create(['trigger' => 'search', 'pending' => [], 'finished_at' => now()->subHours(9)]);
        $this->assertTrue(Runner::stalled());
        $this->login($this->user('admin'))->get(self::URL . '/synthese')->assertOk()->assertSee('ne tourne plus');
    }

    public function test_alerte_unique_et_reprise_apres_echec(): void
    {
        $this->catalogue();
        Config::put(['emails' => 'a@example.ci']);
        $t = $this->tender();
        $fake = Mail::getFacadeRoot();
        Mail::swap($bad = new class {
            public int $n = 0;
            public function to($x) { return $this; }
            public function send($m) { $this->n++; throw new \RuntimeException('serveur occupé'); }
        });
        Runner::alert();
        $n = RadarNotification::sole();
        $this->assertSame(['failed', 1, null], [$n->status, $n->attempts, $t->fresh()->alerted_at]);
        Mail::swap($fake);
        Runner::alert();
        Runner::alert();
        Mail::assertSent(TenderDigestMail::class, 1);
        $this->assertSame(['sent', 2], [$n->fresh()->status, $n->fresh()->attempts]);
        $this->assertNotNull($t->fresh()->alerted_at);
        // Essais plafonnés
        $this->tender(['title' => 'Production d’un film institutionnel']);
        Mail::swap($bad);
        for ($i = 0; $i < 9; $i++) {
            Runner::alert();
        }
        $this->assertSame(1 + 5, $bad->n);
    }

    public function test_rappels_par_palier(): void
    {
        $this->catalogue();
        Config::put(['emails' => 'a@example.ci']);
        $t = $this->tender(['status' => 'kept']);                   // 30 jours avant le 28 janvier
        $sent = fn () => Mail::sent(TenderDigestMail::class, fn ($m) => $m->reminder)->count();
        foreach (['2026-12-29' => 1, '2026-12-30' => 1, '2027-01-08' => 1, '2027-01-13' => 2, '2027-01-21' => 3, '2027-01-25' => 4, '2027-01-26' => 4, '2027-01-27' => 5, '2027-01-28' => 5] as $day => $n) {
            Carbon::setTestNow("{$day} 08:00:00");
            Runner::remind();
            Runner::remind();
            $this->assertSame($n, $sent(), $day);
        }
        $t->update(['deadline_at' => '2027-02-04']);                // date reportée : les paliers repartent
        Runner::remind();
        $this->assertSame(6, $sent());
    }

    public function test_qualification_et_decision(): void
    {
        $this->catalogue();
        $t = $this->tender();
        $url = self::URL . "/offres/{$t->id}";
        $this->login($this->user('veille'));
        $this->put($url, ['status' => 'kept'])->assertSessionHasNoErrors();
        $this->assertSame(8, $t->checks()->count());
        $this->get($url)->assertOk()->assertSee('Éligibilité à confirmer')->assertSee('Seule la direction décide')->assertDontSee('Coût de la candidature');
        $this->put($url . '/decision', ['decision' => 'go', 'body' => 'x'])->assertForbidden();
        $this->put($url . '/etape', ['stage' => 'preparation'])->assertSessionHasErrors('stage');       // pas de GO
        $set = fn ($state, $more = []) => $this->put($url . '/eligibilite', ['checks' => $t->checks->mapWithKeys(fn ($c) => [$c->id => ['state' => $state] + $more])->all()]);
        $set('yes');
        $this->assertSame('eligible', $t->fresh()->eligibility);
        $first = $t->checks()->first();
        $this->put($url . '/eligibilite', ['checks' => [$first->id => ['state' => 'no', 'partner_ok' => 1, 'evidence' => 'DAO, page 4']]]);
        $this->assertSame('partner', $t->fresh()->eligibility);
        $this->put($url . '/eligibilite', ['checks' => [$first->id => ['state' => 'no']]]);
        $this->assertSame('no', $t->fresh()->eligibility);

        $this->login($this->user('direction'));
        $this->put($url . '/decision', ['decision' => 'go', 'body' => 'On y va'])->assertSessionHasErrors('decision');      // condition éliminatoire
        $this->get($url)->assertSee('Candidature non recommandée');
        $set('yes');
        $this->put($url . '/evaluation', ['feasibility' => 4, 'potential' => 3, 'cost' => 500000])->assertSessionHasNoErrors();
        $this->put($url . '/decision', ['decision' => 'go', 'body' => 'Cœur de métier'])->assertSessionHasNoErrors();
        $this->assertSame(['preparation', 'go'], [$t->bid->fresh()->stage, $t->bid->fresh()->decision]);
        $this->put($url . '/etape', ['stage' => 'submitted'])->assertSessionHasErrors(['submitted_at', 'proof']);
        $this->put($url . '/etape', ['stage' => 'submitted', 'submitted_at' => '2027-01-20', 'proof' => 'Accusé n° 12', 'submitted_amount' => 15000000])->assertSessionHasNoErrors();
        $this->put($url . '/etape', ['stage' => 'won', 'submitted_at' => '2027-01-20', 'proof' => 'Accusé n° 12', 'awarded_amount' => 14000000]);
        $this->get(self::URL . '/candidatures')->assertOk()->assertSee('Remportée');
        $this->get(self::URL . '/synthese')->assertOk()->assertSee('14 000 000 FCFA')->assertSee('1 sur 1 résultats connus');
        $this->assertStringContainsString('Cœur de métier', $t->events()->where('type', 'decision')->value('body'));

        // Tâches et commentaires d'un collaborateur, sans les montants
        $c = $this->user('collaborateur');
        $this->post($url . '/taches', ['title' => 'Réunir les CV', 'owner_id' => $c->id, 'due_at' => '2026-12-30'])->assertSessionHasNoErrors();
        Runner::remind();
        Mail::assertSent(RadarNoteMail::class, fn ($m) => $m->hasTo($c->email));
        $this->login($c);
        $this->post(self::URL . '/taches/' . $t->tasks()->value('id') . '/bascule')->assertRedirect();
        $this->assertNotNull($t->tasks()->first()->done_at);
        $this->post($url . '/commentaires', ['body' => 'Reçu'])->assertRedirect();
        $this->put($url . '/evaluation', [])->assertForbidden();
        $this->get(self::URL . '/synthese')->assertDontSee('14 000 000');
        $this->login($this->user('rien'));
        $this->get(self::URL)->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Radar BOMOKO');
    }

    public function test_correction_et_rapprochement(): void
    {
        $this->catalogue();
        $this->login($this->user('commercial'));
        $a = $this->tender(['title' => 'Acquisition de licences pour le ministère']);
        $url = self::URL . "/offres/{$a->id}";
        $this->put($url . '/classement', ['relevance' => 'direct', 'body' => 'Contient un lot de création'])->assertSessionHasNoErrors();
        Runner::rescore();
        $this->assertSame(['direct', true], [$a->fresh()->relevance, $a->fresh()->locked]);
        $this->put($url . '/classement', ['relevance' => 'auto']);
        $this->assertSame('off', $a->fresh()->relevance);
        $b = $this->tender(['title' => 'Acquisition des licences pour le ministère du Plan']);
        $this->assertTrue(Matcher::suggestions($a)->contains('id', $b->id));
        $this->post($url . '/reunir', ['other' => $b->id])->assertSessionHasNoErrors();
        $this->assertSame(1, Tender::notices()->count());
        $this->get(self::URL . "/offres/{$b->id}")->assertRedirect(url($url));
        $this->post(self::URL . "/offres/{$b->id}/separer");
        $this->assertSame(2, Tender::notices()->count());
        $this->put($url . '/statut-officiel', ['official' => 'suspended', 'deadline_at' => '2027-02-10', 'body' => 'Communiqué du 28/12'])->assertSessionHasNoErrors();
        $this->assertSame(['suspended', '2027-02-10'], [$a->fresh()->officialStatus(), $a->fresh()->deadline_at->toDateString()]);
    }

    public function test_ajout_manuel_vues_et_filtres(): void
    {
        $this->catalogue();
        $this->login($this->user('veille'));
        $this->get(self::URL . '/offres/ajouter')->assertOk();
        $ok = ['title' => 'Production de spots radio pour la campagne', 'country' => 'GN', 'type' => 'ami', 'url' => 'https://exemple.gn/avis', 'deadline_at' => '2027-01-20', 'deadline_time' => '10:30', 'budget' => 5000000, 'currency' => 'gnf'];
        $this->post(self::URL . '/offres', ['url' => 'http://127.0.0.1/'] + $ok)->assertSessionHasErrors('url');
        $this->post(self::URL . '/offres', $ok)->assertSessionHasNoErrors();
        $t = Tender::sole();
        $this->assertSame(['GNF', '10:30', 'direct'], [$t->currency, $t->deadline_time, $t->relevance]);
        $this->post(self::URL . '/offres', $ok)->assertRedirect(url(self::URL . "/offres/{$t->id}"));
        $this->assertSame(1, Tender::count());
        Mail::assertSent(TenderDigestMail::class, 2);
        $this->get(self::URL . '?type=ami&note=60&jours=30&budget=1&prestation=' . $t->services[0])->assertOk()->assertSee('spots radio');
        $this->get(self::URL . '?type=rfq')->assertDontSee('spots radio');
        $this->post(self::URL . '/vues', ['name' => 'Guinée', 'query' => 'pays=GN&page=3']);
        $this->get(self::URL)->assertSee('pays=GN', false)->assertDontSee('page=3', false);
        $this->delete(self::URL . '/vues/0');
        $this->assertSame([], auth()->user()->fresh()->radar_views);
        $this->assertStringContainsString("Manifestation d'intérêt", $this->get(self::URL . '/export')->streamedContent());
        $this->assertStringNotContainsString('Ajout manuel', $this->get(self::URL . '/pays/annuaire')->streamedContent());
    }

    public function test_referentiel_confidentiel(): void
    {
        Storage::fake('local');
        $this->login($this->user('commercial'));
        $this->post(self::URL . '/referentiel', ['title' => 'Attestation fiscale', 'category' => 'fiscal', 'confidential' => 1, 'expires_at' => '2027-01-20', 'file' => UploadedFile::fake()->create('fiscale.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();
        $a = RadarAsset::sole();
        Storage::disk('local')->assertExists($a->path);
        $this->get(self::URL . '/referentiel')->assertSee('Attestation fiscale');
        $this->get(self::URL . "/referentiel/{$a->id}")->assertOk();
        $this->get(self::URL . "/referentiel/{$a->id}/fichier")->assertOk()->assertDownload('fiscale.pdf');
        $this->post(self::URL . '/referentiel', ['title' => 'X', 'category' => 'fiscal', 'file' => UploadedFile::fake()->create('x.php', 1)])->assertSessionHasErrors('file');
        Runner::remind();
        Mail::assertSent(RadarNoteMail::class, fn ($m) => str_contains($m->render(), 'Pièce fiscale (confidentiel)') && !str_contains($m->render(), 'Attestation fiscale'));
        $this->login($this->user('veille'));
        $this->get(self::URL . '/referentiel')->assertOk()->assertDontSee('Attestation fiscale');
        $this->get(self::URL . "/referentiel/{$a->id}/fichier")->assertForbidden();
        $this->get(self::URL . "/referentiel/{$a->id}")->assertForbidden();
    }

    /** Lots, budget, heure et codes des données ouvertes ; droits du catalogue et prestations modifiables. */
    public function test_donnees_ouvertes_et_catalogue(): void
    {
        $this->catalogue();
        $this->web['ocds.example'] = json_encode(['releases' => [['ocid' => 'o-1', 'date' => '2026-12-28T00:00:00Z', 'tag' => ['tender'], 'tender' => ['id' => 'T/1/2026', 'title' => 'Support to the national water programme', 'description' => 'Several services', 'status' => 'active', 'value' => ['amount' => 1200, 'currency' => 'USD'],
            'tenderPeriod' => ['endDate' => '2027-01-20T14:30:00Z'], 'items' => [['classification' => ['id' => '80111600']]], 'lots' => [['title' => 'Lot 1: drilling'], ['title' => 'Lot 2: awareness campaign', 'value' => ['amount' => 300, 'currency' => 'USD']]]]]]]);
        Runner::read($this->source('ocds.example', ['type' => 'ocds', 'url' => 'https://ocds.example/api', 'country' => 'RW']));
        $t = Tender::sole();
        $this->assertSame([1200.0, 'USD', '14:30', 'partial', 2], [$t->budget, $t->currency, $t->deadline_time, $t->relevance, count($t->lots)]);
        $this->login($this->user('commercial'))->get(self::URL . '/catalogue')->assertForbidden();
        $this->login($this->user('direction'));
        $this->post(self::URL . '/catalogue', ['family' => 'Autre', 'name' => 'Forage', 'status' => 'direct', 'priority' => 5, 'terms' => 'drilling'])->assertSessionHasNoErrors();
        $s = RadarService::firstWhere('name', 'Forage');
        $this->get(self::URL . "/catalogue/{$s->id}")->assertOk();
        $this->assertContains($s->id, $t->fresh()->services);
        $this->delete(self::URL . "/catalogue/{$s->id}");
        $this->assertNotContains($s->id, $t->fresh()->services);
        $this->get(self::URL . "/offres/{$t->id}")->assertSee('Lot 2: awareness campaign')->assertSee('1 200 USD');
    }

    /** Le planificateur de l'hébergeur ouvre une adresse : la recherche part si elle est due, sans rien montrer. */
    public function test_appel_du_planificateur(): void
    {
        $this->publish('a.example', [['Acquisition de matériel informatique pour le ministère', '20/01/2027']]);
        $this->source('a.example');
        $this->get('/radar/passage')->assertOk()->assertSee('Radar appelé.')->assertHeader('X-Robots-Tag', 'noindex')->assertCookieMissing(config('session.cookie'));
        $this->assertSame([1, 'search'], [Tender::count(), TenderRun::sole()->trigger]);
        $this->assertNotNull(TenderRun::sole()->finished_at);
        $this->get('/radar/passage');
        $this->assertSame(1, TenderRun::count());                   // pas encore due
        Carbon::setTestNow(now()->addHour());
        $this->get('/radar/passage');
        $this->assertSame(2, TenderRun::count());
        $this->assertSame(0, \App\Models\PageView::count());
        Config::put(['enabled' => 0]);
        Carbon::setTestNow(now()->addHours(5));
        $this->get('/radar/passage')->assertOk();
        $this->assertSame(2, TenderRun::count());
    }

    public function test_recapitulatif_quotidien(): void
    {
        Config::put(['rhythm' => 'day']);
        $this->assertSame('2026-12-29 07:00', Runner::slot()->format('Y-m-d H:i'));
        $this->assertSame('2026-12-30 07:00', Runner::next()->format('Y-m-d H:i'));
        Carbon::setTestNow('2026-12-30 06:00:00');
        $this->assertSame('2026-12-29 07:00', Runner::slot()->format('Y-m-d H:i'));
    }
}
