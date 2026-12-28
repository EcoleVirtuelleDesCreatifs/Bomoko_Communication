<?php

namespace App\Support\I18n;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;

/**
 * Version anglaise du site : les gabarits et les contenus restent écrits en français,
 * la page terminée est traduite texte par texte avant d'être envoyée.
 *
 * Un texte est cherché dans le tableau de bord (table translations), puis dans lang/en_site.php.
 * Les balises, nombres, adresses et dates y sont remplacés par des repères :
 *   « Trois piliers au cœur de <x1>stratégies africaines</x1>. »   « {0} min de lecture »   « Publié le {d0} »
 * Un texte sans traduction reste en français et apparaît dans Tableau de bord › Version anglaise.
 */
class Translator
{
    private const INLINE = ['a', 'abbr', 'b', 'br', 'cite', 'code', 'em', 'i', 'mark', 'q', 's', 'small', 'span', 'strong', 'sub', 'sup', 'time', 'u', 'wbr'];
    private const VOID = ['br', 'wbr'];
    private const ATTRIBUTES = ['alt', 'title', 'aria-label', 'placeholder'];
    private const META = ['description', 'twitter:title', 'twitter:description', 'og:title', 'og:description', 'og:image:alt', 'article:section', 'article:tag'];
    private const MONTHS = ['janvier' => 'January', 'février' => 'February', 'mars' => 'March', 'avril' => 'April', 'mai' => 'May', 'juin' => 'June', 'juillet' => 'July',
        'août' => 'August', 'septembre' => 'September', 'octobre' => 'October', 'novembre' => 'November', 'décembre' => 'December'];
    private const TOKEN = '~<!--.*?-->|<(script|style|svg|textarea)\b.*?</\1\s*>|</?[a-zA-Z](?:"[^"]*"|\'[^\']*\'|[^"\'>])*>|<!DOCTYPE[^>]*>|[^<]+|<~is';

    private ?array $file = null;
    private ?array $saved = null;
    private array $missing = [];
    private int $done = 0;

    /** Page HTML complète, ou fragment. */
    public function page(string $html): string
    {
        [$this->missing, $this->done] = [[], 0];
        $html = $this->html($html);
        if ($this->missing && count($this->missing) > ($this->done + count($this->missing)) * .15) {
            // Trop de français restant : la page n'est pas proposée à Google comme version anglaise
            $html = preg_replace('~<meta name="robots" content="[^"]*">~', '<meta name="robots" content="noindex, follow">', $html, 1);
        }
        return $html;
    }

    public function html(string $html): string
    {
        if (!preg_match_all(self::TOKEN, $html, $m)) {
            return $html;                                // page vide ou illisible : jamais d'écran blanc
        }
        $out = '';
        $run = [];
        $title = false;
        foreach ($m[0] as $t) {
            if ($t[0] !== '<' || $t === '<') {
                if ($title) {
                    $out .= $this->e($this->text($this->plain($t)));
                } else {
                    $run[] = $t;
                }
                continue;
            }
            $name = preg_match('~^</?([a-zA-Z][a-zA-Z0-9-]*)~', $t, $n) ? strtolower($n[1]) : '';
            $opaque = in_array($name, ['script', 'style', 'svg', 'textarea'], true);
            if ($name !== '' && !$opaque && $t[1] !== '/') {
                $t = $this->tag($name, $t);
            }
            if (in_array($name, self::INLINE, true)) {
                $run[] = $t;
                continue;
            }
            $out .= $this->run($run);
            $run = [];
            $title = $name === 'title' && $t[1] !== '/';
            $out .= $name === 'script' && str_contains(substr($t, 0, 60), 'ld+json') ? $this->jsonLd($t) : $t;
        }
        return $out . $this->run($run);
    }

    /** Texte simple, sans balise. */
    public function text(?string $text): string
    {
        $text = (string) $text;
        if (preg_match('~^(.*\S)( \| BOMOKO(?: – page \d+)?| – page \d+)$~us', $text, $m)) {
            return $this->text($m[1]) . $m[2];
        }
        $target = $this->segment([['text', $text]]);
        return $target === null ? $text : $this->plain($target);
    }

