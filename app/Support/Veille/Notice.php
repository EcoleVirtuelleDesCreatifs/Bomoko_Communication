<?php

namespace App\Support\Veille;

/** Nature d'un avis : procédure, avis de suivi ou besoin à venir, et type de candidat attendu. */
class Notice
{
    public const TYPES = ['ao' => "Appel d'offres", 'ami' => "Manifestation d'intérêt", 'rfp' => 'Demande de propositions', 'rfq' => 'Demande de cotation', 'prequal' => 'Préqualification', 'framework' => 'Accord-cadre', 'roster' => 'Répertoire de fournisseurs',
        'grant' => 'Appel à projets ou subvention', 'plan' => 'Plan ou avis général', 'other' => 'Avis'];

    public const OFFICIAL = ['forecast' => ['Prévisionnel', 'draft'], 'open' => ['Ouvert', 'done'], 'unknown' => ['Échéance à vérifier', 'scheduled'], 'closed' => ['Clôturé', 'draft'], 'suspended' => ['Suspendu', 'scheduled'], 'cancelled' => ['Annulé', 'new'], 'awarded' => ['Attribué', 'draft'], 'relaunched' => ['Relancé', 'done']];

    private const PATTERNS = [
        'grant' => '/appel [aà] projets?|call for proposals.{0,30}grant|\bsubventions?\b|\bgrants?\b/iu',
        'roster' => '/r[eé]pertoire (de|des) (fournisseurs|prestataires)|liste (restreinte )?(de|des) fournisseurs|agr[eé]ment (de|des) fournisseurs|supplier (registration|database)|vendor roster|registration of suppliers|cadastro de fornecedores/iu',
        'prequal' => '/pr[eé][ -]?qualification|pr[eé][ -]?s[eé]lection/iu',
        'framework' => '/accords?[ -]cadres?|contrats?[ -]cadres?|framework (agreement|contract)|long[ -]term agreement|\bLTA\b|acordo[ -]quadro/iu',
        'ami' => '/manifestations? d.int[eé]r[eê]t|expressions? of interest|\b(AMI|EOI|REOI|ASMI)\b|manifesta[cç][aã]o de interesse/iu',
        'rfp' => '/demandes? de propositions?|requests? for proposals?|\b(RFP|DP)\b|pedido de propostas/iu',
        'rfq' => '/demandes? de (cotations?|prix|renseignements? et de prix)|requests? for quotations?|\b(RFQ|DRP|DC)\b|consultation de fournisseurs|pedido de cota[cç]/iu',
        'ao' => '/appels? d.offres?|invitations? (to|for) (bid|tender)|\b(ITB|IFB|AAO|AOO|AON|AOI|DAO)\b|\b(tender|bids?)\b|concurso|licita[cç]/iu',
    ];

    /** Avis de suivi ou prévisionnels, qui ne sont pas des consultations ouvertes. */
    private const NATURES = [
        'cancel' => '/\b(avis|d[eé]cision|communiqu[eé])\b.{0,40}\b(annulation|infructueu)|\bavis d.annulation|\b(cancellation|cancelled|canceled) (of|tender|notice)|cancellation notice|\banulamento\b/iu',
        'forecast' => '/^\W*(general procurement notice|annual procurement plan|procurement plan)\b|\b(GPN|AGPM)\b|avis g[eé]n[eé]rale? de passation|\bplan (annuel |pr[eé]visionnel )?de passation|early procurement notice|prior information notice|plano (anual )?de (contrata[cç]|aquisi[cç])/iu',
        'award' => '/^\W*r[eé]sultats?\b|\b(avis|publication|portant|d[eé]cision)\b.{0,40}\b(r[eé]sultats?|attribution)|\battribution (provisoire|d[eé]finitive|du|des) ?(contrat|march[eé]|lot)?|\bcontract award|\b(notice of award|intention to award|awarded (tenders?|contracts?)|adjudica[cç][aã]o)\b/iu',
        'skip' => '/proc[eè]s.verbal d.ouverture/iu',
    ];

    private const CHANGE = '/\b(rectificati(f|ve)|additif|addendum|corrigendum|avenant [aà] l.avis|prorogation|prolongation|report (de la )?(date|d[eé]lai)|extension of (the )?(deadline|closing|submission)|deadline extension|errata|rectifica[cç][aã]o|prorroga[cç][aã]o)\b/iu';

    private const INDIVIDUAL = '/consultante?s? (individuel|ind[eé]pendant)|individual consultan|consultor(es)? individua|\bfreelance\b|\bIndividual Contractor\b/iu';

    public static function nature(string $title): ?string
    {
        foreach (self::NATURES as $k => $re) {
            if (preg_match($re, $title)) {
                return $k;
            }
        }
        return null;
    }

    public static function type(string $title, ?string $category = null): string
    {
        foreach ([(string) $category, $title] as $text) {
            foreach (self::PATTERNS as $k => $re) {
                if ($text !== '' && preg_match($re, $text)) {
                    return $k;
                }
            }
        }
        return 'other';
    }

    public static function isChange(string $title): bool
    {
        return (bool) preg_match(self::CHANGE, $title);
    }

    /** individual : réservé aux personnes ; sinon inconnu, rien n'est supposé. */
    public static function candidate(string $title, ?string $details = null): ?string
    {
        return preg_match(self::INDIVIDUAL, $title . ' ' . $details) ? 'individual' : null;
    }
}
