<?php

namespace Tests\Feature;

use App\Mail\TenderDigestMail;
use App\Models\RadarService;
use App\Models\Tender;
use App\Models\TenderRun;
use App\Models\TenderSource;
use App\Models\User;
use App\Support\Veille\Collector;
use App\Support\Veille\Config;
use App\Support\Veille\Countries;
use App\Support\Veille\Dates;
use App\Support\Veille\Fetcher;
use App\Support\Veille\Runner;
use App\Support\Veille\Scorer;
use App\Support\Veille\SourceException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Veille des appels d'offres. Les pages d'exemple reprennent des avis réellement publiés fin décembre 2026. */
class VeilleTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-29 09:00:00');      // un mardi
        Http::preventStrayRequests();
        RadarService::query()->update(['status' => 'direct']);          // catalogue validé ; l'état de départ est contrôlé dans RadarV3Test
    }

    private function pages(array $extra = []): void
    {
        Http::fake($extra + ['api.marches-publics.bj/*' => Http::response('<rss version="2.0"><channel></channel></rss>'), 'api.gdeltproject.org/*' => Http::response(['articles' => []])] + [
            '*/robots.txt' => Http::response("User-agent: *\nDisallow: /prive/\n"),
            'search.worldbank.org/*' => Http::response(['total' => '3', 'procnotices' => [
                ['id' => 'OP1', 'notice_type' => 'Request for Expression of Interest', 'noticedate' => '10-Dec-2026', 'submission_deadline_date' => '2027-01-21T00:00:00Z', 'project_ctry_name' => "Cote d'Ivoire", 'bid_description' => 'Recrutement d’une agence de communication pour la campagne de sensibilisation du projet', 'project_name' => 'Projet eau', 'contact_organization' => 'UCP'],
                ['id' => 'OP2', 'notice_type' => 'Invitation for Bids', 'noticedate' => '09-Dec-2026', 'submission_deadline_date' => '2027-01-21T00:00:00Z', 'project_ctry_name' => 'Pakistan', 'bid_description' => 'Communication strategy for the programme'],
                ['id' => 'OP3', 'notice_type' => 'Invitation for Bids', 'noticedate' => '09-Dec-2026', 'submission_deadline_date' => '2026-12-18T00:00:00Z', 'project_ctry_name' => 'Congo, Democratic Republic of', 'bid_description' => 'Plan de communication du projet, avis déjà clos'],
            ]]),
            'api.ted.europa.eu/*' => Http::response(['totalNoticeCount' => 2, 'notices' => [
                ['publication-number' => '900001-2026', 'notice-title' => ['eng' => 'Senegal – Communication services for the EU Delegation', 'fra' => 'Sénégal – Services de communication pour la Délégation de l’UE'], 'buyer-name' => ['fra' => ['Délégation de l’UE au Sénégal']], 'place-of-performance' => ['SEN'], 'publication-date' => '2026-12-20+01:00', 'deadline' => ['2027-01-30T16:00:00+01:00'], 'notice-type' => 'cn-standard'],
                ['publication-number' => '900002-2026', 'notice-title' => ['fra' => 'Sénégal – Attribution'], 'place-of-performance' => ['SEN'], 'publication-date' => '2026-12-20+01:00', 'notice-type' => 'can-standard'],
            ]]),
            'procurement-notices.undp.org/*' => Http::response('<main><a href="view_negotiation.cfm?nego_id=52810"><div><span>Title</span> Recrutement d\'une entreprise pour la mise en place d\'un Système de gestion</div><div>Ref No <span>UNDP-NER-00744</span></div><div>UNDP Office/Country<br>UNDP-NER/NIGER</div><div>Process RFP - Request for proposal</div><div>Deadline 09-Jan-27<br>08:53 AM (New York time)</div><div>Posted 28-Dec-26</div></a>'
                . '<a href="view_negotiation.cfm?nego_id=52800"><div>Title Development Planning Specialist</div><div>Ref No UNDP-PAK-01784</div><div>UNDP Office/Country UNDP-PAK/PAKISTAN</div><div>Process</div><div>Deadline 12-Jan-27</div><div>Posted 28-Dec-26</div></a></main>'),
            'www.marchespublics.ci/*' => Http::response('<nav><a href="/x">Avis d\'appels d\'offres de la semaine en cours</a></nav><table><thead><tr><th>Numéro AO</th><th>Type de marché</th><th>Objet</th><th>Autorité Contractante</th><th>Date de publication</th><th>Date limite</th></tr></thead><tbody>'
                . '<tr><td>PSO26111734629</td><td>Prestation de services courants</td><td>LA SECURITE PRIVEE DU SIEGE ET DES ANTENNES DU CNPTIR</td><td>Centre National de Prévention</td><td>18-12-2026</td><td>07-01-2027</td></tr>'
                . '<tr><td>AOO26121735322</td><td>Travaux</td><td>TRAVAUX DE REALISATION D’UN (01) DISPOSITIF DE POMPAGE</td><td>CONSEIL REGIONAL WORODOUGOU</td><td>22-12-2026</td><td>29-01-2027</td></tr>'
                . '<tr><td>AOO25000000001</td><td>Services</td><td>PRESTATION DEJA CLOSE DE L’AN DERNIER</td><td>X</td><td>01-12-2025</td><td>05-01-2026</td></tr></tbody></table>'),
            'marche.armp-rdc.cd/*' => Http::response('<aside><a href="https://marche.armp-rdc.cd/poste/ancien/">Un ancien document affiché dans la colonne de côté</a></aside><ul>'
                . '<li><a href="https://marche.armp-rdc.cd/poste/branding-cfef/"><img alt="CFEF"><h3>Recrutement d’un prestataire chargé du Branding de la CFEF</h3><strong>CFEF</strong><ul><li>Préstations intéllectuelles</li></ul><time>Publié le 16 décembre 2026</time></a></li>'
                . '<li><a href="https://marche.armp-rdc.cd/poste/politique-ptntic/"><h3>Recrutement d’un consultant firme chargé d’élaborer la politique sectorielle des Postes, Télécommunications et Nouvelles Technologies de l’Information et de la Communication</h3><time>Publié le 15 décembre 2026</time></a></li></ul>'),
            'www.gouv.bj/*' => Http::response('<div class="c"><a href="/opportunite/189/cabinets/"><h4>Établissement de deux listes de cabinets présélectionnés</h4></a><p>Clôture : 09 Oct 2026 à 09:30</p></div><div class="c"><a href="/opportunite/190/film/"><h4>Production audiovisuelle d’un film institutionnel</h4></a><p>Clôture : 09 Jan 2027 à 09:30</p></div>'),
            'www.enabel.be/*' => Http::response('<div class="list">'
                . '<div class="card" onclick="window.location=\'https://www.enabel.be/fr/marche/gin23008/\'"><p><span>GIN23008-10369 – Appui à la communication du Guinea Development Board pour sa participation au Africa CEO Forum 2027</span></p><p><strong>Pays :</strong> Guinée</p><p><strong>Date de clôture :</strong> 18 January 2027 12:00</p></div>'
                . '<div class="card"><p><span>2108BDI-10634 – Accord-cadre de services traiteur pour les réunions et ateliers à Bujumbura</span></p><p><strong>Pays :</strong> Burundi</p><p><strong>Date de clôture :</strong> 15 January 2027 10:00</p></div>'
                . '<div class="card"><p><span>BXL-15886 – Public supply contract for Off-the-shelf Digital learning content</span></p><p><strong>Pays :</strong> Belgique</p><p><strong>Date de clôture :</strong> 25 January 2027 14:00</p></div></div>'),
            'www.armp.cm*' => Http::response(''), 'www.bceao.int/*' => Http::response(''), 'dgcmp.gov.gn/*' => Http::response(''), 'luxdev.lu/*' => Http::response(''), 'www.comesa.int/*' => Http::response(''), 'www.uemoa.int/*' => Http::response(''), 'www.ecowas.int/*' => Http::response(''), 'au.int/*' => Http::response(''), 'www.sadc.int/*' => Http::response(''), 'www.eeas.europa.eu/*' => Http::response(''), 'www.francophonie.org/*' => Http::response('<p>Il n\'y a actuellement pas de marchés en cours</p>'),
            'www.isdb.org/*' => Http::response('<p>Entretien</p>', 503),
            'ocds-api.etenders.gov.za/*' => Http::response(['releases' => [['ocid' => 'ocds-1', 'date' => '2026-12-24T00:00:00Z', 'buyer' => ['name' => 'Western Cape'], 'tender' => ['title' => 'WC/03', 'description' => 'Appointment of a communications agency for a media campaign', 'documents' => [['url' => 'https://www.etenders.gov.za/home/Download?blobName=a.pdf']], 'tenderPeriod' => ['endDate' => '2027-01-29T16:30:00Z']]]], 'links' => []]),
            'ocds.umucyo.gov.rw/*' => Http::response(['releases' => []]), 'nest.go.tz/*' => Http::response(['releases' => []]),
            '*' => Http::response(''),                          // portails de l'annuaire sans contenu dans cet essai
        ]);
    }

    public function test_dates_et_pays(): void
    {
        foreach (['29-01-2027' => '2027-01-29', '18 January 2027 12:00' => '2027-01-18', '10-Feb-27' => '2027-02-10', '2027-01-29T16:30:00Z' => '2027-01-29', 'Publié le 1er février 2027' => '2027-02-01', '09 Oct 2026 à 09:30' => '2026-10-09', 'Dec 21, 2026' => '2026-12-21', '31 juillet 2027' => '2027-07-31', '45-13-2027' => null, 'réf. 2026-114' => null] as $text => $date) {
            $this->assertSame($date, Dates::parse($text), $text);
        }
        foreach (['Congo, Democratic Republic of' => 'CD', 'Congo, Republic of' => 'CG', 'UNDP-COD/CONGO, DEM. REPUBLIC' => 'CD', 'Guinée-Bissau' => 'GW', 'Guinée équatoriale' => 'GQ', 'Conakry, Guinée' => 'GN', 'Nigeria' => 'NG', 'NIGER' => 'NE', 'South Sudan' => 'SS', 'Côte d’Ivoire' => 'CI', 'Western and Central Africa' => 'REG', 'Pakistan' => null, 'Papua New Guinea' => null] as $text => $code) {
            $this->assertSame($code, Countries::detect($text), $text);
        }
    }

    public function test_note_de_pertinence(): void
    {
        $s = new Scorer();
        $this->assertGreaterThanOrEqual(Config::HIGH, $s->rate('Recrutement d’un prestataire chargé du Branding de la CFEF', null)['score']);
        $this->assertGreaterThanOrEqual(Config::HIGH, $s->rate('Appui à la communication du Guinea Development Board')['score']);
        $this->assertGreaterThanOrEqual(Config::HIGH, $s->rate('Élaboration de stratégies de communication')['score']);
        $this->assertSame(0, $s->rate('Politique des Nouvelles Technologies de l’Information et de la Communication')['score']);
        $this->assertSame(0, $s->rate('Réseau de télécommunications rural')['score']);
        $this->assertSame(0, $s->rate('Études du service postal au compte du Ministère de la Communication', null)['score']);
        $this->assertLessThan(Config::minScore(), $s->rate('Travaux de construction d’un centre de communication')['score']);
        $this->assertSame(0, $s->rate('Sécurité privée du siège', null)['score']);        // le pays seul ne suffit pas
    }

    public function test_passage_complet_puis_envoi(): void
    {
        $this->pages();
        Mail::fake();
        $run = Runner::all('auto');
        $this->assertNotNull($run->finished_at);
        $this->assertSame([], $run->pending);
        $status = TenderSource::pluck('last_status', 'name');
        $this->assertSame('error', $status['Banque islamique de développement']);
        $this->assertSame(1, $run->failed);
        $titles = Tender::orderByDesc('score')->pluck('title')->implode("\n");
        foreach (['agence de communication', 'Services de communication pour la Délégation', 'Système de gestion', 'SECURITE PRIVEE', 'Branding', 'film institutionnel', 'Guinea Development Board', 'services traiteur', 'media campaign'] as $x) {
            $this->assertStringContainsString($x, $titles);
        }
        foreach (['Communication strategy for the programme', 'déjà clos', 'Attribution', 'Planning Specialist', 'DEJA CLOSE', 'présélectionnés', 'Digital learning', 'colonne de côté'] as $x) {
            $this->assertStringNotContainsString($x, $titles);     // hors zone, clos, attribué ou menu
        }
        $g = Tender::where('title', 'like', '%Guinea Development%')->first();
        $this->assertSame(['GN', '2027-01-18', 'https://www.enabel.be/fr/marche/gin23008/', 'GIN23008-10369'], [$g->country, $g->deadline_at->toDateString(), $g->url, $g->reference]);
        $ci = Tender::where('title', 'like', 'LA SECURITE%')->first();
        $this->assertSame(['CI', 'PSO26111734629', '2027-01-07', 'https://www.marchespublics.ci/appel_offre'], [$ci->country, $ci->reference, $ci->deadline_at->toDateString(), $ci->url]);
        $this->assertSame('https://procurement-notices.undp.org/view_negotiation.cfm?nego_id=52810', Tender::where('country', 'NE')->value('url'));

        Mail::assertSent(TenderDigestMail::class, 2);
        Mail::assertSent(TenderDigestMail::class, function ($m) {
            $html = $m->render();
            $this->assertStringContainsString('Branding de la CFEF', $html);
            $this->assertStringContainsString('18 janvier 2027', $html);
            $this->assertStringContainsString('Publiée le 16 décembre 2026', $html);
            $this->assertStringContainsString('repérée le 29 décembre 2026', $html);
            $this->assertStringNotContainsString('services traiteur', $html);
            $this->assertStringContainsString('Banque islamique de développement', $html);
            return $m->total === 6;
        });
        foreach (['afriquinfos.all@gmail.com', 'bilebossombra@bomoko-africa.com'] as $to) {
            Mail::assertSent(TenderDigestMail::class, fn ($m) => $m->hasTo($to) && count($m->to) === 1);
        }
        $this->assertSame(6, $run->sent);

        // Semaine suivante : rien de nouveau, aucun avis renvoyé
        $n = Tender::count();
        Carbon::setTestNow('2027-01-05 09:00:00');
        $again = Runner::all('auto');
        $this->assertSame([$n, 0, 0], [Tender::count(), $again->created, $again->sent]);
    }

    public function test_calendrier(): void
    {
        $this->assertFalse(Runner::due());                          // installée mardi : premier passage lundi prochain
        $this->assertSame('2027-01-04 07:00', Runner::next()->format('Y-m-d H:i'));
        Carbon::setTestNow('2027-01-04 06:59:00');
        $this->assertFalse(Runner::due());
        Carbon::setTestNow('2027-01-04 07:01:00');
        $this->assertTrue(Runner::due());
        TenderRun::create(['trigger' => 'auto', 'pending' => [], 'finished_at' => now()]);
        $this->assertFalse(Runner::due());
        Carbon::setTestNow('2027-01-12 10:00:00');
        $this->assertTrue(Runner::due());
        Config::put(['enabled' => 0]);
        $this->assertFalse(Runner::due());
    }

    public function test_sites_fermes_et_adresses_internes(): void
    {
        $this->pages(['blocage.example/*' => Http::response('<title>Just a moment...</title>', 403)]);
        foreach (['https://blocage.example/avis' => 'bloque les programmes', 'https://www.gouv.bj/prive/liste' => 'robots.txt'] as $url => $text) {
            try {
                Fetcher::page($url);
                $this->fail($url);
            } catch (SourceException $e) {
                $this->assertStringContainsString($text, $e->getMessage());
            }
        }
        foreach (['http://127.0.0.1/', 'http://169.254.169.254/latest', 'http://localhost/', 'ftp://exemple.com/', 'https://10.0.0.5/', 'https://exemple.com:8080/'] as $url) {
            try {
                Fetcher::guard($url);
                $refused = false;
            } catch (SourceException) {
                $refused = true;
            }
            $this->assertTrue($refused, $url);
        }
    }

    public function test_flux_rss(): void
    {
        $this->pages(['flux.example/*' => Http::response('<?xml version="1.0"?><rss version="2.0"><channel><item><title>Campagne de communication à Dakar</title><link>https://flux.example/1</link><pubDate>Mon, 21 Dec 2026 10:00:00 GMT</pubDate><description>&lt;p&gt;Date limite : 15/01/2027&lt;/p&gt;</description></item></channel></rss>')]);
        $items = array_values(Collector::collect(new TenderSource(['type' => 'rss', 'url' => 'https://flux.example/feed'])));
        $this->assertSame(['SN', '2027-01-15', '2026-12-21'], [$items[0]['country'], $items[0]['deadline_at'], $items[0]['published_at']]);
    }

    public function test_recherche_automatique(): void
    {
        $this->pages();
        Mail::fake();
        $this->actingAs($admin = User::where('role', 'admin')->first());
        $step = fn () => $this->postJson('/admin/appels-d-offres/etape', ['auto' => 1])->assertOk()->json();
        $this->assertTrue(Runner::searchDue());                     // jamais lancée : la première recherche part seule
        for ($i = 0; $i < 80 && !($j = $step())['finished']; $i++);
        $this->assertSame(['search', 6], [TenderRun::first()->trigger, $j['fresh']]);
        Mail::assertSent(TenderDigestMail::class, 2);               // alerte immédiate : offres prioritaires seulement
        Mail::assertSent(TenderDigestMail::class, fn ($m) => $m->alert && $m->total === Tender::where('score', '>=', Config::HIGH)->count() && str_contains($m->render(), 'alerte du 29 décembre 2026') && !str_contains($m->render(), 'services traiteur'));
        $this->assertTrue($step()['idle']);
        $this->assertSame(1, TenderRun::count());

        // Mention « Nouveau » et pastille du menu, jusqu'à la visite suivante
        $this->get('/admin')->assertSee('badge-n blink', false);
        $this->get('/admin/appels-d-offres')->assertSee('new-tag blink', false)->assertSee('Radar actif')->assertSee('Publiée le 16 décembre 2026');
        $this->get('/admin/appels-d-offres?tri=publication')->assertOk()->assertSeeInOrder(['repérée le 29 décembre 2026', 'Publiée le 24 décembre 2026', 'Publiée le 20 décembre 2026']);
        $this->get('/admin/appels-d-offres?tri=recent')->assertSee('new-tag', false);
        $this->get('/admin')->assertDontSee('badge-n blink', false);
        Carbon::setTestNow('2026-12-29 11:00:00');
        $this->get('/admin/appels-d-offres')->assertDontSee('new-tag', false);

        // Le lendemain : nouvelle recherche ; le lundi : recherche et e-mail
        Carbon::setTestNow('2026-12-30 09:05:00');
        $this->assertTrue(Runner::searchDue());
        Config::put(['every' => 0]);
        $this->assertFalse(Runner::searchDue());
        Carbon::setTestNow('2027-01-04 07:05:00');
        $this->assertSame('auto', Runner::automatic()->trigger);
        Runner::all('auto');
        Mail::assertSent(TenderDigestMail::class, 4);               // aucune offre n'a donné deux alertes
        Config::put(['enabled' => 0, 'every' => 24]);
        Carbon::setTestNow('2027-01-20 07:05:00');
        $this->assertNull(Runner::automatic());
    }

    /** Présentations relevées sur les vrais sites le 28 décembre 2026. */
    public function test_portails_reels(): void
    {
        $li = fn ($t, $pub, $end, $id) => '<li><div><img><div><strong>' . $t . '</strong><div><div><div><span>PO/CA:</span><span>CAMTEL</span></div><div><span>Type:</span><span>National Call for Tenders</span></div></div><div><div><span>Published on the :</span><span>' . $pub . ' 14:20:12</span></div><div><span>Closing date :</span><span>' . $end . '</span></div><div><span>Closing time :</span></div><a href="http://pridesoft.armp.cm//0903_publications_dl?id_publication=' . $id . '">Dowload :</a></div></div></div></div></li>';
        $art = fn ($slug, $t, $etat, $type, $pays, $date) => "<article><h2><a href=\"/project-procurement/fr/appels-doffres/2026/{$slug}\">{$t}</a></h2><div><div>{$etat}</div><div>{$type}</div><div>{$pays}</div><div><time>{$date}</time></div></div></article>";
        $card = fn ($slug, $t, $etat, $dates) => "<article><div>{$etat}</div><p>Avis d'appel d'offre</p><h3>{$t}</h3>" . ($dates ? "<div><p><svg></svg>{$dates}</p></div>" : '') . "<a href=\"/fr/opportunites-contact/appels-doffres/{$slug}/\">Voir plus</a></article>";
        $bc = fn ($slug, $a, $ref, $b, $t) => "<div><a href=\"https://www.bceao.int/fr/appels-offres/{$slug}\"><div>Publié le <time>{$a}</time></div><div>{$ref}<div>Date limite le <time>{$b}</time></div></div> {$t}</a></div>";
        $this->pages([
            'www.armp.cm*page=2' => Http::response('<ul>' . $li('AVIS D’APPEL D’OFFRES POUR LA CONCEPTION D’UNE CAMPAGNE DE COMMUNICATION', '27-12-2026', '20-01-2027', 3) . '</ul>'),
            'www.armp.cm*page=*' => Http::response('<ul></ul>'),
            'www.armp.cm*' => Http::response('<ul>' . $li('RECRUTEMENT D’UN PRESTATAIRE POUR REALISER LE DRESS CODE DES AGENCES COMMERCIALES', '28-12-2026', '13-01-2027', 1)
                . $li('AVIS DE SOLLICITATION A MANIFESTATION D’INTÉRÊT SANS DATE DE CLOTURE PUBLIEE', '28-12-2026', '', 2) . $li('COMMUNIQUE PORTANT PUBLICATION DES RESULTATS DU RECRUTEMENT D’UN CONSULTANT', '28-12-2026', '', 4) . '</ul><nav><a href="https://www.armp.cm?page=2">2</a><a href="https://www.armp.cm?page=293">293</a></nav>'),
            'www.isdb.org/*page=1' => Http::response('<main>' . $art('eoi/manioc', 'Recrutement d’un consultant pour l’élaboration de la cartographie de la fertilité des sols', 'Actif', 'Expression of Interest', "Cote D'Ivoire", '5 January 2027')
                . $art('contract-award/x', 'Travaux de construction du module régional de Sédhiou', 'Actif', 'Contract Award', 'Senegal', '13 January 2027') . $art('eoi/kz', 'Consulting services for the capacity building programme', 'Active', 'Expression of Interest', 'Kazakhstan', '11 January 2027')
                . $art('spn/boues', 'Travaux de construction de stations de traitement des boues de vidange à Afagnan', 'Actif', 'Specific Procurement Notice', 'Togo', '5 February 2027') . '</main>'),
            'www.isdb.org/*' => Http::response('<main>' . $art('eoi/a', 'Sélection d’un cabinet pour la mission d’audit comptable du projet', 'Fermé', 'Expression of Interest', 'Togo', '1 October 2025') . $art('eoi/b', 'Sélection d’un cabinet pour la supervision des travaux du projet', 'Closed', 'Expression of Interest', 'Chad', '9 September 2025')
                . $art('eoi/c', 'Sélection d’un cabinet pour les études de faisabilité du projet', 'Fermé', 'Expression of Interest', 'Benin', '28 August 2025') . '</main><nav><a href="?page=0">1</a><a href="?page=1">2</a></nav>'),
            'www.boad.org/*' => Http::response('<main>' . $card('bor', 'AAO N°01/PCCTDB_EAGB – Fourniture de combustibles pour la centrale thermique de BOR', 'En cours', '21/12/2026 – 26/01/2027') . $card('niger', 'AMI N° 11/2026 – Recrutement d’un cabinet pour un pôle de croissance à Tillaberi au Niger', 'En cours', '11/12/2026 – 29/12/2026')
                . $card('clos', 'AMI N°03-2026/TG-BOAD – Recrutement de consultant en sauvegarde environnementale', 'Clos', '26/11/2026 – 14/12/2026') . $card('res', 'Résultats AOON N°036/2026 – Supports de communication imprimés', 'Résultats', '') . '</main>'),
            'www.bceao.int/*' => Http::response($bc('nettoyage', '18 décembre 2026', '', '18 janvier 2027', 'Sélection d\'un prestataire pour le nettoyage des immeubles à Bamako') . $bc('hpac', '15 décembre 2026', 'AO/Z00/DBA/0163/2026', '20 janvier 2027', 'Sélection d\'un prestataire pour la migration de la solution d\'impression')
                . $bc('bic', '03 Novembre 2026', 'DP/Z00/DBA/0153/2026', '17 décembre 2026', 'Sélection d\'un cabinet chargé d\'une campagne de sensibilisation')),
        ]);
        $read = fn ($name) => collect(Collector::collect(TenderSource::where('name', 'like', $name . '%')->first()))->values()->map(fn ($i) => [$i['title'], $i['country'], $i['published_at'], $i['deadline_at'], $i['reference'], $i['buyer'], $i['url']])->all();
        $cm = $read('Cameroun');
        $this->assertCount(3, $cm);
        $this->assertSame(['RECRUTEMENT D’UN PRESTATAIRE POUR REALISER LE DRESS CODE DES AGENCES COMMERCIALES', 'CM', '2026-12-28', '2027-01-13', null, 'CAMTEL', 'http://pridesoft.armp.cm//0903_publications_dl?id_publication=1'], $cm[0]);
        $this->assertSame(['2026-12-28', null], [$cm[1][2], $cm[1][3]]);
        $this->assertSame('2027-01-20', $cm[2][3]);                 // deuxième page
        $is = $read('Banque islamique');
        $this->assertSame([['CI', '2027-01-05'], ['TG', '2027-02-05']], array_map(fn ($i) => [$i[1], $i[3]], $is));
        TenderSource::where('name', 'BOAD')->update(['type' => 'page']);         // même présentation en cartes sur d'autres sites
        $bo = $read('BOAD');
        $this->assertSame([['REG', '2026-12-21', '2027-01-26'], ['NE', '2026-12-11', '2026-12-29']], array_map(fn ($i) => [$i[1], $i[2], $i[3]], $bo));
        $this->assertSame('https://www.boad.org/fr/opportunites-contact/appels-doffres/bor/', $bo[0][6]);
        $bc = $read('BCEAO');
        $this->assertCount(2, $bc);
        $this->assertSame(["Sélection d'un prestataire pour la migration de la solution d'impression", 'REG', '2026-12-15', '2027-01-20', 'AO/Z00/DBA/0163/2026', null, 'https://www.bceao.int/fr/appels-offres/hpac'], $bc[1]);
    }

    /** UEMOA, CEDEAO, SADC, Union africaine et délégations de l'UE : présentations relevées le 28 décembre 2026. */
    public function test_organisations_regionales(): void
    {
        $ue = fn ($t, $end, $pdf) => "<div class=\"row\"><div><p>{$t}</p><div>Date limite de dépôt : <time>{$end} - 10:00</time></div></div><div>Télécharger les termes de reférences <a href=\"/sites/default/files/{$pdf}.pdf\"><i></i></a></div></div>";
        $eu = fn ($pays, $slug, $t, $date) => "<div><div><div>Services</div><h3><a href=\"/delegations/{$pays}/{$slug}_fr\">{$t}</a></h3></div><div><div>€ 60.000 - € 143.000</div>" . ($date ? "<div><time>{$date}</time></div>" : '') . '</div></div>';
        $this->pages([
            'www.uemoa.int/robots.txt' => Http::response("User-agent: GPTBot\nDisallow: /\n\nUser-agent: *\nCrawl-delay: 10\nDisallow: /admin/\n"),
            'www.uemoa.int/*' => Http::response('<div>' . $ue('Avis d\'Appel d\'Offres N° 001/2027 relatif à la sélection d\'une agence de voyage', '05/01/2027', 'voyage') . $ue('Avis DAOI N° 033 relatif à l’équipement du data center', '17/12/2026', 'clos')
                . $ue('Appel d’Offres pour l\'acquisition de 5000 kits à Lokossa en République du Bénin', '02/02/2027', 'kits') . '</div>'),
            'dgcmp.gov.gn/*' => Http::response('<main>' . collect([['ami-ucep', 'Avis à Manifestation d’Intérêt relatif au recrutement d’un Consultant firme au compte de l’UCEP', '14 décembre 2026'], ['pv', 'Procès verbal d’ouverture des plis relatifs aux travaux de 65 Agences', '12 décembre 2026'], ['ppm', 'Avis de Plan de passation des marchés publics (PPM) de l’AGRASC', '10 décembre 2026'], ['agpm', 'Avis Générale de Passation des Marchés du Ministère de la Communication', '9 décembre 2026'], ['vieux', 'Avis d’Appel d’Offres Ouvert relatif aux travaux du réseau postal', '24 août 2026']])
                ->map(fn ($a) => "<article><a href=\"https://dgcmp.gov.gn/{$a[0]}/\"><img></a><div><h3><a href=\"https://dgcmp.gov.gn/{$a[0]}/\">{$a[1]}</a></h3><div><time>{$a[2]}</time></div><p>À TÉLÉCHARGER EN PDF</p><a href=\"https://dgcmp.gov.gn/{$a[0]}/\">Lire la suite »</a></div></article>")->implode('') . '</main>'),
            'luxdev.lu/*' => Http::response('<main><ul>' . collect([['/fr/node/8388', 'Malawi', 'Formulation of the project Support to secondary education', 'A-MWI001-2026-0001', '08.01.2027'], ['/fr/marches/avis-dappels-doffres/etude', 'Togo', 'Étude diagnostic des besoins en compétences du secteur privé', 'TGO003-2026-0061', '04.01.2027'], ['/fr/node/8295', 'Costa Rica', 'Framework contract for communication services', 'A-OPESJO-2026-8261', '06.01.2027'], ['/fr/node/8313', 'Rwanda', 'Construction and commissioning of 40 fishponds', 'A-RWA030', '05.11.2026']])
                ->map(fn ($a) => "<li><a href=\"{$a[0]}\"><div><div><span>Ouvert</span><span>{$a[1]}</span></div><h3>{$a[2]}</h3><div><div>{$a[3]}</div><div>Services</div><div>Date limite : {$a[4]}</div></div></div></a></li>")->implode('') . '</ul></main>'),
            'www.comesa.int/*' => Http::response('<div><div><a href="https://www.comesa.int/framework/"><img></a></div><div><h3><a href="https://www.comesa.int/framework/">Framework Agreement for Policy and Regulatory Advisory Services</a></h3><div>16/12/2026</div><div><p>The services to be provided under the Framework Agreement. <a href="https://www.comesa.int/framework/">Read more</a></p></div></div></div><div><h5>Recent Posts and other news items</h5><ul><li><a href="https://www.comesa.int/uganda/">Uganda and COMESA Call for Innovative Financing</a></li></ul></div>'),
            'www.ecowas.int/*' => Http::response('<ul><li><a href="https://www.ecowas.int/nwp_events/supply/"><span>Closing date: 06 Jan, 2027</span><h6>SUPPLY AND INSTALLATION OF FURNITURE FOR THE TRAINING CENTRE, LUNGI, SIERRA LEONE</h6></a></li></ul><ul>'
                . collect(['General Procurement Notice', 'Publications of Contact Award', 'Resources & Offical Documents', 'Annual Procurement Plan 2027'])->map(fn ($t, $i) => "<li><a href=\"https://www.ecowas.int/nwp_events/p{$i}/\"><h6>{$t}</h6></a><span><a href=\"https://www.ecowas.int/nwp_events/p{$i}/\">→</a></span></li>")->implode('') . '</ul>'),
            'www.sadc.int/*' => Http::response('<div><div><div>Closing Date</div><div>31</div><div>Dec 2026</div><div><a href="/procurement-opportunities/gpn">GENERAL PROCUREMENT NOTICE</a></div><a href="/procurement-opportunities/gpn">view</a></div><div><div>Closing Date</div><div>20</div><div>Jan 2027</div><div><a href="/procurement-opportunities/security">TENDER FOR THE PROVISION OF SECURITY SERVICES AT SPGRC</a></div><a href="/procurement-opportunities/security">view</a></div></div>'),
            'au.int/*' => Http::response('<table><thead><tr><th>Deadline</th><th>Bid Title</th><th>Bid Type</th><th>Bid Number</th></tr></thead><tbody><tr><td>2026-12-20 - 2027-01-15</td><td><a href="/en/bids/20261220/study">Consulting Services to Conduct a Continental Study in Africa</a></td><td>Consultancy</td><td>ET-AUC-555560-CS-QCBS</td></tr></tbody></table>'),
            'www.eeas.europa.eu/*' => Http::response('<main>' . $eu('algeria', 'pub', 'Publicité ex-ante en vue du lancement d\'une procédure', '06.01.2027') . $eu('tchad', 'ami', 'Publication AMI pour les Appels d\'offres 2027 de la Délégation', '30.06.2027') . $eu('senegal', 'veh', 'Appel à Manifestation d’Intérêt – Acquisition de véhicules', '16.12.2026')
                . $eu('dr-congo-kinshasa', 'visib', 'Appel d\'offres : campagne de communication et de visibilité', '20.01.2027') . '</main>'),
        ]);
        $read = fn ($name) => collect(Collector::collect(TenderSource::where('name', 'like', $name . '%')->firstOrFail()))->values()->map(fn ($i) => [$i['country'], $i['published_at'], $i['deadline_at'], $i['url'], $i['reference']])->all();
        $this->assertSame([['REG', null, '2027-01-05', 'https://www.uemoa.int/sites/default/files/voyage.pdf', null], ['BJ', null, '2027-02-02', 'https://www.uemoa.int/sites/default/files/kits.pdf', null]], $read('UEMOA'));
        $this->assertSame(10, Fetcher::delay('https://www.uemoa.int/appel-d-offre'));
        $this->assertSame([['SL', null, '2027-01-06', 'https://www.ecowas.int/nwp_events/supply/', null]], $read('CEDEAO'));
        $this->assertSame([['REG', null, '2027-01-20', 'https://www.sadc.int/procurement-opportunities/security', null]], $read('SADC'));
        $this->assertSame([['REG', '2026-12-20', '2027-01-15', 'https://au.int/en/bids/20261220/study', 'ET-AUC-555560-CS-QCBS']], $read('Union africaine'));
        $this->assertSame([['TD', '2027-06-30'], ['CD', '2027-01-20']], array_map(fn ($i) => [$i[0], $i[2]], $read('Délégations')));
        $this->assertSame([], $read('Francophonie'));
        $this->assertSame([['GN', '2026-12-14', null, 'https://dgcmp.gov.gn/ami-ucep/', null]], $read('Guinée'));
        $this->assertSame([['MW', null, '2027-01-08', 'https://luxdev.lu/fr/node/8388', null], ['TG', null, '2027-01-04', 'https://luxdev.lu/fr/marches/avis-dappels-doffres/etude', null]], $read('LuxDev'));
        $this->assertSame([['REG', '2026-12-16', null, 'https://www.comesa.int/framework/', null]], $read('COMESA'));
    }

    public function test_ecrans_et_droits(): void
    {
        $this->pages();
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);
        $this->get('/admin/appels-d-offres')->assertOk()->assertSee('pas encore été lancée')->assertSee('Banque africaine de développement');
        for ($i = 0; $i < 80; $i++) {
            $j = $this->postJson('/admin/appels-d-offres/etape')->assertOk()->json();
            if ($j['finished']) {
                break;
            }
        }
        $this->assertTrue($j['finished']);
        $this->assertSame($j['total'], $j['done']);
        $this->get('/admin/appels-d-offres?vue=toutes')->assertOk()->assertSee('Branding')->assertSee('services traiteur');
        $this->get('/admin/appels-d-offres')->assertOk()->assertSee('6 offre(s) pas encore envoyée(s)');
        $this->get('/admin/appels-d-offres?vue=pertinentes')->assertOk()->assertSee('Branding')->assertDontSee('services traiteur');
        $this->get('/admin/appels-d-offres?vue=toutes&pays=BI')->assertSee('services traiteur')->assertDontSee('Branding');
        $t = Tender::where('title', 'like', '%Branding%')->first();
        $this->putJson("/admin/appels-d-offres/offres/{$t->id}", ['status' => 'dismissed'])->assertOk()->assertJson(['label' => 'Écarté']);
        $this->get('/admin/appels-d-offres')->assertDontSee('Branding');
        $this->assertStringContainsString('Guinea Development Board', $this->get('/admin/appels-d-offres/export')->assertOk()->streamedContent());
        Mail::fake();
        $this->post('/admin/appels-d-offres/envoyer')->assertSessionHas('status');
        Mail::assertSent(TenderDigestMail::class, 2);

        // Le bouton reste après l'envoi : il renvoie alors toute la liste
        $this->get('/admin/appels-d-offres')->assertSee('Envoyer les offres (5)')->assertSee('Toutes les offres ont été envoyées')->assertSee('name="toutes"', false);
        $this->post('/admin/appels-d-offres/envoyer')->assertSessionHas('status', 'Aucune nouvelle offre à envoyer.');
        $this->post('/admin/appels-d-offres/envoyer', ['toutes' => 1])->assertSessionHas('status');
        Mail::assertSent(TenderDigestMail::class, 4);
        Mail::assertSent(TenderDigestMail::class, fn ($m) => $m->heading === "5 appels d'offres ouverts");

        // Réglages
        $ok = ['emails' => "a@example.ci, b@example.ci", 'day' => 3, 'hour' => 8, 'every' => 12, 'min_score' => 40, 'countries' => ['CI', 'SN'], 'enabled' => 1, 'empty_mail' => 0];
        $this->get('/admin/appels-d-offres/reglages')->assertOk()->assertSee('Jours de rappel');
        $this->put('/admin/appels-d-offres/reglages', ['emails' => 'pas-une-adresse'] + $ok)->assertSessionHasErrors('emails');
        $this->put('/admin/appels-d-offres/reglages', $ok)->assertSessionHasNoErrors();
        $this->assertSame([['a@example.ci', 'b@example.ci'], ['CI', 'SN'], 40], [Config::emails(), Config::countries(), Config::minScore()]);
        $this->assertSame([], array_filter(Config::lines('excluded')));

        // Sources
        $this->get('/admin/appels-d-offres/sources')->assertOk()->assertSee('Le site répond par une erreur (503)');
        $src = ['name' => 'Essai', 'type' => 'page', 'url' => 'https://www.gouv.bj/opportunites/marches-publics/', 'country' => 'CI'];
        $this->postJson('/admin/appels-d-offres/sources/essai', $src)->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.deadline', '09/01/2027');
        $this->postJson('/admin/appels-d-offres/sources/essai', ['url' => 'http://127.0.0.1/'] + $src)->assertStatus(422);
        $this->post('/admin/appels-d-offres/sources', $src)->assertRedirect();
        $s = TenderSource::firstWhere('name', 'Essai');
        $this->get("/admin/appels-d-offres/sources/{$s->id}/edit")->assertOk();
        $this->post("/admin/appels-d-offres/sources/{$s->id}/bascule");
        $this->assertFalse($s->fresh()->is_active);
        $this->delete("/admin/appels-d-offres/sources/{$s->id}");
        $this->assertNull($s->fresh());

        // Un rédacteur consulte et trie les offres, sans toucher aux réglages
        User::where('role', 'admin')->update(['role' => 'editor', 'radar_role' => 'veille']);
        $this->actingAs(User::first());
        $this->get('/admin/appels-d-offres')->assertOk()->assertDontSee('Lancer la veille');
        $this->get('/admin/appels-d-offres/reglages')->assertForbidden();
        $this->post('/admin/appels-d-offres/etape')->assertForbidden();
    }

    /** Présentations relevées le 30 décembre 2026 : Bénin, Mozambique, Eswatini, Zambie, Seychelles, Gambie. */
    public function test_nouveaux_portails(): void
    {
        $mz = fn ($ref, $objet, $org, $date) => "<font>CONCURSO PUBLICO: {$ref}<br>{$objet}<br>{$org}<br>VALIDADE: {$date} <a href=\"concurso_detalhes.php?referencia={$ref} \">VER DETALHES</a></font>______";
        $sz = fn ($org, $t, $end, $pdf) => "<div class=\"card\"><div><span>{$t}</span><h2>{$org}</h2><p>Tender no.03 of 2026/2027</p><p>Tender Type: Open Tender</p><p>Submission Deadline: {$end}</p><p><a href=\"documents/tenders/{$pdf}.pdf\">Download Tender</a></p></div></div>";
        $this->pages([
            'api.marches-publics.bj/*' => Http::response('<?xml version="1.0"?><rss version="2.0"><channel><item><title>Appel d\'Offre</title><link>https://www.marches-public.bj/appels-doffres</link><description>Conception d\'une campagne de communication sur la vaccination</description><pubDate>Mon, 28 Dec 2026 00:00:00 GMT</pubDate><author>Ministère de la Santé</author></item></channel></rss>'),
            'www.ufsa.gov.mz/*' => Http::response('<table><tr><td>' . $mz('01/SDJT/2026', 'CONTRATACAO DE SERVICOS DE PUBLICIDADE NA RADIO', 'MINISTERIO DA SAUDE', '2027-01-04') . $mz('02/CP/2026', 'OBRAS DE REQUALIFICACAO DO LABORATORIO', 'AGENCIA DE TRANSPORTES', '2027-01-08') . $mz('03/CP/2026', 'AQUISICAO DE MATERIAL DE HIGIENE', 'COMISSAO NACIONAL', '2026-12-20') . '</td></tr></table>'),
            'esppra.co.sz/*' => Http::response($sz('Nhlangano Town Council', 'Construction Of Mathendele Multipurpose Court', '05 Jan 2027 12:00:00pm', 'a') . $sz('Eswatini Nazarene Health Institutions (ENHI)', 'External Audit Services', 'Wednesday 6th January 2027, 10:00 am', 'b') . $sz('NATIONAL MAIZE CORPORATION (NMC)', 'Supply and Delivery of Personal Protective Equipment', '06 Jan 2027 10:00:00am', 'c')),
            'eprocure.zppa.org.zm/*' => Http::response('<ul><li><a href="/epps/viewInfo.do?section=newItems&entryId=1"><span>15</span> <span>Aug</span> <span>25</span> MARKET PRICE INDEX - 2ND QUARTER 2025</a></li><li><a href="/epps/cft/prepareViewCfTWS.do?resourceId=34041177"><div><span>29</span><span>Dec</span><span>26</span></div>Tender for the Construction of Four Waterborne Sanitation Facilities</a></li></ul>'),
            'www.ntb.sc/*' => Http::response(implode('', array_map(fn ($s, $t, $d) => "<div><h5><a href=\"/tenders/{$s}\">{$t}</a></h5><div>{$d}</div><p><a href=\"/tenders/{$s}\">View Details</a></p></div>", ['a', 'b', 'c'], ['RENOVATION OF WATER SPORT FACILITIES, GRAND ANSE, PRASLIN', 'CONSTRUCTION OF BOUNDARY WALL FOR SFRSA AT EVE ISLAND', 'DEMOLITION WORKS AT THE AGRICULTURE DEPARTMENT OFFICES'], ['Tuesday, 15 December 2026 12:59', 'Friday, 11 December 2026 08:10', 'Friday, 02 January 2026 08:10']))),
            'www.gppa.gm/*' => Http::response('<div><h3>Six (6) Command Vehicles and three (3) Double Cabin Pickups</h3><span>Awarded</span><p>Published: Jun 22, 2026</p><p>Closing: Jan 30, 2027</p><a href="/tenders/x1">View Details</a></div><div><h3>Communication campaign for the national health programme</h3><p>Published: Dec 22, 2026</p><p>Closing: Jan 30, 2027</p><a href="/tenders/x2">View Details</a></div>'),
        ]);
        $read = fn ($country) => collect(Collector::collect(TenderSource::where('country', $country)->where('kind', 'notice')->where('type', '!=', 'manual')->latest('id')->firstOrFail()))->values()->map(fn ($i) => [$i['title'], $i['published_at'], $i['deadline_at'], $i['url']])->all();
        $this->assertSame([["Conception d'une campagne de communication sur la vaccination", '2026-12-28', null, 'https://www.marches-publics.bj/appels-doffres']], $read('BJ'));
        $this->assertSame([['CONTRATACAO DE SERVICOS DE PUBLICIDADE NA RADIO', null, '2027-01-04', 'https://www.ufsa.gov.mz/concurso_detalhes.php?referencia=01/SDJT/2026'], ['OBRAS DE REQUALIFICACAO DO LABORATORIO', null, '2027-01-08', 'https://www.ufsa.gov.mz/concurso_detalhes.php?referencia=02/CP/2026']], $read('MZ'));
        $this->assertSame([['Construction Of Mathendele Multipurpose Court', '2027-01-05'], ['External Audit Services', '2027-01-06'], ['Supply and Delivery of Personal Protective Equipment', '2027-01-06']], array_map(fn ($i) => [$i[0], $i[2]], $read('SZ')));
        $this->assertSame([['Tender for the Construction of Four Waterborne Sanitation Facilities', '2026-12-29', null, 'https://eprocure.zppa.org.zm/epps/cft/prepareViewCfTWS.do?resourceId=34041177']], $read('ZM'));
        $this->assertSame(['2026-12-15', '2026-12-11'], array_column($read('SC'), 1));
        $this->assertSame([['Communication campaign for the national health programme', '2026-12-22', '2027-01-30', 'https://www.gppa.gm/tenders/x2']], $read('GM'));
    }

    public function test_actualites(): void
    {
        $this->pages(['api.gdeltproject.org/*' => Http::response(['articles' => [
            ['url' => 'https://journal.example/1', 'title' => "Sénégal : lancement d' un appel d' offres pour la fibre", 'seendate' => '20261229T101500Z', 'domain' => 'journal.example', 'sourcecountry' => 'Ivory Coast'],
            ['url' => 'https://journal.example/2', 'title' => 'Ministry opens tender for rural roads', 'seendate' => '20261228T101500Z', 'domain' => 'journal.example', 'sourcecountry' => 'Zambia'],
            ['url' => 'https://journal.example/3', 'title' => 'Football : la finale reportée', 'seendate' => '20261228T101500Z', 'domain' => 'journal.example', 'sourcecountry' => 'Zambia'],
        ]]),
            'www.dgcmef.gov.bf/*' => Http::response('<a href="/fr/node/63">Atelier de formation des agents de la revue des marchés publics</a><table><tr><th>Titre</th><th>Fichier</th></tr><tr><td><a href="/fr/node/2466">Quotidien n° 4560 – Mercredi 23 décembre 2026</a></td><td><a href="/x.pdf">Quotidien n°4560.pdf</a></td></tr></table>')]);
        $gdelt = TenderSource::firstWhere('type', 'gdelt');
        Runner::read($gdelt);
        Runner::read(TenderSource::firstWhere('url', 'https://www.dgcmef.gov.bf/'));
        Http::assertSentCount(7 + 2);                               // sept groupes de pays ; robots.txt et page du Burkina
        $this->assertSame(['BF' => 'Quotidien n° 4560 – Mercredi 23 décembre 2026', 'SN' => "Sénégal : lancement d'un appel d'offres pour la fibre", 'ZM' => 'Ministry opens tender for rural roads'], Tender::where('kind', 'news')->orderBy('country')->pluck('title', 'country')->all());
        $this->assertSame([0, 0], [Runner::fresh()->count(), Tender::open()->notices()->count()]);      // jamais mêlées aux offres envoyées
        $this->actingAs(User::where('role', 'admin')->first());
        $this->get('/admin/appels-d-offres')->assertOk()->assertDontSee('rural roads');
        $this->get('/admin/appels-d-offres?vue=actualites')->assertOk()->assertSee('rural roads')->assertSee('GDELT Project');
        $this->get('/admin/appels-d-offres?vue=actualites&pays=BF')->assertSee('4560')->assertDontSee('rural roads');
    }

    /** Un site muet est signalé, une panne est réessayée de moins en moins souvent, une page d'accueil mène à la bonne liste. */
    public function test_etat_des_sources(): void
    {
        $list = '<table><tr><th>Objet</th><th>Date limite</th></tr>' . implode('', array_map(fn ($n) => "<tr><td><a href=\"/avis/{$n}\">Acquisition de matériel informatique, lot {$n}</a></td><td>1{$n}/01/2027</td></tr>", [1, 2, 3])) . '</table>';
        $down = false;
        $this->pages([
            'accueil.example/marches/appels-d-offres' => fn () => Http::response($list),
            'accueil.example/' => Http::response('<article><h3><a href="/a/1">Le ministre reçoit une délégation étrangère</a></h3><time>28 décembre 2026</time></article><article><h3><a href="/a/2">Retour sur la fête de fin d’année du personnel</a></h3><time>27 décembre 2026</time></article><article><h3><a href="/a/3">Une nouvelle salle pour les visiteurs du musée</a></h3><time>26 décembre 2026</time></article><a href="/marches/appels-d-offres">Appels d’offres</a><a href="/marches/resultats">Résultats des appels d’offres</a>'),
            'muet.example/*' => Http::response('<div id="app"></div>'),
            'panne.example/*' => function () use (&$down) {
                return $down ? Http::response('', 500) : Http::response('');
            },
        ]);
        $make = fn ($host) => TenderSource::create(['name' => $host, 'type' => 'page', 'url' => "https://{$host}/", 'country' => 'SN']);
        Runner::read($home = $make('accueil.example'));
        $this->assertSame(['ok', 3, 'https://accueil.example/marches/appels-d-offres'], [$home->last_status, $home->last_count, $home->fresh()->found_url]);
        Runner::read($mute = $make('muet.example'));
        $this->assertSame(['blind', 0], [$mute->last_status, $mute->fails]);

        $down = true;
        $broken = $make('panne.example');
        foreach ([1, 2, 3] as $n) {
            $this->assertFalse($broken->resting());
            Runner::read($broken);
            $this->assertSame(['error', $n], [$broken->last_status, $broken->fails]);
        }
        $this->assertTrue($broken->resting());
        $this->assertNotContains($broken->id, Runner::start('search')->pending);
        $this->assertContains($broken->id, Runner::start('manual')->pending);
        Carbon::setTestNow(now()->addDay());
        $this->assertFalse($broken->resting());
        $down = false;
        Runner::read($broken);
        $this->assertSame(0, $broken->fails);
    }

    public function test_couverture_et_emetteurs(): void
    {
        $this->pages();
        Runner::all('search');
        // Chaque pays a au moins un portail, ou une explication
        $covered = TenderSource::whereNotNull('country')->pluck('country')->unique()->all();
        $this->assertSame([], array_values(array_diff(array_keys(Countries::ALL), $covered, array_keys(\App\Support\Veille\Directory::GAPS))));
        $this->assertSame([], array_values(array_intersect($covered, array_keys(\App\Support\Veille\Directory::GAPS))));
        $this->actingAs(User::where('role', 'admin')->first());
        $page = $this->get('/admin/appels-d-offres/pays')->assertOk()->assertSee('Portail national non trouvé')->assertSee('Banque mondiale');
        foreach (Countries::ALL as $c) {
            $page->assertSee($c[0]);
        }
        $csv = $this->get('/admin/appels-d-offres/pays/annuaire')->assertOk()->streamedContent();
        $this->assertStringContainsString('Mozambique', $csv);
        $this->get('/admin/appels-d-offres?vue=toutes&emetteur=collectivites')->assertSee('DISPOSITIF DE POMPAGE')->assertDontSee('SECURITE PRIVEE');
        $this->get('/admin/appels-d-offres?vue=toutes&emetteur=agences')->assertSee('SECURITE PRIVEE')->assertDontSee('DISPOSITIF DE POMPAGE')->assertDontSee('services traiteur');
        $this->get('/admin/appels-d-offres?vue=toutes&emetteur=organisations')->assertSee('services traiteur')->assertDontSee('SECURITE PRIVEE');
        $this->get('/admin/appels-d-offres?vue=toutes&emetteur=ministeres')->assertOk()->assertDontSee('SECURITE PRIVEE');
        $this->artisan('bomoko:veille-sources', ['pays' => 'CI'])->expectsOutputToContain('Aucun e-mail envoyé')->assertExitCode(0);
    }

    /** La tâche planifiée tourne à heure fixe : une recherche de quelques minutes ne doit pas faire sauter l'heure suivante. */
    public function test_rythme_horaire(): void
    {
        $this->assertSame('1', Config::get('every'));
        Carbon::setTestNow('2026-12-29 10:00:30');
        $run = TenderRun::create(['trigger' => 'search', 'pending' => []]);
        $run->update(['finished_at' => now()->addMinutes(12)]);
        Carbon::setTestNow('2026-12-29 10:30:00');
        $this->assertFalse(Runner::searchDue());
        Carbon::setTestNow('2026-12-29 11:00:05');
        $this->assertTrue(Runner::searchDue());
    }

    /** Interfaces OCDS du Rwanda et de la Tanzanie : avis ouverts seulement, pages suivies sans leur lien « suivant ». */
    public function test_donnees_ouvertes(): void
    {
        $r = fn ($n, $title, $tag, $status, $end) => ['ocid' => "ocds-{$n}", 'date' => '2026-12-28T10:00:00Z', 'tag' => [$tag], 'tender' => ['id' => "00{$n}/NC/2026/2027/12", 'title' => $title, 'description' => 'The contractor shall deliver as described in the bidding document.', 'status' => $status, 'procuringEntity' => ['name' => 'MINISTRY OF FINANCE AND ECONOMIC PLANNING (MINECOFIN)'], 'mainProcurementCategory' => 'services', 'tenderPeriod' => ['endDate' => $end]]];
        $full = array_map(fn ($n) => $r($n, "Supply of office furniture and equipment, lot number {$n}", 'tender', 'active', '2027-01-20T16:00:00Z'), range(1, 50));
        $last = [$r(51, 'Hiring a firm for media services', 'tender', 'active', '2027-01-15T16:00:00Z'), $r(52, 'Hiring a broadcaster for media services', 'contract', 'complete', '2027-01-14T16:00:00Z'), $r(53, 'Radio spots on community radios', 'tender', 'cancelled', '2027-01-13T16:00:00Z')];
        $this->pages([
            'ocds.umucyo.gov.rw/*offset=0&*' => Http::response(['releases' => $full, 'links' => ['next' => 'https://ocds.umucyo.gov.rw/lien-errone']]),
            'ocds.umucyo.gov.rw/*offset=50&*' => Http::response(['releases' => [...$last, ...array_map(fn ($n) => $r($n, "Marché clos depuis longtemps, lot numéro {$n}", 'tender', 'active', '2026-11-01T16:00:00Z'), range(54, 100))]]),
            'nest.go.tz/*' => Http::response('', 500),
        ]);
        Runner::read($rw = TenderSource::firstWhere('country', 'RW'));
        $this->assertSame(['ok', 51], [$rw->last_status, $rw->last_count]);
        Http::assertNotSent(fn ($q) => str_contains($q->url(), 'offset=100&'));            // avis clos atteints : inutile d'aller plus loin
        $t = Tender::firstWhere('title', 'Hiring a firm for media services');
        $this->assertSame(['RW', '2027-01-15', '0051/NC/2026/2027/12', 'https://www.umucyo.gov.rw/'], [$t->country, $t->deadline_at->toDateString(), $t->reference, $t->url]);
        $this->assertGreaterThanOrEqual(Config::HIGH, $t->score);
        Runner::read($tz = TenderSource::firstWhere('country', 'TZ'));
        $this->assertSame(['error', 1], [$tz->last_status, $tz->fails]);
        $b = \App\Models\TenderBuyer::sole();
        $this->assertSame(['ministeres', 51, 'RW'], [$b->kind, $b->notices, $b->country]);
        Runner::read($rw);
        $this->assertSame(51, $b->fresh()->notices);               // un avis déjà connu n'est pas recompté
    }

    public function test_mots_portugais(): void
    {
        $s = new Scorer();
        foreach (['CONTRATACAO DE AGENCIA DE COMUNICACAO', 'CAMPANHA DE COMUNICACAO SOBRE A VACINACAO', 'PRODUCAO AUDIOVISUAL DE SPOTS'] as $t) {
            $this->assertGreaterThanOrEqual(Config::HIGH, $s->rate($t, null)['score'], $t);
        }
        foreach (['TECNOLOGIAS DE INFORMACAO E COMUNICACAO', 'INSTITUTO NACIONAL DAS COMUNICACOES', 'OBRAS DE REQUALIFICACAO DO LABORATORIO'] as $t) {
            $this->assertLessThan(Config::minScore(), $s->rate($t, null)['score'], $t);
        }
    }

    public function test_annuaire_des_emetteurs(): void
    {
        $this->pages();
        Runner::all('search');
        $this->actingAs(User::where('role', 'admin')->first());
        $this->get('/admin/appels-d-offres/emetteurs')->assertOk()->assertSee('CONSEIL REGIONAL WORODOUGOU')->assertSee('Centre National de Prévention');
        $this->get('/admin/appels-d-offres/emetteurs?nature=collectivites')->assertSee('CONSEIL REGIONAL WORODOUGOU')->assertDontSee('Centre National de Prévention');
        $this->assertStringContainsString('WORODOUGOU', $this->get('/admin/appels-d-offres/emetteurs/export')->assertOk()->streamedContent());
        $this->get('/admin/appels-d-offres?vue=toutes&acheteur=CONSEIL+REGIONAL+WORODOUGOU')->assertSee('DISPOSITIF DE POMPAGE')->assertDontSee('SECURITE PRIVEE');
    }

    public function test_rappel_des_offres_retenues(): void
    {
        $this->pages();
        Mail::fake();
        Runner::all('search');
        Tender::where('title', 'like', '%Guinea Development%')->first()->update(['status' => 'kept']);
        $reminders = fn () => Mail::sent(TenderDigestMail::class, fn ($m) => $m->reminder)->count();
        Runner::remind();
        $this->assertSame(0, $reminders());
        Carbon::setTestNow('2027-01-15 08:00:00');
        Runner::remind();
        Runner::remind();
        $this->assertSame(2, $reminders());                         // deux destinataires, un seul rappel
        Mail::assertSent(TenderDigestMail::class, fn ($m) => $m->reminder && $m->heading === '1 offre retenue à rendre bientôt' && str_contains($m->render(), 'rappel du 15 janvier 2027'));
        Carbon::setTestNow('2027-01-16 08:00:00');
        Config::put(['remind' => 0]);
        Tender::query()->update(['reminded_at' => null]);
        Runner::remind();
        $this->assertSame(2, $reminders());
    }
}
