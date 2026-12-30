<?php

namespace App\Support\Veille;

/**
 * Repère les avis dans une page web, sans réglage propre au site :
 *   1. tableaux dont les colonnes sont reconnues (objet, autorité, date limite…) ;
 *   2. blocs répétés contenant « date limite » ou « date de clôture » ;
 *   3. liens dont l'adresse suit le même modèle ;
 *   4. cartes répétées : un titre, une date et un lien.
 */
class PageReader
{
    private const COLUMNS = [
        'deadline' => '/limite|cl[oô]ture|expir|deadline|closing|remise|d[eé]p[oô]t|abertura|encerr|validade/iu',
        'published' => '/publi|posted|mise en ligne|date d.?ajout|lancement|lan.{1,3}amento|date du dossier/iu',
        'buyer' => '/autorit|ma[iî]tre|acheteur|entreprise|entit|organi[sz]|minist|structure|buyer|agency|client|ugea|entidade|procuring/iu',
        'country' => '/pays|country/iu',
        'title' => '/objet|objec?to\b|subject|intitul|titre|title|d[eé]signation|description|libell/iu',
        'category' => '/type|cat[eé]gorie|nature|category/iu',
        'reference' => '/num[eé]ro|number|n[°ºo]\b|r[eé]f|^concurso$/iu',
    ];
    private const NOISE = '/^(accueil|contact|lire (la suite|plus)|en savoir plus|voir (plus|tout|d[eé]tails?)|t[eé]l[eé]charger|consulter|suivant|pr[eé]c[eé]dent|read more|next|previous|home|imprimer|aper[cç]u|ver detalhes|view (details?|tender|more)|download)\b/iu';
    /** Un titre qui n'est que le nom d'un organisme. */
    private const BODY = '/\b(council|authority|agency|minist\w+|corporation|commission|institutions?|enterprise|university|board|company|department|hospital|limited)\b|\([A-Z]{2,}\)$/iu';
    private const TENDER = '/appel|offre|avis|march[eé]|s[eé]lection|recrutement|consultan|fourniture|travaux|acquisition|tender|bid|procurement|proposal|suppl|services|construction|provision/iu';
    /** Mentions affichées à côté d'un avis auquel on ne peut plus, ou pas encore, répondre. */
    private const OVER = '/\b(clos|cl[oô]tur[eé]e?s?|ferm[eé]e?|closed|r[eé]sultats?|contract award|awarded|cancell?ed|attribution|annul[eé]e?|annulation|pr[eé]vision|plan de passation|general procurement notice)\b(?!\s*(le|:))/iu';

    private \DOMXPath $x;

    private function __construct(private \DOMDocument $doc, private string $url, private ?string $pattern)
    {
        $this->x = new \DOMXPath($doc);
    }

    /** @return array<int, array<string, ?string>> */
    public static function read(string $html, string $url, ?string $pattern = null): array
    {
        if (trim($html) === '') {
            return [];
        }
        $charset = preg_match('~<meta[^>]+charset=["\']?([\w-]+)~i', substr($html, 0, 5000), $m) ? $m[1] : 'UTF-8';
        if (strcasecmp($charset, 'utf-8') !== 0 && !mb_check_encoding($html, 'UTF-8')) {
            $html = @mb_convert_encoding($html, 'UTF-8', in_array(strtolower($charset), ['iso-8859-1', 'latin1'], true) ? 'Windows-1252' : $charset) ?: $html;
        }
        $doc = new \DOMDocument();
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        $me = new self($doc, $url, $pattern ?: null);
        foreach (iterator_to_array($me->x->query('//script|//style|//noscript|//template|//svg|//nav|//footer|//aside|//select|//form[not(.//table)]')) as $n) {
            $n->parentNode?->removeChild($n);
        }
        $best = [];
        foreach ([$me->tables(...), $me->labelled(...), $me->links(...), $me->cards(...)] as $method) {
            $items = $method();
            $rank = fn ($list) => [$list && count(array_filter($list, fn ($i) => $i['deadline'])) * 2 >= count($list) ? 1 : 0, count($list)];
            if ($rank($items) > $rank($best)) {                 // une liste avec des dates limites l'emporte sur de simples liens
                $best = $items;
            }
            if (count($best) >= 3) {
                break;
            }
        }
        return array_values($best);
    }

