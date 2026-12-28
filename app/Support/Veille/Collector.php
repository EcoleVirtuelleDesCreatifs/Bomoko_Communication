<?php

namespace App\Support\Veille;

use App\Models\TenderSource;
use Illuminate\Support\Str;

/**
 * Lit une source et rend des avis au même format :
 * title, reference, buyer, category, country (code), published, deadline (AAAA-MM-JJ), url, summary.
 */
class Collector
{
    /** Ancienneté maximale d'un avis sans date limite. */
    public const WINDOW = 45;

    /** Annonces qui ne sont pas des consultations ouvertes : résultats, attributions, plans et avis généraux. */
    private const NOT_OPEN = '/^\W*(r[eé]sultats?|general procurement notice|annual procurement plan|avis d.annulation)\b|\b(avis|publication|portant|d[eé]cision)\b.{0,40}\b(r[eé]sultats?|attribution|infructueu|annulation)|\battribution (provisoire|d[eé]finitive|du|des) ?(contrat|march[eé]|lot)?|\bcontract award|\b(GPN|AGPM)\b|avis g[eé]n[eé]rale? de passation|\bplan (annuel )?de passation|proc[eè]s.verbal d.ouverture/iu';

    /** @return array<int, array<string, ?string>> */
    public static function collect(TenderSource $source): array
    {
        $raw = match ($source->type) {
            'worldbank' => self::worldBank($source->url),
            'ted' => self::ted($source->url),
            'ocds' => self::ocds($source->url),
            'undp' => self::undp(Fetcher::page($source->url), $source->url),
            'rss' => self::rss(Fetcher::page($source->url)),
            'page' => self::pages($source),
            default => [],
        };
        return self::normalize($raw, $source);
    }

    /**
     * Liste d'un portail, page après page : 4 pages au moins, puis tant qu'elles contiennent des avis récents.
     * Une page suivante illisible n'empêche pas de garder les précédentes.
     */
    private static function pages(TenderSource $source): array
    {
        $html = Fetcher::page($source->url);
        $out = $seen = [];
        $stop = microtime(true) + 35;
        $pause = Fetcher::delay($source->url);
        $recent = today()->subDays(10)->toDateString();
        foreach ([null, ...PageReader::next($html, $source->url)] as $n => $url) {
            if ($url) {
                if ($n > 25 || microtime(true) + $pause > $stop) {
                    break;
                }
                if ($pause && !app()->runningUnitTests()) {
                    sleep($pause);                              // rythme demandé par le site (Crawl-delay)
                }
                try {
                    $html = Fetcher::page($url);
                } catch (SourceException) {
                    break;
                }
            }
            $items = PageReader::read($html, $url ?? $source->url, $source->link_pattern);
            $new = array_filter($items, fn ($i) => !isset($seen[$i['title'] . $i['url']]));
            foreach ($new as $i) {
                $seen[$i['title'] . $i['url']] = true;
                if ($n && !$i['published'] && !$i['deadline'] && array_filter($out, fn ($o) => $o['deadline'])) {
                    continue;                                   // sans date et loin dans la liste : avis ancien
                }
                $out[] = ($i['url'] === $url ? ['url' => $source->url] : []) + $i;
            }
            if ($n >= 3 && !array_filter($new, fn ($i) => $i['published'] && $i['published'] >= $recent)) {
                break;
            }
        }
        // Dates sans libellé : si l'une est à venir, ce sont des dates limites et les dates passées sont des avis clos
        $guess = array_filter(array_column($out, 'guess'));
        return $guess && max($guess) >= today()->toDateString() ? array_filter($out, fn ($i) => empty($i['guess']) || $i['guess'] >= today()->toDateString()) : $out;
    }

    /** Pays, dates et textes contrôlés ; avis clos, trop anciens ou hors de la zone retirés. */
    public static function normalize(array $raw, TenderSource $source): array
    {
        $out = [];
        $old = today()->subDays(self::WINDOW)->toDateString();
        foreach ($raw as $r) {
            $title = Str::limit(Str::squish(html_entity_decode(strip_tags((string) ($r['title'] ?? '')), ENT_QUOTES | ENT_HTML5)), 900);
            if (mb_strlen($title) < 8 || preg_match(self::NOT_OPEN, $title) || !preg_match('~^https?://~i', (string) ($r['url'] ?? ''))) {
                continue;
            }
            $country = $source->country === Countries::REGION ? (Countries::detect($title) ?? Countries::REGION) : ($source->country ?: (isset(Countries::ALL[$r['country'] ?? '']) ? $r['country'] : (Countries::detect($r['country'] ?? '') ?? (($r['country'] ?? null) ? null : Countries::detect($title . ' ' . ($r['summary'] ?? '')) ?? Countries::detect(str_replace(['/', '-'], ' ', (string) parse_url($r['url'], PHP_URL_PATH)))))));
            if (!$country || !Config::follows($country)) {
                continue;
            }
            [$pub, $end] = [$r['published'] ?? null, $r['deadline'] ?? null];
            if ($end ? $end < today()->toDateString() : ($pub && $pub < $old)) {
                continue;
            }
            $cut = fn ($k, $n) => filled($r[$k] ?? null) ? Str::limit(Str::squish(strip_tags((string) $r[$k])), $n - 3) : null;
            $item = ['title' => $title, 'reference' => $cut('reference', 120), 'buyer' => $cut('buyer', 250), 'category' => $cut('category', 120), 'country' => $country,
                'published_at' => $pub, 'deadline_at' => $end, 'url' => mb_substr($r['url'], 0, 1000), 'summary' => $cut('summary', 900)];
            $out[self::hash($item)] ??= $item;
        }
        return $out;
    }

