<?php

namespace App\Support\Veille;

/**
 * Annuaire des portails publics par pays, en complément de Config::SOURCES.
 * « note » dit ce qui a été constaté le 30 décembre 2026 ; l'état réel est mesuré par le radar à chaque passage.
 */
class Directory
{
    private const TIMEOUT = 'Ne répondait pas le 30 décembre 2026 : le radar réessaie tout seul.';
    private const BROWSER = 'La liste ne s\'affiche que dans un navigateur : le programme ne la voit pas.';

    public const SOURCES = [
        // Portails lus automatiquement
        ['name' => 'Bénin : portail des marchés publics', 'type' => 'rss', 'url' => 'https://api.marches-publics.bj/v2/rss', 'country' => 'BJ'],
        ['name' => 'Eswatini : ESPPRA', 'type' => 'page', 'url' => 'https://esppra.co.sz/tender.php', 'country' => 'SZ'],
        ['name' => 'Mozambique : UFSA, concursos abertos', 'type' => 'page', 'url' => 'https://www.ufsa.gov.mz/', 'country' => 'MZ'],
        ['name' => 'Zambie : e-GP (ZPPA)', 'type' => 'page', 'url' => 'https://eprocure.zppa.org.zm/epps/home.do', 'country' => 'ZM', 'link_pattern' => '/cft/prepareViewCfTWS.do'],
        ['name' => 'Ghana : GHANEPS', 'type' => 'page', 'url' => 'https://www.ghaneps.gov.gh/epps/quickSearchAction.do?searchSelect=6', 'country' => 'GH'],
        ['name' => 'Gambie : GPPA', 'type' => 'page', 'url' => 'https://www.gppa.gm/tenders', 'country' => 'GM', 'link_pattern' => '/tenders/'],
        ['name' => 'Seychelles : National Tender Board', 'type' => 'page', 'url' => 'https://www.ntb.sc/tenders', 'country' => 'SC', 'link_pattern' => '/tenders/'],
        ['name' => 'Soudan du Sud : PPDAA', 'type' => 'page', 'url' => 'https://tenderportal.ppdaa.gov.ss/current-bids', 'country' => 'SS'],
        ['name' => 'Libéria : PPCC', 'type' => 'page', 'url' => 'https://ppcc.gov.lr/', 'country' => 'LR', 'link_pattern' => '/opportunities/'],
        ['name' => 'Tchad : ARMP', 'type' => 'page', 'url' => 'https://armp-tchad.com/consultation-des-appels-d-offres', 'country' => 'TD'],
        ['name' => 'Togo : ARCOP', 'type' => 'page', 'url' => 'https://arcop.tg/appels-offres/', 'country' => 'TG', 'link_pattern' => '/appels-offres/'],
        ['name' => 'Kenya : e-GP', 'type' => 'page', 'url' => 'https://egpkenya.go.ke/tender', 'country' => 'KE'],
        ['name' => 'Zimbabwe : eGP (PRAZ)', 'type' => 'page', 'url' => 'https://egp.praz.org.zw/egp-SW5kZXhlcy9pbmRleA==', 'country' => 'ZW'],
        ['name' => 'Botswana : gouvernement, appels d\'offres', 'type' => 'page', 'url' => 'https://www.gov.bw/tenders', 'country' => 'BW', 'note' => 'Site en maintenance le 30 décembre 2026 : le radar réessaie tout seul.'],
        ['name' => 'Burundi : ARMP', 'type' => 'page', 'url' => 'https://www.armp.bi/', 'country' => 'BI', 'note' => self::TIMEOUT],
        ['name' => 'Cameroun : COLEPS', 'type' => 'page', 'url' => 'https://www.marchespublics.cm/', 'country' => 'CM', 'note' => self::TIMEOUT],
        ['name' => 'Maurice : portail des marchés publics', 'type' => 'page', 'url' => 'https://publicprocurement.govmu.org/publicprocurement', 'country' => 'MU', 'note' => self::TIMEOUT],
        ['name' => 'Namibie : e-Procurement', 'type' => 'page', 'url' => 'https://eprocurement.gov.na/', 'country' => 'NA', 'note' => self::TIMEOUT],
        ['name' => 'Niger : portail des marchés publics', 'type' => 'page', 'url' => 'https://www.marchespublics.ne/', 'country' => 'NE', 'note' => self::TIMEOUT],
        ['name' => 'Nigeria : NOCOPO (BPP)', 'type' => 'page', 'url' => 'https://nocopo.bpp.gov.ng/', 'country' => 'NG', 'note' => self::TIMEOUT],
        // À consulter soi-même
        ['name' => 'Mali : portail des marchés publics', 'type' => 'manual', 'url' => 'https://marchespublics.ml/accueil', 'country' => 'ML', 'note' => self::BROWSER],
        ['name' => 'Angola : Compras Públicas', 'type' => 'manual', 'url' => 'https://compraspublicas.minfin.gov.ao/', 'country' => 'AO', 'note' => self::BROWSER],
        ['name' => 'Rwanda : Umucyo', 'type' => 'manual', 'url' => 'https://www.umucyo.gov.rw/', 'country' => 'RW', 'note' => self::BROWSER],
        ['name' => 'Tanzanie : NeST', 'type' => 'manual', 'url' => 'https://nest.go.tz/', 'country' => 'TZ', 'note' => self::BROWSER],
        ['name' => 'Malawi : MANePS', 'type' => 'manual', 'url' => 'https://www.maneps.mw/', 'country' => 'MW', 'note' => 'Portail des achats publics indiqué par la PPDA ; lecture automatique non vérifiée.'],
        ['name' => 'Gabon : Journal des marchés publics', 'type' => 'manual', 'url' => 'https://lejmp.com/', 'country' => 'GA', 'note' => 'Avis publiés dans un journal PDF. Le site affichait aussi des articles indésirables le 30 décembre 2026.'],
        ['name' => 'Mauritanie : portail national', 'type' => 'manual', 'url' => 'https://marchespublics.gov.mr/', 'country' => 'MR', 'note' => 'Le site refuse les serveurs : à ouvrir depuis votre ordinateur.'],
        ['name' => 'Éthiopie : e-GP', 'type' => 'manual', 'url' => 'https://production.egp.gov.et/', 'country' => 'ET', 'note' => 'Adresse et lecture automatique non vérifiées.'],
        ['name' => 'Djibouti : Journal officiel', 'type' => 'manual', 'url' => 'https://www.journalofficiel.dj/', 'country' => 'DJ', 'note' => 'Publie les rapports de la Commission des marchés. Adresse du portail des marchés non confirmée.'],
        ['name' => 'Centrafrique : ministère des Finances', 'type' => 'manual', 'url' => 'https://www.finances.gouv.cf/', 'country' => 'CF', 'note' => 'Aucune liste d\'avis à jour repérée.'],
        ['name' => 'BEAC (Afrique centrale)', 'type' => 'manual', 'url' => 'https://www.beac.int/', 'country' => 'REG', 'note' => 'Avis publiés en PDF, sans liste lisible repérée.'],
        // Actualités
        ['name' => 'Presse : GDELT', 'type' => 'gdelt', 'url' => 'https://api.gdeltproject.org/api/v2/doc/doc', 'kind' => 'news'],
        ['name' => 'Burkina Faso : Quotidien des marchés publics', 'type' => 'page', 'url' => 'https://www.dgcmef.gov.bf/', 'country' => 'BF', 'link_pattern' => '/node/', 'kind' => 'news', 'note' => 'Bulletin PDF : ouvrir le numéro pour lire les avis.'],
        ['name' => 'Togo : actualités de l\'ARCOP', 'type' => 'page', 'url' => 'https://arcop.tg/actualites/', 'country' => 'TG', 'kind' => 'news'],
        ['name' => 'Malawi : actualités de la PPDA', 'type' => 'page', 'url' => 'https://www.ppda.mw/news', 'country' => 'MW', 'link_pattern' => '/newsdetail/', 'kind' => 'news'],
        ['name' => 'Soudan du Sud : actualités de la PPDAA', 'type' => 'page', 'url' => 'https://ppdaa.gov.ss/news', 'country' => 'SS', 'link_pattern' => '/news/', 'kind' => 'news'],
    ];

