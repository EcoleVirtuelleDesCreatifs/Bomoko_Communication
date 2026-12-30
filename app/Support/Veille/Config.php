<?php

namespace App\Support\Veille;

use App\Models\Setting;
use App\Support\Presence;

/** Réglages de la veille (Tableau de bord › Appels d'offres › Réglages) et valeurs de départ. */
class Config
{
    /** Nom du système, affiché dans le tableau de bord et les e-mails. */
    public const NAME = 'Radar BOMOKO';

    public const DAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

    /** Rythme de la recherche automatique, en heures. Le récapitulatif reste hebdomadaire. */
    public const EVERY = [1 => 'Chaque heure', 2 => 'Toutes les 2 heures', 3 => 'Toutes les 3 heures', 6 => 'Toutes les 6 heures', 12 => 'Deux fois par jour', 24 => 'Chaque jour', 72 => 'Tous les 3 jours', 0 => 'Seulement le jour de l\'envoi'];

    /** Note à partir de laquelle un avis est présenté comme prioritaire. */
    public const HIGH = 60;

    /** Ajouts du 30 décembre 2026 : portugais, et termes courants des portails anglophones. */
    public const KEYWORDS_MORE = <<<'TXT'
conseil en communication = 70
communication digitale = 60
supports de communication = 50
spots publicitaires = 50
media services = 60
advertising services = 60
radio spots = 50
public awareness = 50
communication materials = 50
agência de comunicação = 70
estratégia de comunicação = 70
plano de comunicação = 70
campanha de comunicação = 70
campanha de sensibilização = 60
serviços de comunicação = 60
comunicação e imagem = 60
assessoria de imprensa = 60
relações públicas = 60
identidade visual = 60
produção audiovisual = 60
produção de vídeo = 50
materiais de visibilidade = 50
design gráfico = 45
organização de eventos = 40
redes sociais = 40
publicidade = 35
sensibilização = 30
comunicação = 25
TXT;

    public const IGNORED_MORE = <<<'TXT'
tecnologias de informação e comunicação
tecnologia de informação e comunicação
tecnologias de informação e comunicações
ministério da comunicação
equipamento de comunicação
TXT;

    public const EXCLUDED_MORE = <<<'TXT'
obras
empreitada
reabilitação
viaturas
medicamentos
consultor individual
TXT;

    /** Mots qui font monter la note : « expression = points ». Le pluriel est reconnu. */
    public const KEYWORDS = <<<'TXT'
agence de communication = 70
cabinet de communication = 70
stratégie de communication = 70
plan de communication = 70
campagne de communication = 70
campagne de sensibilisation = 60
appui à la communication = 60
services de communication = 60
communication institutionnelle = 60
communication de crise = 60
communication pour le développement = 50
changement de comportement = 40
relations publiques = 60
relations presse = 60
relations médias = 50
image de marque = 50
identité visuelle = 60
charte graphique = 60
branding = 50
marketing territorial = 60
production audiovisuelle = 60
film documentaire = 50
film institutionnel = 60
community management = 60
réseaux sociaux = 40
communication = 35
sensibilisation = 30
visibilité = 30
événementiel = 35
organisation d'événements = 40
plaidoyer = 30
médias = 20
audiovisuel = 35
publicité = 25
infographie = 35
conception graphique = 45
rédaction = 15
vidéo = 25
communication strategy = 70
communication agency = 70
communications agency = 70
communication services = 60
communications services = 60
communication campaign = 70
awareness campaign = 60
media campaign = 60
public relations = 60
media relations = 50
advertising agency = 60
creative agency = 60
visual identity = 60
graphic design = 45
video production = 50
social media = 40
event management = 40
behaviour change = 40
advocacy = 25
outreach = 20
TXT . "\n" . self::KEYWORDS_MORE;

    /** Expressions trompeuses, ignorées avant la lecture. */
    public const IGNORED = <<<'TXT'
ministère de la communication
ministère de l'information et de la communication
ministry of communication
ministry of information and communication
technologies de l'information et de la communication
technologie de l'information et de la communication
information and communication technology
information and communication technologies
information and communications technology
équipements de communication
équipement de communication
matériel de communication
réseau de communication
communication equipment
communication network
voies de communication
radiocommunication
TXT . "\n" . self::IGNORED_MORE;

    /** Mots qui font baisser la note de 30 points : ce que l'agence ne fait pas. */
    public const EXCLUDED = <<<'TXT'
travaux
construction
réhabilitation
forage
véhicules
génie civil
fourniture et installation
mobilier
médicaments
consultant individuel
individual consultant
civil works
TXT . "\n" . self::EXCLUDED_MORE;