    /** Adresse d'une page publique → sa version anglaise ; toute autre adresse est rendue telle quelle. */
    public function url(string $url): string
    {
        foreach (array_unique([rtrim(url('/'), '/'), rtrim((string) config('app.url'), '/'), '']) as $root) {
            if ($root !== '' && $url !== $root && !str_starts_with($url, $root . '/') && !str_starts_with($url, $root . '#') && !str_starts_with($url, $root . '?')) {
                continue;
            }
            $path = substr($url, strlen($root));
            if ($root === '' && ($path === '' || $path[0] !== '/' || str_starts_with($path, '//'))) {
                return $url;
            }
            if (preg_match('~^/(en|admin|assets|uploads|vendor|storage|feed|up|sitemap\.xml|robots\.txt|favicon[^/]*)(?=[/?#]|$)~', $path)) {
                return $url;
            }
            return $root . '/en' . ($path === '/' ? '' : (str_starts_with($path, '/#') || str_starts_with($path, '/?') ? substr($path, 1) : $path));
        }
        return $url;
    }

    /** Textes français rencontrés sans traduction. */
    public function missing(): array
    {
        return array_keys($this->missing);
    }

    public function forget(): void
    {
        [$this->saved, $this->missing, $this->done] = [null, [], 0];
        Cache::forget('translations.en');
    }

    /** Traductions livrées avec le site. */
    public function file(): array
    {
        return $this->file ??= is_file($f = lang_path('en_site.php')) ? require $f : [];
    }

    /** Une traduction doit contenir exactement les mêmes repères que l'original. */
    public static function sameMarks(string $source, string $target): bool
    {
        $marks = function (string $s) {
            preg_match_all('~</?x\d+/?>|\{d?\d+\}~', $s, $m);
            sort($m[0]);
            return $m[0];
        };
        if ($marks($source) !== $marks($target)) {
            return false;
        }
        preg_match_all('~<(/?)x(\d+)(/?)>~', $target, $m, PREG_SET_ORDER);
        $stack = [];
        foreach ($m as [, $close, $n, $void]) {          // balises correctement imbriquées
            if ($close) {
                if (array_pop($stack) !== $n) {
                    return false;
                }
            } elseif (!$void) {
                $stack[] = $n;
            }
        }
        return !$stack;
    }

    // ------------------------------------------------------------------ mécanique

    /** Suite de textes et de balises en ligne, entre deux balises de bloc. */
    private function run(array $tokens): string
    {
        if (!$tokens) {
            return '';
        }
        // Appariement des balises ; une balise sans vis-à-vis (lien autour d'un bloc) sépare les textes
        $match = $stack = [];
        foreach ($tokens as $i => $t) {
            if (!preg_match('~^<(/?)([a-zA-Z0-9]+)~', $t, $m) || in_array(strtolower($m[2]), self::VOID, true)) {
                continue;
            }
            if ($m[1] === '') {
                $stack[] = [strtolower($m[2]), $i];
            } else {
                for ($k = count($stack) - 1; $k >= 0; $k--) {
                    if ($stack[$k][0] === strtolower($m[2])) {
                        $match[$stack[$k][1]] = $i;
                        array_splice($stack, $k);
                        break;
                    }
                }
            }
        }
        return $this->nodes($tokens, $match, 0, count($tokens));
    }

    private function nodes(array $tokens, array $match, int $from, int $to): string
    {
        $out = '';
        $nodes = [];
        for ($i = $from; $i < $to; $i++) {
            $t = $tokens[$i];
            if ($t[0] !== '<' || $t === '<') {
                $nodes[] = ['text', $t];
            } elseif (preg_match('~^<(' . implode('|', self::VOID) . ')\b~i', $t)) {
                $nodes[] = ['void', $t];
            } elseif (isset($match[$i]) && $match[$i] < $to) {
                $nodes[] = ['tag', $t, $this->tree($tokens, $match, $i + 1, $match[$i]), $tokens[$match[$i]]];
                $i = $match[$i];
            } else {
                $out .= $this->group($nodes) . $t;
                $nodes = [];
            }
        }
        return $out . $this->group($nodes);
    }