    /** Portails consultés à la main, remplacés par leur interface officielle de données ouvertes (OCDS). */
    public const OFFICIAL = [
        'https://www.umucyo.gov.rw/' => ['type' => 'ocds', 'url' => 'https://ocds.umucyo.gov.rw/opendata/api/v1/releases/all?limit=50&offset={offset}&date_from={start}&date_to={to}&sort_field=tender.tenderPeriod.endDate&sort_direction=desc', 'note' => null],
        'https://nest.go.tz/' => ['type' => 'ocds', 'url' => 'https://nest.go.tz/gateway/nest-data-portal-api/api/releases?cursor=0&since={from}T00:00:00Z', 'note' => 'Interface officielle en panne le 30 décembre 2026 : le radar réessaie tout seul.'],
    ];

    /** Portails classés « à la main » parce qu'ils ne répondaient pas : le radar les réessaie désormais. */
    public const RETRY = ['https://tenders.ppa.gov.gh/tenders', 'http://www.marchespublics.sn/', 'https://www.armp.mg/'];

    /** Pays sans portail national confirmé : suivis par les bailleurs, les organisations régionales et la presse. */
    public const GAPS = [
        'CV' => 'eCompras et ARAP existent, mais leurs adresses étaient injoignables le 30 décembre 2026.',
        'KM' => 'Portail national non trouvé.',
        'ER' => 'Portail national non trouvé.',
        'GW' => 'Portail national non trouvé.',
        'GQ' => 'Portail national non trouvé.',
        'LS' => 'Avis sur le site du gouvernement : adresse de la liste non confirmée.',
        'ST' => 'Avis de la COSSIL : adresse de la liste non confirmée.',
        'SO' => 'Portail national non confirmé.',
        'SD' => 'Portail national non trouvé.',
    ];
}