    /** Adresses des pages suivantes de la liste (?page=2, /page/2…), dans l'ordre. */
    public static function next(string $html, string $url): array
    {
        $doc = new \DOMDocument();
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . ($html ?: '<p></p>'), LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        $me = new self($doc, $url, null);
        $base = fn ($u) => strtolower((string) parse_url($u, PHP_URL_HOST)) . rtrim(preg_replace('~/page/\d+/?$~', '', (string) parse_url($u, PHP_URL_PATH)), '/');
        $pages = [];
        foreach ($me->x->query('//a[@href]') as $a) {
            $u = $me->absolute($a->getAttribute('href'));
            if ($u && $base($u) === $base($url) && preg_match('~(?:[?&](?:page|paged)=|/page/)(\d{1,4})(?=[/?&#]|$)~i', $u, $m)) {
                $pages[(int) $m[1]] ??= $u;
            }
        }
        if (!$pages) {
            return [];
        }
        ksort($pages);
        $here = preg_match('~(?:[?&](?:page|paged)=|/page/)(\d{1,4})(?=[/?&#]|$)~i', $url, $m) ? (int) $m[1] : (isset($pages[0]) ? 0 : 1);
        $last = max(array_keys($pages));
        $model = $pages[$last];                                 // les numéros masqués (« … ») suivent le même modèle
        $out = [];
        for ($n = $here + 1; $n <= min($last, $here + 30); $n++) {
            $out[] = $pages[$n] ?? preg_replace('~((?:[?&](?:page|paged)=|/page/))\d{1,4}~i', '${1}' . $n, $model, 1);
        }
        return $out;
    }

    /** Liens d'une page d'accueil qui mènent sans doute à la liste des avis, les plus probables d'abord. */
    public static function listings(string $html, string $url): array
    {
        $doc = new \DOMDocument();
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . ($html ?: '<p></p>'), LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        $me = new self($doc, $url, null);
        $site = fn ($u) => preg_replace('~^www\.~', '', strtolower((string) parse_url($u, PHP_URL_HOST)));
        $found = [];
        foreach ($me->x->query('//a[@href]') as $a) {
            $u = preg_replace('~#.*$~', '', (string) $me->absolute($a->getAttribute('href')));
            $text = Countries::plain($me->text($a)) . ' ' . Countries::plain((string) parse_url($u, PHP_URL_PATH));
            if ($u === '' || rtrim($u, '/') === rtrim($url, '/') || $site($u) !== $site($url) || preg_match('~\.(pdf|docx?|xlsx?|zip)$~i', $u) || preg_match('/\b(attribution|resultats?|award\w*|plans?|archives?|clos|closed|login|inscription|registration)\b/', $text)) {
                continue;
            }
            $score = match (true) {
                (bool) preg_match('/appels? d ?offres?|avis d appel|(open|current|active|latest) (tenders?|bids?)|tender notices?|concursos abertos|appels? a (la )?concurrence/', $text) => 3,
                (bool) preg_match('/\b(tenders?|bids?|bid notices?|concursos|anuncios|manifestations? d interet|opportunit\w+)\b/', $text) => 2,
                (bool) preg_match('/\b(marches publics|procurement|avis)\b/', $text) => 1,
                default => 0,
            };
            if ($score) {
                $found[$u] = max($found[$u] ?? 0, $score);
            }
        }
        arsort($found);
        return array_slice(array_keys($found), 0, 3);
    }

    /** Une liste d'avis, et non les actualités d'une page d'accueil : dates limites ou intitulés de marchés. */
    public static function convincing(array $items): bool
    {
        return $items && count(array_filter($items, fn ($i) => $i['deadline'] || preg_match(self::TENDER, $i['title']))) * 2 >= count($items);
    }