    /** Sources de départ, vérifiées le 28 décembre 2026. */
    public const SOURCES = [
        ['name' => 'Banque mondiale', 'type' => 'worldbank', 'url' => 'https://search.worldbank.org/api/v2/procnotices'],
        ['name' => 'Nations unies : PNUD', 'type' => 'undp', 'url' => 'https://procurement-notices.undp.org/'],
        ['name' => 'Union européenne (TED)', 'type' => 'ted', 'url' => 'https://api.ted.europa.eu/v3/notices/search'],
        ['name' => "Côte d'Ivoire : Direction générale des marchés publics", 'type' => 'page', 'url' => 'https://www.marchespublics.ci/appel_offre', 'country' => 'CI'],
        ['name' => 'RD Congo : ARMP, manifestations d\'intérêt', 'type' => 'page', 'url' => 'https://marche.armp-rdc.cd/categorie-poste/avis-a-manifestations-dinterets/', 'country' => 'CD', 'link_pattern' => '/poste/'],
        ['name' => 'RD Congo : ARMP, appels d\'offres', 'type' => 'page', 'url' => 'https://marche.armp-rdc.cd/categorie-poste/avis-dappels-doffre/', 'country' => 'CD', 'link_pattern' => '/poste/'],
        ['name' => 'Bénin : gouvernement, marchés publics', 'type' => 'page', 'url' => 'https://www.gouv.bj/opportunites/marches-publics/', 'country' => 'BJ', 'link_pattern' => '/opportunite/'],
        ['name' => 'Cameroun : ARMP, journal des marchés', 'type' => 'page', 'url' => 'https://www.armp.cm/', 'country' => 'CM'],
        ['name' => 'BCEAO', 'type' => 'page', 'url' => 'https://www.bceao.int/fr/appels-offres/appels-offres-marches-publics-achats', 'country' => 'REG'],
        ['name' => 'Guinée : DGCMP, marchés publics', 'type' => 'page', 'url' => 'https://dgcmp.gov.gn/appels-doffres/', 'country' => 'GN'],
        ['name' => 'LuxDev (coopération luxembourgeoise)', 'type' => 'page', 'url' => 'https://luxdev.lu/fr/marches/avis-dappels-doffres'],
        ['name' => 'COMESA (Afrique orientale et australe)', 'type' => 'page', 'url' => 'https://www.comesa.int/category/c14-tenders/open-tenders/', 'country' => 'REG'],
        ['name' => 'UEMOA', 'type' => 'page', 'url' => 'https://www.uemoa.int/appel-d-offre', 'country' => 'REG'],
        ['name' => 'CEDEAO', 'type' => 'page', 'url' => 'https://www.ecowas.int/procurement/', 'country' => 'REG', 'link_pattern' => '/nwp_events/'],
        ['name' => 'Union africaine', 'type' => 'page', 'url' => 'https://au.int/en/bids', 'country' => 'REG'],
        ['name' => 'SADC (Afrique australe)', 'type' => 'page', 'url' => 'https://www.sadc.int/procurement-opportunities', 'country' => 'REG', 'link_pattern' => '/procurement-opportunities/'],
        ['name' => 'Délégations de l\'Union européenne', 'type' => 'page', 'url' => 'https://www.eeas.europa.eu/eeas/appel-d%E2%80%99offres_fr', 'link_pattern' => '/delegations/'],
        ['name' => 'Francophonie (OIF)', 'type' => 'page', 'url' => 'https://www.francophonie.org/marches-publics', 'country' => 'REG'],
        ['name' => 'Enabel (coopération belge)', 'type' => 'page', 'url' => 'https://www.enabel.be/fr/liste-marches-publics/'],
        ['name' => 'Banque islamique de développement', 'type' => 'page', 'url' => 'https://www.isdb.org/project-procurement/fr/appels-doffres', 'link_pattern' => '/tenders/|/appels-doffres/20'],
        ['name' => 'Afrique du Sud : eTenders', 'type' => 'ocds', 'url' => 'https://ocds-api.etenders.gov.za/api/OCDSReleases?PageNumber=1&PageSize=100&dateFrom={from}&dateTo={to}', 'country' => 'ZA'],
        ['name' => 'Banque africaine de développement', 'type' => 'manual', 'url' => 'https://www.afdb.org/fr/documents/project-related-procurement/procurement-notices/invitation-for-bids', 'note' => 'Le site bloque les programmes automatiques. Inscrivez-vous à leurs alertes ou consultez la page.'],
        ['name' => 'Nations unies : portail commun (UNGM)', 'type' => 'manual', 'url' => 'https://www.ungm.org/Public/Notice', 'note' => 'UNICEF, UNESCO, UNFPA, OMS… Le site ne fournit pas de liste lisible par un programme. Cherchez « communication » et filtrez par pays.'],
        ['name' => 'BOAD', 'type' => 'manual', 'url' => 'https://www.boad.org/fr/opportunites-contact/appels-doffres/', 'country' => 'REG', 'note' => 'La liste ne s\'affiche que dans un navigateur : le programme ne la voit pas.'],
        ['name' => 'OOAS (santé, CEDEAO)', 'type' => 'manual', 'url' => 'https://tenders.wahooas.org/', 'country' => 'REG', 'note' => 'La liste ne s\'affiche que dans un navigateur : le programme ne la voit pas.'],
        ['name' => 'Communauté d\'Afrique de l\'Est (EAC)', 'type' => 'manual', 'url' => 'https://www.eac.int/opportunities/procurement-procedures', 'country' => 'REG', 'note' => 'Liste non lisible par un programme.'],
        ['name' => 'GIZ (coopération allemande)', 'type' => 'manual', 'url' => 'https://www.giz.de/en/partner/contractor', 'note' => 'Une page par pays, sans date limite affichée.'],
        ['name' => 'Sierra Leone : NPPA', 'type' => 'manual', 'url' => 'https://nppa.gov.sl/bid/', 'country' => 'SL', 'note' => 'Le site bloque les programmes automatiques.'],
        ['name' => 'Ouganda : portail e-GP', 'type' => 'manual', 'url' => 'https://egpuganda.go.ug/bid-notices', 'country' => 'UG', 'note' => 'La liste ne s\'affiche que dans un navigateur : le programme ne la voit pas.'],
        ['name' => 'Kenya : PPIP', 'type' => 'manual', 'url' => 'https://tenders.go.ke/tenders', 'country' => 'KE', 'note' => 'Le site limite les programmes automatiques.'],
        ['name' => 'Ghana : PPA', 'type' => 'manual', 'url' => 'https://tenders.ppa.gov.gh/tenders', 'country' => 'GH', 'note' => 'Portail injoignable lors de la vérification.'],
        ['name' => 'Congo : ARMP', 'type' => 'manual', 'url' => 'https://armp.cg/services-portal.php?lang=fr', 'country' => 'CG', 'note' => 'Le site bloque les programmes automatiques.'],
        ['name' => 'Sénégal : portail des marchés publics', 'type' => 'manual', 'url' => 'http://www.marchespublics.sn/', 'country' => 'SN', 'note' => 'Portail injoignable lors de la vérification. S\'il répond, choisissez la lecture « Page web », puis Essayer.'],
        ['name' => 'Madagascar : ARMP', 'type' => 'manual', 'url' => 'https://www.armp.mg/', 'country' => 'MG', 'note' => 'Portail injoignable lors de la vérification. S\'il répond, choisissez la lecture « Page web », puis Essayer.'],
        ['name' => "Côte d'Ivoire : SIGOMAP", 'type' => 'manual', 'url' => 'https://sigomap.gouv.ci/', 'country' => 'CI', 'note' => 'Compte nécessaire pour soumissionner.'],
    ];