    private function tree(array $tokens, array $match, int $from, int $to): array
    {
        $nodes = [];
        for ($i = $from; $i < $to; $i++) {
            $t = $tokens[$i];
            if ($t[0] !== '<' || $t === '<') {
                $nodes[] = ['text', $t];
            } elseif (isset($match[$i]) && $match[$i] < $to) {
                $nodes[] = ['tag', $t, $this->tree($tokens, $match, $i + 1, $match[$i]), $tokens[$match[$i]]];
                $i = $match[$i];
            } else {
                $nodes[] = ['void', $t];
            }
        }
        return $nodes;
    }

    /** Un seul texte s'il y a des mots à ce niveau ; sinon chaque balise est traitée séparément. */
    private function group(array $nodes): string
    {
        if (!$nodes) {
            return '';
        }
        $words = array_filter($nodes, fn ($n) => $n[0] === 'text' && preg_match('~\pL~u', $this->plain($n[1])));
        if (!$words) {
            return implode('', array_map(fn ($n) => $n[0] === 'tag' ? $n[1] . $this->group($n[2]) . $n[3] : $n[1], $nodes));
        }
        $before = $after = '';
        while ($nodes && !$this->hasText($nodes[0])) {
            $before .= $this->raw(array_shift($nodes));
        }
        while ($nodes && !$this->hasText(end($nodes))) {
            $after = $this->raw(array_pop($nodes)) . $after;
        }
        if (count($nodes) === 1 && $nodes[0][0] === 'tag') {
            return $before . $nodes[0][1] . $this->group($nodes[0][2]) . $nodes[0][3] . $after;
        }
        if ($nodes[0][0] === 'text' && preg_match('~^\s+~u', $nodes[0][1], $m)) {
            $before .= $m[0];
        }
        $last = end($nodes);
        if ($last[0] === 'text' && preg_match('~\s+$~u', $last[1], $m)) {
            $after = $m[0] . $after;
        }
        return $before . ($this->segment($nodes) ?? trim(implode('', array_map($this->raw(...), $nodes)))) . $after;
    }