    private function tables(): array
    {
        $out = [];
        foreach ($this->x->query('//table[not(.//table)]') as $table) {
            $map = null;
            foreach ($this->x->query('.//tr', $table) as $tr) {
                $cells = iterator_to_array($this->x->query('./th|./td', $tr));
                if ($map === null) {
                    $map = $this->columns(array_map($this->text(...), $cells));
                    if (!isset($map['title']) || count($map) < 2) {
                        break;                                  // tableau de mise en page, ou sans en-tête lisible
                    }
                    continue;
                }
                $get = fn ($k) => isset($map[$k], $cells[$map[$k]]) ? $this->text($cells[$map[$k]]) : null;
                $title = (string) $get('title');
                if (mb_strlen($title) < 12) {
                    continue;
                }
                $limits = Dates::all((string) $get('deadline'));                 // « 2026-07-30 - 2026-08-13 » : ouverture, puis clôture
                $out[] = ['title' => $title, 'reference' => $get('reference'), 'buyer' => $get('buyer'), 'category' => $get('category'), 'country' => $get('country'),
                    'published' => Dates::parse($get('published')) ?? (count($limits) > 1 ? min($limits) : null), 'deadline' => $limits ? max($limits) : Dates::parse($get('deadline')), 'url' => $this->link($tr), 'summary' => null];
            }
        }
        return $out;
    }

    /** @return array<string, int> */
    private function columns(array $headers): array
    {
        $map = [];
        foreach (self::COLUMNS as $key => $re) {
            foreach ($headers as $i => $h) {
                if (!in_array($i, $map, true) && preg_match($re, $h)) {
                    $map[$key] = $i;
                    break;
                }
            }
        }
        if (!isset($map['title'])) {                            // à défaut : colonne « Avis » ou « Marché »
            foreach ($headers as $i => $h) {
                if (!in_array($i, $map, true) && preg_match('/\b(avis|march[eé]|appel|tender|notice)\b/iu', $h)) {
                    $map['title'] = $i;
                    break;
                }
            }
        }
        return $map;
    }

    /** Blocs « titre + date limite », avec ou sans lien. */
    private function labelled(): array
    {
        $out = [];
        $seen = new \SplObjectStorage();
        foreach ($this->x->query('//text()[normalize-space()]') as $node) {
            if (!preg_match('~\b' . Dates::DEADLINE . '~iu', $node->textContent)) {
                continue;
            }
            // Remonter jusqu'au bloc qui contient aussi la date et un intitulé, sans englober l'avis suivant
            for ($el = $node->parentNode, $i = 0; $el instanceof \DOMElement && $i < 7 && !in_array($el->nodeName, ['body', 'main', 'html'], true); $el = $el->parentNode, $i++) {
                $text = $this->text($el);
                if (preg_match_all('~\b' . Dates::DEADLINE . '~iu', $text) > 2 || mb_strlen($text) > 2500) {
                    break;
                }
                $title = $this->title($el);
                $deadline = $this->dated(Dates::DEADLINE, $text, $title);
                if ($title && ($deadline || $this->dated(Dates::PUBLISHED, $text, $title))) {
                    // Lien placé juste à côté du bloc : l'inclure, sans englober l'avis suivant
                    $n = preg_match_all('~\b' . Dates::DEADLINE . '~iu', $text);
                    for ($up = $el->parentNode, $j = 0; $j < 3 && $this->link($el) === $this->url && $up instanceof \DOMElement && !in_array($up->nodeName, ['body', 'main', 'html'], true); $up = $up->parentNode, $j++) {
                        if (preg_match_all('~\b' . Dates::DEADLINE . '~iu', $this->text($up)) > $n) {
                            break;
                        }
                        if ($this->link($up) !== $this->url) {
                            [$el, $text] = [$up, $this->text($up)];
                            break;
                        }
                    }
                    if (!$seen->contains($el)) {
                        $seen->attach($el);
                        $out[$title . $deadline] ??= $this->item($el, $title, $text, $deadline) ?? false;
                    }
                    break;
                }
            }
        }
        return array_values(array_filter($out));
    }

