<?php

namespace App\Support\Veille;

use App\Models\Tender;
use App\Models\TenderSource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Lit une source et rend des avis au même format :
 * title, reference, buyer, category, country (code), published, deadline (AAAA-MM-JJ), url, summary.
 */
class Collector
{
    /** Ancienneté maximale d'un avis sans date limite. */
    public const WINDOW = 45;

    /** Une actualité n'est gardée que si son titre parle de marchés publics. */
    private const NEWS = '/appels? d.offres?|march[eé]s? publics?|commande publique|manifestation d.int[eé]r[eê]t|soumission|\btenders?\b|procurement|\bbids?\b|bidding|request for proposals|expression of interest|concurso p[uú]blico|contrata[cç][aã]o p[uú]blica|licita[cç]/iu';

    /** Pays groupés par codes FIPS, attendus par GDELT. */
    private const FIPS = ['ZA' => 'SF', 'AO' => 'AO', 'BJ' => 'BN', 'BW' => 'BC', 'BF' => 'UV', 'BI' => 'BY', 'CV' => 'CV', 'CM' => 'CM', 'KM' => 'CN', 'CG' => 'CF', 'CD' => 'CG', 'CI' => 'IV', 'DJ' => 'DJ', 'ER' => 'ER', 'SZ' => 'WZ', 'ET' => 'ET', 'GA' => 'GB', 'GM' => 'GA', 'GH' => 'GH', 'GN' => 'GV', 'GW' => 'PU', 'GQ' => 'EK', 'KE' => 'KE', 'LS' => 'LT', 'LR' => 'LI',
        'MG' => 'MA', 'MW' => 'MI', 'ML' => 'ML', 'MU' => 'MP', 'MR' => 'MR', 'MZ' => 'MZ', 'NA' => 'WA', 'NE' => 'NG', 'NG' => 'NI', 'UG' => 'UG', 'CF' => 'CT', 'RW' => 'RW', 'ST' => 'TP', 'SN' => 'SG', 'SC' => 'SE', 'SL' => 'SL', 'SO' => 'SO', 'SD' => 'SU', 'SS' => 'OD', 'TZ' => 'TZ', 'TD' => 'CD', 'TG' => 'TO', 'ZM' => 'ZA', 'ZW' => 'ZI'];

    /** Annonces reconnues par la dernière lecture, avant tri : zéro signifie que la page n'a pas été comprise. */
    public static int $raw = 0;
    /** Lecture interrompue avant la fin de la liste. */
    public static bool $partial = false;
    /** Lecture courte, arrêtée aux avis déjà connus : son volume ne se compare pas aux lectures complètes. */
    public static bool $quick = false;
    /** Le site écrit lui-même qu'aucun marché n'est en cours. */
    public static bool $empty = false;
    /** Avis de suivi (plans, annulations, résultats) trouvés pendant la lecture. @var array<int, array<string, mixed>> */
    public static array $signals = [];

    private const EMPTY = '/aucun (march|avis|appel)|pas de (march|avis|appel)|pas d.(avis|appels?)|no (open |current |active )?(tenders?|bids?|procurement|opportunit)|nenhum (concurso|an[uú]ncio)/iu';

    /** @return array<int, array<string, ?string>> */
    public static function collect(TenderSource $source): array
    {
        [self::$raw, self::$partial, self::$quick, self::$empty, self::$signals] = [0, false, false, false, []];
        $raw = match ($source->type) {
            'worldbank' => self::worldBank($source->url),
            'ted' => self::ted($source->url),
            'ocds' => self::ocds($source->url),
            'undp' => self::undp(Fetcher::page($source->url), $source->url),
            'rss' => self::rss(Fetcher::page($source->url)),
            'gdelt' => self::gdelt($source->url),
            'page' => self::located($source),
            default => [],
        };
        self::$raw = count($raw);
        return self::normalize($raw, $source);
    }

