<?php

namespace App\Support\Seo;

use App\Models\Article;
use Illuminate\Support\Str;

/**
 * Analyse SEO éditoriale (même logique que l'analyse en direct de l'éditeur) :
 * longueur du titre et de la description, mot-clé principal, structure, liens, images.
 */
class SeoAnalyzer
{
    public static function article(Article $a): array
    {
        return self::analyze([
            'title' => $a->metaTitle(),
            'description' => $a->metaDescription(),
            'keyword' => (string) $a->focus_keyword,
            'slug' => (string) $a->slug,
            'content' => (string) $a->content,
            'cover' => (bool) $a->cover_image,
            'cover_alt' => (bool) $a->cover_alt,
        ]);
    }

    public static function analyze(array $d): array
    {
        $checks = [];
        $add = function (string $level, string $msg) use (&$checks) {
            $checks[] = ['level' => $level, 'msg' => $msg]; // good | warn | bad
        };
        $title = trim($d['title'] ?? '');
        $desc = trim($d['description'] ?? '');
        $kw = Str::lower(trim($d['keyword'] ?? ''));
        $html = $d['content'] ?? '';
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html))));
        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text));
        $lt = mb_strlen($title);
        $ld = mb_strlen($desc);

        $lt >= 30 && $lt <= 60 ? $add('good', "Titre SEO de {$lt} caractères (idéal : 30 à 60).")
            : $add($lt ? 'warn' : 'bad', $lt ? "Titre SEO de {$lt} caractères : visez 30 à 60." : 'Titre SEO manquant.');
        $ld >= 120 && $ld <= 160 ? $add('good', "Méta-description de {$ld} caractères (idéal : 120 à 160).")
            : $add($ld ? 'warn' : 'bad', $ld ? "Méta-description de {$ld} caractères : visez 120 à 160." : 'Méta-description manquante.');

        if (array_key_exists('content', $d)) {
            $words >= 600 ? $add('good', "Contenu de {$words} mots.")
                : $add($words >= 300 ? 'warn' : 'bad', "Contenu de {$words} mots : 600 mots ou plus sont recommandés pour une analyse.");
            preg_match_all('#<h2#i', $html) >= 2 ? $add('good', 'Le texte est structuré par des intertitres (H2).')
                : $add('warn', 'Ajoutez au moins deux intertitres (H2) pour structurer le texte.');
            $host = parse_url(config('app.url'), PHP_URL_HOST);
            preg_match_all('#<a\s[^>]*href="([^"]+)"#i', $html, $m);
            $internal = collect($m[1])->filter(fn ($u) => str_starts_with($u, '/') || ($host && str_contains($u, $host)))->count();
            $internal ? $add('good', "{$internal} lien(s) interne(s) vers le site.") : $add('warn', 'Aucun lien interne : liez une expertise ou une autre analyse.');
            preg_match_all('#<img(?![^>]*alt="[^"]+")[^>]*>#i', $html, $noAlt);
            count($noAlt[0]) ? $add('warn', count($noAlt[0]) . ' image(s) sans texte alternatif dans le contenu.') : null;
        }
        if (array_key_exists('cover', $d)) {
            !$d['cover'] ? $add('warn', 'Aucune image de couverture (utilisée pour le partage sur les réseaux).')
                : ($d['cover_alt'] ? $add('good', "Image de couverture avec texte alternatif.") : $add('warn', "Ajoutez un texte alternatif à l'image de couverture."));
        }

        if ($kw === '') {
            $add('bad', 'Définissez un mot-clé principal (la requête visée sur Google).');
        } else {
            $low = fn ($s) => Str::lower(Str::ascii($s));
            $k = $low($kw);
            str_contains($low($title), $k) ? $add('good', 'Le mot-clé est dans le titre SEO.') : $add('bad', 'Le mot-clé n\'apparaît pas dans le titre SEO.');
            str_contains($low($desc), $k) ? $add('good', 'Le mot-clé est dans la méta-description.') : $add('warn', 'Le mot-clé n\'apparaît pas dans la méta-description.');
            if (!empty($d['slug'])) {
                str_contains($low($d['slug']), Str::slug($kw)) ? $add('good', "Le mot-clé est dans l'adresse (URL).") : $add('warn', "Le mot-clé n'est pas dans l'adresse (URL).");
            }
            if (array_key_exists('content', $d) && $words) {
                $first = $low(Str::words($text, 80, ''));
                str_contains($first, $k) ? $add('good', 'Le mot-clé apparaît dès l\'introduction.') : $add('warn', 'Placez le mot-clé dans les premières lignes.');
                $count = substr_count($low($text), $k);
                $density = round($count * max(1, count(explode(' ', $k))) / $words * 100, 2);
                ($density >= 0.5 && $density <= 2.5) ? $add('good', "Densité du mot-clé : {$density} % ({$count} occurrence(s)).")
                    : $add('warn', "Densité du mot-clé : {$density} % ({$count} occurrence(s)) ; visez 0,5 à 2,5 %.");
                preg_match_all('#<h[23][^>]*>(.*?)</h[23]>#is', $html, $hs);
                collect($hs[1])->contains(fn ($h) => str_contains($low(strip_tags($h)), $k))
                    ? $add('good', 'Le mot-clé figure dans un intertitre.') : $add('warn', 'Le mot-clé ne figure dans aucun intertitre.');
            }
        }
        $pts = ['good' => 1, 'warn' => 0.5, 'bad' => 0];
        $score = $checks ? (int) round(collect($checks)->avg(fn ($c) => $pts[$c['level']]) * 100) : 0;
        return ['score' => $score, 'checks' => $checks, 'words' => $words];
    }

    public static function color(int $score): string
    {
        return $score >= 80 ? 'success' : ($score >= 50 ? 'warning' : 'danger');
    }
}