    /** Liens au même modèle d'adresse : /poste/…, /opportunite/123/… */
    private function links(): array
    {
        $groups = [];
        foreach ($this->x->query('//a[@href]') as $a) {
            $url = $this->absolute($a->getAttribute('href'));
            $title = $this->heading($a) ?? $this->text($a);
            if (!$url || mb_strlen($title) < 25 || preg_match(self::NOISE, $title)) {
                continue;
            }
            $path = (string) parse_url($url, PHP_URL_PATH);
            if ($this->pattern) {
                if (!$this->matches($url)) {
                    continue;
                }
                $key = '*';
            } else {
                if (parse_url($url, PHP_URL_HOST) !== parse_url($this->url, PHP_URL_HOST)) {
                    continue;
                }
                $key = implode('/', array_slice(explode('/', trim($path, '/')), 0, max(1, substr_count(trim($path, '/'), '/')))) . (str_contains($url, '?') ? '?' : '');
            }
            $box = $this->box($a, $url);
            $text = $this->text($box);
            $groups[$key][$url] ??= $this->item($box, mb_substr($title, 0, 900), $text, Dates::after(Dates::DEADLINE, $text), $url) ?? false;
        }
        $groups = array_map(array_filter(...), $groups);
        // Le groupe le plus fourni, à condition que ses intitulés ou ses dates ressemblent à des avis
        $groups = array_filter($groups, function ($g) {
            $hits = array_filter($g, fn ($i) => $i['deadline'] || $i['published'] || preg_match('/appel|offre|avis|march[eé]|recrutement|s[eé]lection|consultan|fourniture|travaux|manifestation|tender|bid|procurement|proposal|request|supply|services/iu', $i['title']));
            return $this->pattern || (count($g) >= 3 && count($hits) >= count($g) / 2);
        });
        usort($groups, fn ($a, $b) => count($b) <=> count($a));
        return array_values($groups[0] ?? []);
    }

    /** Cartes répétées : un intitulé en titre, un lien, des dates sans libellé. */
    private function cards(): array
    {
        $out = [];
        foreach ($this->x->query('//h2|//h3|//h4|//h5') as $h) {
            $title = $this->text($h);
            if (mb_strlen($title) < 25) {
                continue;
            }
            $box = null;
            for ($p = $h->parentNode, $i = 0; $p instanceof \DOMElement && $i < 6 && !in_array($p->nodeName, ['body', 'main', 'html'], true); $p = $p->parentNode, $i++) {
                if ($this->x->query('.//h1|.//h2|.//h3|.//h4|.//h5', $p)->length > 1) {
                    break;
                }
                $box = $p;
            }
            if ($box && Dates::all(str_replace($title, ' ', $text = $this->text($box))) && ($url = $this->link($box)) !== $this->url && (!$this->pattern || $this->matches($url))) {
                $out[$url] ??= $this->item($box, $title, $text, Dates::after(Dates::DEADLINE, $text), $url) ?? false;
            }
        }
        return array_values(array_filter($out));
    }

    /** Date annoncée à côté de l'intitulé, sinon dans l'intitulé lui-même. */
    private function dated(string $label, string $text, ?string $title): ?string
    {
        return ($title ? Dates::after($label, str_replace($title, ' ', $text)) : null) ?? Dates::after($label, $text);
    }