    /** Lit l'adresse saisie ; si elle ne contient pas de liste d'avis, cherche la bonne page sur le même site et la retient. */
    private static function located(TenderSource $source): array
    {
        if ($source->found_url) {
            try {
                if ($items = self::pages($source, $source->found_url)) {
                    return $items;
                }
            } catch (SourceException) {
            }
            $source->found_url = null;                          // la page a bougé : repartir de l'adresse saisie
        }
        $html = null;
        $items = self::pages($source, $source->url, $html);
        $home = in_array(parse_url($source->url, PHP_URL_PATH), [null, '', '/'], true);
        if ($source->kind === 'news' || $source->link_pattern || ($items && (!$home || PageReader::convincing($items)))) {
            return $items;
        }
        foreach (PageReader::listings((string) $html, $source->url) as $url) {
            try {
                $better = self::pages($source, $url);
            } catch (SourceException) {
                continue;
            }
            if (PageReader::convincing($better)) {
                $source->found_url = mb_substr($url, 0, 500);
                return $better;
            }
        }
        return [];
    }

    /**
     * Liste d'un portail, page après page : 4 pages au moins, puis tant qu'elles contiennent des avis récents.
     * Une page suivante illisible n'empêche pas de garder les précédentes.
     * Entre deux lectures complètes (une par jour), s'arrête à la première page sans rien de nouveau.
     */
    private static function pages(TenderSource $source, string $from, ?string &$first = null): array
    {
        $html = $first = Fetcher::page($from);
        $quick = self::$quick = $source->exists && Cache::has("veille.complet.{$source->id}");
        self::$empty = self::$empty || preg_match(self::EMPTY, strip_tags($html));
        $out = $seen = [];
        $stop = microtime(true) + 35;
        $pause = Fetcher::delay($from);
        $recent = today()->subDays(10)->toDateString();
        foreach ([null, ...PageReader::next($html, $from)] as $n => $url) {
            if ($url) {
                if ($n > 25 || microtime(true) + $pause > $stop) {
                    self::$partial = true;
                    break;
                }
                if ($pause && !app()->runningUnitTests()) {
                    sleep($pause);                              // rythme demandé par le site (Crawl-delay)
                }
                try {
                    $html = Fetcher::page($url);
                } catch (SourceException) {
                    self::$partial = true;
                    break;
                }
            }
            $items = PageReader::read($html, $url ?? $from, $source->link_pattern);
            $new = array_filter($items, fn ($i) => !isset($seen[$i['title'] . $i['url']]));
            foreach ($new as $i) {
                $seen[$i['title'] . $i['url']] = true;
                if ($n && !$i['published'] && !$i['deadline'] && array_filter($out, fn ($o) => $o['deadline'])) {
                    continue;                                   // sans date et loin dans la liste : avis ancien
                }
                $out[] = ($i['url'] === $url ? ['url' => $from] : []) + $i;
            }
            if ($quick && self::known($source, $new)) {
                break;
            }
            if ($n >= 3 && !array_filter($new, fn ($i) => $i['published'] && $i['published'] >= $recent)) {
                break;
            }
        }
        if ($source->exists && $out && !$quick) {
            Cache::put("veille.complet.{$source->id}", 1, now()->addHours(20));
        }
        // Dates sans libellé : si l'une est à venir, ce sont des dates limites et les dates passées sont des avis clos
        $guess = array_filter(array_column($out, 'guess'));
        return $guess && max($guess) >= today()->toDateString() ? array_filter($out, fn ($i) => empty($i['guess']) || $i['guess'] >= today()->toDateString()) : $out;
    }

    /** Tous ces avis sont-ils déjà enregistrés pour cette source ? */
    private static function known(TenderSource $source, array $items): bool
    {
        $titles = array_unique(array_map(fn ($i) => self::title($i['title']), $items));
        return !$titles || Tender::where('tender_source_id', $source->id)->whereIn('title', $titles)->distinct()->count('title') >= count($titles);
    }

