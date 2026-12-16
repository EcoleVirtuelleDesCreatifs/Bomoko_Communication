<?php

namespace App\Support;

/**
 * Nettoyage du HTML des articles par liste blanche (balises, attributs, adresses).
 * L'analyse se fait sur l'arbre du document : une balise mal formée ne peut pas contourner les règles.
 */
class HtmlCleaner
{
    private const TAGS = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 'a', 'ul', 'ol', 'li', 'blockquote', 'figure', 'figcaption',
        'img', 'hr', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'div', 'span', 'sup', 'sub', 'small', 'iframe'];
    private const DROP = ['script', 'style', 'noscript', 'template', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'title'];
    private const ATTRS = [
        '*' => ['class', 'id'], 'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading', 'decoding'],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'], 'ol' => ['start'], 'iframe' => ['src'],
    ];
    private const VIDEO = '#^https://(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com|openstreetmap\.org)/#';

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body><div id="bmk-root">' . $html . '</div></body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($old);

        $body = $doc->getElementsByTagName('body')->item(0);
        self::walk($body, $doc);

        $out = '';
        foreach ($body->childNodes as $child) {
            // conteneur technique retiré, y compris si le HTML d'origine l'a refermé trop tôt
            $nodes = $child instanceof \DOMElement && $child->getAttribute('id') === 'bmk-root' ? $child->childNodes : [$child];
            foreach ($nodes as $n) {
                $out .= $doc->saveHTML($n);
            }
        }
        $out = preg_replace('#<p>(\s|<br\s*/?>|&nbsp;|\x{00A0})*</p>#iu', '', $out);
        return trim($out);
    }

    private static function walk(\DOMNode $parent, \DOMDocument $doc): void
    {
        foreach (iterator_to_array($parent->childNodes) as $n) {
            if ($n instanceof \DOMText && !$n instanceof \DOMCdataSection) {
                continue;
            }
            if (!$n instanceof \DOMElement) {          // commentaires, instructions
                $parent->removeChild($n);
                continue;
            }
            $tag = strtolower($n->nodeName);
            if (in_array($tag, self::DROP, true)) {
                $parent->removeChild($n);
                continue;
            }
            self::walk($n, $doc);
            if (!in_array($tag, self::TAGS, true)) {   // balise inconnue : on garde son texte
                while ($n->firstChild) {
                    $parent->insertBefore($n->firstChild, $n);
                }
                $parent->removeChild($n);
                continue;
            }
            $allowed = array_merge(self::ATTRS['*'], self::ATTRS[$tag] ?? []);
            foreach (iterator_to_array($n->attributes) as $a) {
                if (!in_array(strtolower($a->nodeName), $allowed, true)) {
                    $n->removeAttributeNode($a);
                }
            }
            foreach (['href', 'src'] as $k) {
                if ($n->hasAttribute($k) && !self::safeUrl($n->getAttribute($k), $k === 'href')) {
                    $n->removeAttribute($k);
                }
            }
            if ($tag === 'img' && !$n->hasAttribute('src')) {
                $parent->removeChild($n);
            } elseif ($tag === 'a') {
                $url = $n->getAttribute('href');
                $host = parse_url((string) config('app.url'), PHP_URL_HOST);
                if (preg_match('#^(https?:)?//#i', $url) && parse_url($url, PHP_URL_HOST) !== $host) {
                    $n->setAttribute('target', '_blank');
                    $n->setAttribute('rel', 'noopener');
                }
            } elseif ($tag === 'iframe') {
                if (!preg_match(self::VIDEO, $n->getAttribute('src'))) {
                    $parent->removeChild($n);
                    continue;
                }
                $n->setAttribute('loading', 'lazy');
                $n->setAttribute('allowfullscreen', '');
                $n->setAttribute('title', 'Vidéo');
                if (!($parent instanceof \DOMElement && str_contains($parent->getAttribute('class'), 'ratio'))) {
                    $box = $doc->createElement('div');
                    $box->setAttribute('class', 'ratio ratio-16x9 my-4');
                    $parent->replaceChild($box, $n);
                    $box->appendChild($n);
                }
            }
        }
    }

    private static function safeUrl(string $url, bool $link): bool
    {
        $u = preg_replace('/[\x00-\x20]+/', '', $url);
        if (!preg_match('/^([a-z][a-z0-9+.-]*):/i', $u, $m)) {
            return true;                               // adresse relative, ancre
        }
        return in_array(strtolower($m[1]), $link ? ['http', 'https', 'mailto', 'tel'] : ['http', 'https'], true);
    }
}