    /** Avis mis en forme ; rien s'il est affiché comme clos, attribué ou seulement prévu. */
    private function item(\DOMElement $el, string $title, string $text, ?string $deadline, ?string $url = null): ?array
    {
        $rest = trim(str_replace($title, ' ', $text));
        if (mb_strlen($rest) < 200 && preg_match(self::OVER, $rest)) {
            return null;
        }
        $guess = null;
        $published = $this->dated(Dates::PUBLISHED, $text, $title);
        if (!$deadline && !$published && ($dates = Dates::all($rest))) {        // « 21/12/2026 – 26/01/2027 », ou une date seule
            $guess = count($dates) === 1 ? $dates[0] : null;
            [$published, $deadline] = count($dates) > 1 ? [min($dates), max($dates)] : ($dates[0] >= today()->toDateString() ? [null, $dates[0]] : [$dates[0], null]);
        }
        $country = preg_match('~\b(?:pays|country)\s*:?\s*(.{3,40})~iu', $text, $m) ? $m[1] : (mb_strlen($rest) < 160 && Countries::detect($rest) ? $rest : null);
        $buyer = preg_match('~(?:PO/CA|MO/AC|autorit[eé] contractante|ma[iî]tre d.ouvrage|acheteur)\s*:\s*(.{2,90}?)(?=\s+[\p{L}\'’ ]{3,25}:)~iu', $rest, $m) ? $m[1] : null;
        if (preg_match('~^(\d{1,2}\s+\p{L}{3,9}\.?\s+\d{2,4})\s+(.{8,})$~su', $title, $m) && ($d = Dates::parse($m[1]))) {      // « 29 Dec 26 Tender for… »
            [$title, $published] = [$m[2], $published ?? $d];
        }
        // Certaines listes mettent dates et référence dans le même lien que l'intitulé
        $date = '\d{1,2}(?:er)?[\s/.-]+[\p{L}\d]+\.?[\s/.-]+20\d{2}';
        $reference = null;
        for ($i = 0; $i < 4; $i++) {
            $short = preg_replace('~^\s*(?:' . Dates::PUBLISHED . '|' . Dates::DEADLINE . ')\s*:?\s*(?:le\s+)?' . $date . '\s*~iu', '', $title);
            if ($short !== $title && preg_match('~^([A-Z][\w.-]*(?:/[\w.-]+)+)\s+(.*)$~su', $short, $m)) {
                [$reference, $short] = [$m[1], $m[2]];
            }
            if ($short === $title) {
                break;
            }
            $title = $short;
        }
        return ['title' => $title, 'reference' => $reference ?? (preg_match('~^([A-Z]{2,}[\w/.-]*\d[\w/.-]*)\s+[–-]\s~u', $title, $m) ? $m[1] : null), 'buyer' => $buyer, 'category' => null, 'country' => $country,
            'guess' => $guess, 'published' => $published, 'deadline' => $deadline, 'url' => $url ?? $this->link($el), 'summary' => mb_strlen($text) > mb_strlen($title) + 40 ? mb_substr($text, 0, 700) : null];
    }

    /** Intitulé d'un bloc : titre, puis lien, puis première longue ligne. */
    private function title(\DOMElement $el): ?string
    {
        $heading = $this->heading($el);
        if ($heading && preg_match(self::BODY, $heading) && !preg_match('/tender|suppl|provision|construction|services? (for|of)|procurement/iu', $heading) && ($before = $this->before($el)) !== null) {
            return $before;                                     // l'intitulé précède le nom de l'organisme
        }
        $candidates = [$heading];
        foreach ($this->x->query('.//a|.//p|.//strong|.//span|.//div[not(*)]|.//li|.//td', $el) as $n) {
            $before = $this->x->query('preceding::text()[normalize-space()][1]', $n)->item(0);
            if (!$before || !str_ends_with(rtrim($before->textContent), ':') || !str_starts_with($before->getNodePath(), $el->getNodePath() . '/')) {     // « Type : Appel d'offres national » n'est pas un intitulé
                $candidates[] = $this->text($n);
            }
        }
        foreach ($candidates as $t) {
            if ($t !== null && mb_strlen($t) >= 20 && mb_strlen($t) <= 1500 && !preg_match('~^\W*' . Dates::DEADLINE . '|^\W*(pays|country)\b~iu', $t) && !preg_match(self::NOISE, $t)) {
                return $t;
            }
        }
        // Bloc sans balise : une ligne par information (« CONCURSO PUBLICO: réf. », objet, organisme, « VALIDADE: date »)
        foreach (preg_match('~^[^:]{3,45}: ~u', $this->text($el)) ? $this->x->query('.//text()[normalize-space()]', $el) : [] as $n) {
            $t = trim(preg_replace('/\s+/u', ' ', $n->textContent));
            $before = $this->x->query('preceding::text()[normalize-space()][1]', $n)->item(0);
            if (mb_strlen($t) >= 15 && mb_strlen($t) <= 1500 && preg_match_all('/\p{L}{4,}/u', $t) >= 2 && !str_ends_with(rtrim((string) $before?->textContent), ':') && !preg_match('~^[^:]{3,45}:~u', $t) && !preg_match('~\b' . Dates::DEADLINE . '~iu', $t) && !preg_match(self::NOISE, $t)) {
                return $t;
            }
        }
        return null;
    }