    private static function title(?string $text): string
    {
        return Str::limit(Str::squish(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5)), 900);
    }

    /** Pays, dates et textes contrôlés ; avis clos, trop anciens ou hors de la zone retirés. */
    public static function normalize(array $raw, TenderSource $source): array
    {
        $out = [];
        $news = $source->kind === 'news';
        $old = today()->subDays($news ? 30 : self::WINDOW)->toDateString();
        foreach ($raw as $r) {
            $title = self::title($r['title'] ?? '');
            $nature = $news ? null : (($r['nature'] ?? null) ?: Notice::nature($title));
            if (mb_strlen($title) < 8 || $nature === 'skip' || !preg_match('~^https?://~i', (string) ($r['url'] ?? ''))) {
                continue;
            }
            $country = $source->country === Countries::REGION ? (Countries::detect($title) ?? Countries::REGION) : ($source->country ?: (isset(Countries::ALL[$r['country'] ?? '']) ? $r['country'] : (Countries::detect($r['country'] ?? '') ?? (($r['country'] ?? null) ? null : Countries::detect($title . ' ' . ($r['summary'] ?? '')) ?? Countries::detect(str_replace(['/', '-'], ' ', (string) parse_url($r['url'], PHP_URL_PATH)))))));
            if (!$country || !Config::follows($country)) {
                continue;
            }
            [$pub, $end] = [$r['published'] ?? null, $r['deadline'] ?? null];
            if ($news) {
                [$pub, $end] = [$pub ?? Dates::parse($title), null];
                if (!$pub || $pub > today()->toDateString()) {
                    continue;                                   // une actualité sans date ne peut pas être située
                }
            }
            if ($end ? $end < today()->toDateString() : ($pub && $pub < $old)) {
                continue;
            }
            $cut = fn ($k, $n) => filled($r[$k] ?? null) ? Str::limit(Str::squish(strip_tags((string) $r[$k])), $n - 3) : null;
            $item = ['kind' => $news ? 'news' : 'notice', 'title' => $title, 'reference' => $cut('reference', 120), 'buyer' => $cut('buyer', 250), 'category' => $cut('category', 120), 'country' => $country,
                'published_at' => $pub, 'deadline_at' => $end, 'url' => mb_substr($r['url'], 0, 1000), 'summary' => $cut('summary', 900)];
            $item += ['type' => $nature === 'forecast' ? 'plan' : Notice::type($title, $item['category']), 'candidate' => Notice::candidate($title, $item['summary']), 'budget' => $r['budget'] ?? null, 'currency' => $r['currency'] ?? null, 'lots' => $r['lots'] ?? null, 'deadline_time' => $r['time'] ?? null, 'codes' => $r['codes'] ?? null];
            if ($nature) {
                self::$signals[] = ['nature' => $nature] + ($nature === 'forecast' ? ['kind' => 'forecast'] : []) + $item;
                continue;
            }
            $out[self::hash($item)] ??= $item;
        }
        return $out;
    }

    /** Un même avis publié sur deux sites a la même empreinte ; un intitulé court et banal garde celle de son adresse. */
    public static function hash(array $i): string
    {
        $t = Countries::plain($i['title']);
        return sha1((in_array($i['kind'] ?? '', ['news', 'forecast'], true) ? $i['kind'] . '|' : '') . (strlen($t) >= 60 ? $i['country'] . '|' . substr($t, 0, 220) : $i['country'] . '|' . $t . '|' . $i['reference'] . '|' . $i['url']));
    }

    private static function worldBank(string $url): array
    {
        $out = [];
        $min = today()->subDays(self::WINDOW)->toDateString();
        for ($page = 0; $page < 4; $page++) {
            $data = Fetcher::json($url . '?' . http_build_query(['format' => 'json', 'rows' => 500, 'os' => $page * 500, 'srt' => 'noticedate', 'order' => 'desc',
                'notice_type_exact' => 'Request for Expression of Interest^Invitation for Bids^Invitation for Prequalification^General Procurement Notice',
                'fl' => 'id,notice_type,noticedate,submission_deadline_date,project_ctry_name,contact_ctry_name,project_name,bid_reference_no,bid_description,contact_organization'], '', '&', PHP_QUERY_RFC3986));
            $rows = $data['procnotices'] ?? throw new SourceException('Réponse illisible : le format de cette source a peut-être changé.');
            foreach ($rows as $n) {
                $date = Dates::parse($n['noticedate'] ?? '');
                if ($date && $date < $min) {
                    return $out;
                }
                $out[] = ['title' => ($n['bid_description'] ?? '') ?: (($n['notice_type'] ?? '') === 'General Procurement Notice' ? 'Avis général : ' . ($n['project_name'] ?? '') : ''), 'reference' => $n['bid_reference_no'] ?? $n['id'], 'buyer' => $n['contact_organization'] ?? null,
                    'category' => ['Request for Expression of Interest' => "Manifestation d'intérêt", 'Invitation for Bids' => "Appel d'offres", 'Invitation for Prequalification' => 'Préqualification', 'General Procurement Notice' => 'Avis général de passation'][$n['notice_type'] ?? ''] ?? null,
                    'country' => $n['project_ctry_name'] ?? $n['contact_ctry_name'] ?? null, 'published' => $date, 'deadline' => Dates::parse($n['submission_deadline_date'] ?? ''),
                    'url' => 'https://projects.banquemondiale.org/fr/projects-operations/procurement-detail/' . $n['id'], 'summary' => isset($n['project_name']) ? 'Projet : ' . $n['project_name'] : null, 'nature' => ($n['notice_type'] ?? '') === 'General Procurement Notice' ? 'forecast' : null];
            }
            if (count($rows) < 500) {
                break;
            }
        }
        return $out;
    }

    private static function ted(string $url): array
    {
        $out = [];
        $iso = implode(' ', array_map(fn ($c) => Countries::ALL[$c][1], Config::countries()));
        for ($page = 1; $page <= 4; $page++) {
            $data = Fetcher::json($url, ['query' => "place-of-performance IN ({$iso}) AND publication-date>=" . today()->subDays(self::WINDOW)->format('Ymd') . ' SORT BY publication-date DESC',
                'fields' => ['publication-number', 'notice-title', 'buyer-name', 'place-of-performance', 'deadline', 'publication-date', 'notice-type'], 'page' => $page, 'limit' => 100, 'scope' => 'ACTIVE', 'paginationMode' => 'PAGE_NUMBER']);
            $rows = $data['notices'] ?? throw new SourceException('Réponse illisible : le format de cette source a peut-être changé.');
            foreach ($rows as $n) {
                if (preg_match('/^(can|veat|corr)/', self::first($n['notice-type'] ?? ''))) {
                    continue;                                   // attribution, rectificatif
                }
                $codes = array_filter(array_map(Countries::fromIso3(...), (array) ($n['place-of-performance'] ?? [])));
                $out[] = ['title' => self::first($n['notice-title'] ?? ''), 'reference' => $n['publication-number'] ?? null, 'buyer' => self::first($n['buyer-name'] ?? ''), 'category' => "Avis de l'Union européenne",
                    'country' => reset($codes) ?: null, 'published' => Dates::parse(self::first($n['publication-date'] ?? '')), 'deadline' => Dates::parse(self::first($n['deadline'] ?? '')),
                    'url' => 'https://ted.europa.eu/fr/notice/-/detail/' . ($n['publication-number'] ?? ''), 'summary' => null];
            }
            if (count($rows) < 100) {
                break;
            }
        }
        return $out;
    }

    /** Texte français, sinon anglais, sinon le premier disponible. */
    private static function first(mixed $v): string
    {
        while (is_array($v)) {
            $v = $v['fra'] ?? $v['eng'] ?? reset($v);
        }
        return (string) $v;
    }

    /** Sites où lire un avis quand l'interface de données ne donne pas de lien direct. */
    private const PORTALS = ['ocds.umucyo.gov.rw' => 'https://www.umucyo.gov.rw/', 'nest.go.tz' => 'https://nest.go.tz/'];

    /** Données ouvertes au format OCDS. {from} : il y a dix jours ; {start} : il y a deux mois ; {offset} : pages numérotées par le radar. */
    private static function ocds(string $url): array
    {
        $out = [];
        $at = fn (int $offset) => strtr($url, ['{from}' => today()->subDays(10)->toDateString(), '{start}' => today()->subDays(60)->toDateString(), '{to}' => today()->toDateString(), '{offset}' => $offset]);
        $next = $at(0);
        $host = parse_url($next, PHP_URL_HOST);
        $sorted = str_contains($url, 'sort_field=tender.tenderPeriod.endDate&sort_direction=desc');
        $size = preg_match('/[?&]limit=(\d+)/', $url, $m) ? (int) $m[1] : 100;
        $stop = microtime(true) + 60;
        for ($page = 0; $next && $page < 15 && microtime(true) < $stop; $page++) {
            try {
                $data = Fetcher::json($next);
                $rows = $data['releases'] ?? throw new SourceException('Réponse illisible : le format de cette source a peut-être changé.');
            } catch (SourceException $e) {
                if ($page === 0) {
                    throw $e;
                }
                self::$partial = true;
                break;                                          // garder les pages déjà lues
            }
            $end = null;
            foreach ($rows as $r) {
                $t = $r['tender'] ?? [];
                $end = Dates::parse($t['tenderPeriod']['endDate'] ?? '');
                if (!$t || in_array(strtolower((string) ($t['status'] ?? '')), ['complete', 'cancelled', 'unsuccessful', 'withdrawn', 'planning', 'planned'], true) || array_filter((array) ($r['tag'] ?? []), fn ($x) => preg_match('/^(award|contract|implementation|planning)/i', (string) $x))) {
                    continue;                                   // déjà attribué, annulé ou seulement prévu
                }
                [$title, $text] = [trim((string) ($t['title'] ?? '')), trim((string) ($t['description'] ?? ''))];
                $named = $text === '' || preg_match_all('/\p{L}{3,}/u', $title) >= 4;       // sinon « title » est une simple référence
                $out[] = ['title' => $named ? $title : $text, 'reference' => $named ? ($t['id'] ?? $r['ocid'] ?? null) : ($title ?: ($r['ocid'] ?? null)), 'buyer' => $r['buyer']['name'] ?? $t['procuringEntity']['name'] ?? null,
                    'category' => $t['procurementMethodDetails'] ?? $t['mainProcurementCategory'] ?? null, 'country' => null, 'published' => Dates::parse($r['date'] ?? ''),
                    'deadline' => $end, 'url' => collect($t['documents'] ?? [])->pluck('url')->filter()->first() ?: (self::PORTALS[$host] ?? 'https://' . $host . '/'), 'summary' => $named && $text !== $title ? $text : null,
                    'budget' => ($t['value']['amount'] ?? 0) > 0 ? (float) $t['value']['amount'] : null, 'currency' => isset($t['value']['currency']) ? substr((string) $t['value']['currency'], 0, 3) : null, 'time' => preg_match('/T(\d\d:\d\d)/', (string) ($t['tenderPeriod']['endDate'] ?? ''), $h) && $h[1] !== '00:00' ? $h[1] : null,
                    'codes' => collect($t['items'] ?? [])->map(fn ($i) => $i['classification']['id'] ?? null)->filter()->unique()->take(30)->implode(' ') ?: null,
                    'lots' => count($t['lots'] ?? []) > 1 ? array_map(fn ($l) => ['title' => Str::limit(Str::squish((string) ($l['title'] ?? $l['description'] ?? '')), 250), 'amount' => $l['value']['amount'] ?? null, 'currency' => $l['value']['currency'] ?? null], array_slice($t['lots'], 0, 40)) : null];
            }
            if (str_contains($url, '{offset}')) {
                $next = count($rows) < $size || ($sorted && (!$end || $end < today()->toDateString())) ? null : $at(($page + 1) * $size);
                continue;
            }
            $n = $data['links']['next'] ?? null;
            $next = $n && $n !== $next && parse_url($n, PHP_URL_HOST) === $host && $rows ? $n : null;
        }
        return $out;
    }

    /** Articles de presse des sept derniers jours, par groupes de pays ; GDELT demande cinq secondes entre deux appels. */
    private static function gdelt(string $url): array
    {
        $out = [];
        $error = null;
        $read = 0;
        foreach (array_chunk(array_intersect_key(self::FIPS, array_flip(Config::countries())), 8) as $n => $codes) {
            if ($n && !app()->runningUnitTests()) {
                sleep(6);
            }
            $where = implode(' OR ', array_map(fn ($c) => 'sourcecountry:' . $c, $codes));
            try {
                $data = Fetcher::json($url . '?' . http_build_query(['query' => '("appel d\'offres" OR "call for tenders" OR "tender notice") ' . (count($codes) > 1 ? "({$where})" : $where),
                    'mode' => 'artlist', 'format' => 'json', 'maxrecords' => 250, 'timespan' => '7d', 'sort' => 'datedesc'], '', '&', PHP_QUERY_RFC3986));
                $read++;
            } catch (SourceException) {
                $error = new SourceException('GDELT n\'a pas répondu ou limite les demandes : nouvel essai à la prochaine recherche.');
                continue;
            }
            foreach ($data['articles'] ?? [] as $a) {
                $title = preg_replace(["/(\\b\\p{L}{1,2}['’]) /u", '/ ([,.])/'], '$1', (string) ($a['title'] ?? ''));     // GDELT écrit « appel d' offres »
                if (!preg_match(self::NEWS, $title)) {
                    continue;
                }
                $code = Countries::detect($title);
                $out[] = ['title' => $title, 'url' => $a['url'] ?? '', 'buyer' => $a['domain'] ?? null, 'category' => 'Presse',
                    'country' => $code && $code !== Countries::REGION ? Countries::name($code) : ($a['sourcecountry'] ?? null),
                    'published' => preg_match('/^(\d{4})(\d{2})(\d{2})/', (string) ($a['seendate'] ?? ''), $m) ? "{$m[1]}-{$m[2]}-{$m[3]}" : null];
            }
        }
        return $read ? $out : throw ($error ?? new SourceException('Aucun pays suivi.'));
    }

    /** Chaque avis est un lien : « Title … Ref No … UNDP Office/Country … Process … Deadline … Posted … ». */
    public static function undp(string $html, string $url): array
    {
        $out = [];
        $doc = new \DOMDocument();
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        $x = new \DOMXPath($doc);
        foreach ($x->query('//a[contains(@href, "view_")]') as $a) {
            $text = '';
            foreach ($x->query('.//text()', $a) as $t) {
                $text .= ' ' . $t->textContent;
            }
            if (!preg_match('~Title\s+(.+?)\s+Ref\s*No\.?\s+(.+?)\s+UNDP Office/Country\s+(.+?)\s+Process\s*(.*?)\s*Deadline\s*(.*?)\s*Posted\s*(.*)$~su', Str::squish($text), $m)) {
                continue;
            }
            $out[] = ['title' => $m[1], 'reference' => $m[2], 'buyer' => 'PNUD', 'category' => preg_replace('/^[A-Z]+ - /', '', $m[4]) ?: null, 'country' => Str::afterLast($m[3], '/'),
                'published' => Dates::parse($m[6]), 'deadline' => Dates::parse($m[5]), 'url' => rtrim($url, '/') . '/' . ltrim($a->getAttribute('href'), '/'), 'summary' => null];
        }
        return $out ?: throw new SourceException('Aucun avis reconnu : la présentation du site a peut-être changé.');
    }

    private static function rss(string $xml): array
    {
        $old = libxml_use_internal_errors(true);
        $doc = simplexml_load_string(trim($xml), 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        if (!$doc) {
            throw new SourceException('Ce n\'est pas un flux RSS valide.');
        }
        $out = [];
        foreach ($doc->xpath('//*[local-name()="item" or local-name()="entry"]') as $i) {
            $text = Str::squish(html_entity_decode(strip_tags((string) ($i->description ?: $i->summary ?: $i->content)), ENT_QUOTES | ENT_HTML5));
            $time = strtotime((string) ($i->pubDate ?: $i->published ?: $i->updated ?: $i->children('http://purl.org/dc/elements/1.1/')->date));
            $title = (string) $i->title;
            if ($text !== '' && preg_match('/^\W*(avis d.)?appels? d.offres?\W*$/iu', $title)) {
                [$title, $text] = [$text, ''];                  // Bénin : l'intitulé est dans la description
            }
            // Le flux du Bénin donne une adresse sans « s » ; le portail est www.marches-publics.bj
            $link = str_replace('//www.marches-public.bj/', '//www.marches-publics.bj/', trim((string) $i->link) ?: (string) ($i->link['href'] ?? ''));
            $out[] = ['title' => $title, 'url' => $link, 'buyer' => trim((string) $i->author) ?: null, 'summary' => $text ?: null, 'published' => $time ? date('Y-m-d', $time) : null, 'deadline' => Dates::after(Dates::DEADLINE, $text)];
        }
        return $out;
    }
}