    /** Un même avis publié sur deux sites a la même empreinte ; un intitulé court et banal garde celle de son adresse. */
    public static function hash(array $i): string
    {
        $t = Countries::plain($i['title']);
        return sha1(strlen($t) >= 60 ? $i['country'] . '|' . substr($t, 0, 220) : $i['country'] . '|' . $t . '|' . $i['reference'] . '|' . $i['url']);
    }

    private static function worldBank(string $url): array
    {
        $out = [];
        $min = today()->subDays(self::WINDOW)->toDateString();
        for ($page = 0; $page < 4; $page++) {
            $data = Fetcher::json($url . '?' . http_build_query(['format' => 'json', 'rows' => 500, 'os' => $page * 500, 'srt' => 'noticedate', 'order' => 'desc',
                'notice_type_exact' => 'Request for Expression of Interest^Invitation for Bids^Invitation for Prequalification',
                'fl' => 'id,notice_type,noticedate,submission_deadline_date,project_ctry_name,contact_ctry_name,project_name,bid_reference_no,bid_description,contact_organization'], '', '&', PHP_QUERY_RFC3986));
            $rows = $data['procnotices'] ?? throw new SourceException('Réponse illisible : le format de cette source a peut-être changé.');
            foreach ($rows as $n) {
                $date = Dates::parse($n['noticedate'] ?? '');
                if ($date && $date < $min) {
                    return $out;
                }
                $out[] = ['title' => $n['bid_description'] ?? '', 'reference' => $n['bid_reference_no'] ?? $n['id'], 'buyer' => $n['contact_organization'] ?? null,
                    'category' => ['Request for Expression of Interest' => "Manifestation d'intérêt", 'Invitation for Bids' => "Appel d'offres", 'Invitation for Prequalification' => 'Préqualification'][$n['notice_type'] ?? ''] ?? null,
                    'country' => $n['project_ctry_name'] ?? $n['contact_ctry_name'] ?? null, 'published' => $date, 'deadline' => Dates::parse($n['submission_deadline_date'] ?? ''),
                    'url' => 'https://projects.banquemondiale.org/fr/projects-operations/procurement-detail/' . $n['id'], 'summary' => isset($n['project_name']) ? 'Projet : ' . $n['project_name'] : null];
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

    private static function ocds(string $url): array
    {
        $out = [];
        $next = strtr($url, ['{from}' => today()->subDays(10)->toDateString(), '{to}' => today()->toDateString()]);
        $host = parse_url($next, PHP_URL_HOST);
        $stop = microtime(true) + 60;
        for ($page = 0; $next && $page < 15 && microtime(true) < $stop; $page++) {
            $data = Fetcher::json($next);
            foreach ($data['releases'] ?? throw new SourceException('Réponse illisible : le format de cette source a peut-être changé.') as $r) {
                $t = $r['tender'] ?? [];
                $doc = collect($t['documents'] ?? [])->pluck('url')->filter()->first();
                $out[] = ['title' => ($t['description'] ?? '') ?: ($t['title'] ?? ''), 'reference' => $t['title'] ?? $r['ocid'] ?? null, 'buyer' => $r['buyer']['name'] ?? $t['procuringEntity']['name'] ?? null,
                    'category' => $t['procurementMethodDetails'] ?? $t['mainProcurementCategory'] ?? null, 'country' => null, 'published' => Dates::parse($r['date'] ?? ''),
                    'deadline' => Dates::parse($t['tenderPeriod']['endDate'] ?? ''), 'url' => $doc ?: 'https://' . $host . '/', 'summary' => null];
            }
            $n = $data['links']['next'] ?? null;
            $next = $n && $n !== $next && parse_url($n, PHP_URL_HOST) === $host && ($data['releases'] ?? []) ? $n : null;
        }
        return $out;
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
            $out[] = ['title' => (string) $i->title, 'url' => trim((string) $i->link) ?: (string) ($i->link['href'] ?? ''), 'summary' => $text ?: null, 'published' => $time ? date('Y-m-d', $time) : null, 'deadline' => Dates::after(Dates::DEADLINE, $text)];
        }
        return $out;
    }
}