    private const DEFAULTS = ['enabled' => '1', 'emails' => "afriquinfos.all@gmail.com\nbilebossombra@bomoko-africa.com", 'day' => '1', 'hour' => '7', 'min_score' => '30', 'countries' => '', 'keywords' => self::KEYWORDS, 'ignored' => self::IGNORED, 'excluded' => self::EXCLUDED, 'empty_mail' => '1', 'every' => '1', 'blink' => '1', 'alert' => '1', 'remind' => '1', 'remind_days' => '30,15,7,3,1', 'rhythm' => 'week', 'alert_score' => '60'];

    public static function get(string $key): string
    {
        return (string) setting('veille_' . $key, self::DEFAULTS[$key]);
    }

    public static function put(array $values): void
    {
        Setting::put(collect($values)->mapWithKeys(fn ($v, $k) => ['veille_' . $k => (string) $v])->all());
    }

    public static function enabled(): bool
    {
        return self::get('enabled') === '1';
    }

    /** Destinataires de la liste ; à défaut, l'adresse qui reçoit les demandes du site. */
    public static function emails(): array
    {
        $list = array_values(array_unique(array_filter(array_map(fn ($e) => strtolower(trim($e)), preg_split('/[\s,;]+/', self::get('emails'))), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
        return $list ?: \App\Support\AdminNotifier::recipients();
    }

    /** Codes des pays suivis ; tous par défaut. */
    public static function countries(): array
    {
        $codes = array_values(array_intersect(explode(',', self::get('countries')), array_keys(Countries::ALL)));
        return $codes ?: array_keys(Countries::ALL);
    }

    public static function follows(?string $country): bool
    {
        return $country === Countries::REGION || in_array($country, self::countries(), true);
    }

    /** Pays où BOMOKO est déjà présente (Paramètres › Pays) : léger avantage. */
    public static function home(): array
    {
        return array_values(array_filter(array_map(Countries::detect(...), Presence::countries())));
    }

    public static function minScore(): int
    {
        return max(1, min(100, (int) self::get('min_score')));
    }

    /** Note à partir de laquelle une nouvelle offre part tout de suite par e-mail. */
    public static function alertScore(): int
    {
        return max(1, min(100, (int) self::get('alert_score')));
    }

    /** Paliers de rappel, en jours avant la date limite. @return array<int, int> */
    public static function reminders(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', self::get('remind_days'))), fn ($d) => $d >= 1 && $d <= 90)));
    }

    /** @return array<string, array{0: string, 1: int}>  expression simplifiée => [expression, points] */
    public static function keywords(): array
    {
        $out = [];
        foreach (self::lines('keywords') as $line) {
            [$word, $points] = array_pad(explode('=', $line, 2), 2, '30');
            if (($k = Countries::plain($word)) !== '') {
                $out[$k] = [trim($word), max(1, min(100, (int) $points ?: 30))];
            }
        }
        return $out;
    }

    /** @return array<int, string> */
    public static function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', self::get($key)))));
    }
}