    /** Dernier texte placé avant le titre du bloc. */
    private function before(\DOMElement $el): ?string
    {
        $h = $this->x->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6', $el)->item(0);
        foreach (array_reverse(iterator_to_array($this->x->query('preceding::text()[normalize-space()][position() <= 3]', $h))) as $n) {
            $t = trim(preg_replace('/\s+/u', ' ', $n->textContent));
            if (str_starts_with($n->getNodePath(), $el->getNodePath() . '/') && mb_strlen($t) >= 12 && !preg_match(self::NOISE, $t)) {
                return $t;
            }
        }
        return null;
    }

    private function heading(\DOMElement $el): ?string
    {
        $h = $this->x->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6', $el);
        return $h->length === 1 && mb_strlen($t = $this->text($h->item(0))) >= 15 ? $t : null;
    }

    /** Plus grand bloc autour d'un lien qui ne contient aucun autre avis. */
    private function box(\DOMElement $a, string $url): \DOMElement
    {
        $box = $a;
        for ($p = $a->parentNode, $i = 0; $p instanceof \DOMElement && $i < 6 && !in_array($p->nodeName, ['body', 'main', 'html'], true); $p = $p->parentNode, $i++) {
            foreach ($this->x->query('.//a[@href]', $p) as $other) {
                if ($this->absolute($other->getAttribute('href')) !== $url && mb_strlen($this->text($other)) >= 25) {
                    return $box;
                }
            }
            $box = $p;
        }
        return $box;
    }

    /** Adresse de l'avis dans un bloc ; sinon, celle de la page. */
    private function link(\DOMElement $el): string
    {
        foreach ([$el, ...iterator_to_array($this->x->query('ancestor::a[1]', $el)), ...iterator_to_array($this->x->query('.//*[@href or @data-href or @data-url or @onclick]', $el))] as $n) {
            foreach (['href', 'data-href', 'data-url'] as $k) {
                if ($n->getAttribute($k) && ($u = $this->absolute($n->getAttribute($k)))) {
                    return $u;
                }
            }
            if (preg_match('~(?:location|open)[^\'"]*[\'"]([^\'"]+)~', $n->getAttribute('onclick'), $m) && ($u = $this->absolute($m[1]))) {
                return $u;
            }
        }
        return $this->url;
    }

    private function matches(string $url): bool
    {
        foreach (explode('|', (string) $this->pattern) as $part) {
            if (trim($part) !== '' && str_contains($url, trim($part)) && rtrim($url, '/') !== rtrim($this->url, '/')) {
                return true;
            }
        }
        return false;
    }

    private function absolute(string $href): ?string
    {
        $href = str_replace(' ', '%20', trim($href));
        if ($href === '' || $href[0] === '#' || preg_match('~^(javascript|mailto|tel|data):~i', $href)) {
            return null;
        }
        if (preg_match('~^https?://~i', $href)) {
            return $href;
        }
        $p = parse_url($this->url);
        $root = $p['scheme'] . '://' . $p['host'];
        if (str_starts_with($href, '//')) {
            return $p['scheme'] . ':' . $href;
        }
        if ($href[0] === '/') {
            return $root . $href;
        }
        return $href[0] === '?' ? $root . ($p['path'] ?? '/') . $href : $root . preg_replace('~[^/]*$~', '', $p['path'] ?? '/') . preg_replace('~^\./~', '', $href);
    }

    private function text(\DOMNode $n): string
    {
        $out = '';
        foreach ($this->x->query('.//text()', $n) as $t) {
            $out .= ' ' . $t->textContent;                      // un espace entre deux blocs voisins
        }
        $out = trim(preg_replace('/[\s\x{00A0}\x{E000}-\x{F8FF}]+/u', ' ', $out));
        return preg_replace('/ ([,.)])/u', '$1', $out);
    }
}