    /** Traduit un texte ; null s'il n'y a rien à traduire ou pas encore de traduction. */
    private function segment(array $nodes): ?string
    {
        $tags = $numbers = $dates = [];
        $key = trim(preg_replace('~\s+~u', ' ', $this->key($nodes, $tags, $numbers, $dates)));
        $words = trim(preg_replace('~</?x\d+/?>|\{d?\d+\}~', ' ', $key));
        if (!preg_match('~\p{Ll}{2}~u', $words) || preg_match('~^(\S+@\S+|https?://\S+|[\w-]+(\.[\w-]+)+)$~u', $words)) {
            if ($words !== '' || !$dates) {
                return null;                             // sigle, numéro, e-mail, adresse web
            }
        }
        $this->saved ??= Cache::rememberForever('translations.en', fn () => rescue(fn () => Translation::whereNotNull('target')->pluck('target', 'hash')->all(), [], false));
        $target = $words === '' ? $key : ($this->saved[sha1($key)] ?? $this->file()[$key] ?? null);     // une date seule se traduit d'elle-même
        if ($target === null || !self::sameMarks($key, $target)) {
            $this->missing[$key] = true;
            return null;
        }
        $this->done++;
        $html = '';
        foreach (preg_split('~(</?x\d+/?>|\{d?\d+\})~', $target, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if (preg_match('~^<(/?)x(\d+)/?>$~', $part, $m)) {
                $html .= $tags[(int) $m[2]][$m[1] === '/' ? 1 : 0];
            } elseif (preg_match('~^\{(d?)(\d+)\}$~', $part, $m)) {
                $html .= $m[1] ? $dates[(int) $m[2]] : $numbers[(int) $m[2]];
            } else {
                $html .= $this->e($part);
            }
        }
        return $html;
    }

    private function key(array $nodes, array &$tags, array &$numbers, array &$dates): string
    {
        $key = '';
        foreach ($nodes as $n) {
            if ($n[0] === 'text') {
                $text = str_replace(['{', '}'], ['(', ')'], $this->plain($n[1]));
                $text = preg_replace_callback('~\b(\d{1,2})(?:er)? (' . implode('|', array_keys(self::MONTHS)) . ') (\d{4})\b~u', function ($m) use (&$dates) {
                    $dates[] = $m[1] . ' ' . self::MONTHS[$m[2]] . ' ' . $m[3];
                    return '{d' . (count($dates) - 1) . '}';
                }, $text);
                $key .= preg_replace_callback('~\{d\d+\}|https?://[^\s)]+|[\w.+-]+@[\w-]+(?:\.[\w-]+)+|\d+~u', function ($m) use (&$numbers) {
                    if ($m[0][0] === '{') {
                        return $m[0];
                    }
                    $numbers[] = $m[0];
                    return '{' . (count($numbers) - 1) . '}';
                }, $text);
            } else {
                $i = count($tags) + 1;
                $tags[$i] = [$n[1], $n[3] ?? ''];
                $inner = $n[0] === 'tag' ? $this->key($n[2], $tags, $numbers, $dates) : '';
                if (trim($inner) === '') {
                    $tags[$i][0] .= $inner . $tags[$i][1];
                    $key .= "<x{$i}/>";
                } else {
                    $key .= "<x{$i}>{$inner}</x{$i}>";
                }
            }
        }
        return $key;
    }

    private function tag(string $name, string $tag): string
    {
        if ($name === 'html') {
            return preg_replace('~\blang="fr"~', 'lang="en"', $tag);
        }
        if ($name === 'meta') {
            if (str_contains($tag, '"og:locale"')) {
                return str_replace('fr_FR', 'en_GB', $tag);
            }
            $what = preg_match('~\b(?:name|property)="([^"]+)"~', $tag, $m) ? $m[1] : '';
            if ($what === 'og:url') {
                return $this->attribute($tag, 'content', $this->url(...));
            }
            return in_array($what, self::META, true) ? $this->attribute($tag, 'content', $this->text(...)) : $tag;
        }
        foreach (self::ATTRIBUTES as $a) {
            if (stripos($tag, ' ' . $a . '="') !== false) {
                $tag = $this->attribute($tag, $a, $this->text(...));
            }
        }
        if ($name === 'a' && str_contains($tag, 'href="mailto:') && str_contains($tag, 'subject=')) {
            return preg_replace_callback('~subject=([^"&]+)~', fn ($m) => 'subject=' . rawurlencode($this->text(rawurldecode($m[1]))), $tag);
        }
        if (in_array($name, ['a', 'form', 'link'], true) && !str_contains($tag, 'hreflang=')) {
            $tag = $this->attribute($tag, $name === 'form' ? 'action' : 'href', $this->url(...));
        }
        return $tag;
    }

    private function attribute(string $tag, string $name, callable $change): string
    {
        return preg_replace_callback('~(\s' . $name . '=")([^"]*)"~i', fn ($m) => $m[1] . $this->e($change($this->plain($m[2]))) . '"', $tag, 1);
    }

    /** Données structurées lues par Google. */
    private function jsonLd(string $script): string
    {
        return preg_replace_callback('~(<script[^>]*>)(.*)(</script>)~is', function ($m) {
            $data = json_decode($m[2], true);
            if (!is_array($data)) {
                return $m[0];
            }
            array_walk_recursive($data, function (&$v, $k) {
                if (!is_string($v)) {
                    return;
                }
                if ($k === 'inLanguage') {
                    $v = 'en';
                } elseif (in_array($k, ['url', 'item', 'target'], true) || ($k === '@id' && !str_contains($v, '/#'))) {
                    $v = $this->url($v);
                } elseif ($k === 'keywords') {
                    $v = implode(', ', array_map($this->text(...), array_map('trim', explode(',', $v))));
                } elseif (in_array($k, ['name', 'headline', 'description', 'serviceType', 'articleSection'], true)) {
                    $v = $this->text($v);
                }
            });
            return $m[1] . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . $m[3];
        }, $script);
    }

    private function hasText(array $n): bool
    {
        return $n[0] === 'text' ? trim($this->plain($n[1])) !== '' : ($n[0] === 'tag' && array_filter($n[2], $this->hasText(...)));
    }

    private function raw(array $n): string
    {
        return $n[0] === 'tag' ? $n[1] . implode('', array_map($this->raw(...), $n[2])) . $n[3] : $n[1];
    }

    private function plain(string $s): string
    {
        return str_replace(["\u{00A0}", "\u{202F}"], ' ', html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', true);
    }
}
