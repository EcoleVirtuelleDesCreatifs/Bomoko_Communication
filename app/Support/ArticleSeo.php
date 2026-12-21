<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Str;

/**
 * Règles éditoriales de l'audit SEO (12/2026) : titre de page, meta description,
 * slug, temps de lecture et auteurs. Utilisé par le front, l'admin et les commandes.
 */
class ArticleSeo
{
    public const SUFFIX = ' — Afriquinfos';

    public const TITLE_MAX = 60;

    public const META_MIN = 120;

    public const META_MAX = 160;

    public const WORDS_PER_MINUTE = 230;

    /** Mots vides qui ne doivent jamais terminer un slug. */
    public const STOP_WORDS = ['a', 'au', 'aux', 'avec', 'ce', 'ces', 'd', 'dans', 'de', 'des', 'du', 'en', 'et', 'l', 'la', 'le', 'les',
        'leur', 'leurs', 'ou', 'par', 'pour', 'qu', 'que', 'qui', 'sa', 'se', 'ses', 'son', 'sur', 'un', 'une', 'vers', 'apres', 'avant',
        'chez', 'contre', 'entre', 'sans', 'sous', 'est', 'sont', 'il', 'elle', 'ils', 'elles', 'nous', 'vous', 'y', 'ne', 'pas', 'plus', 'mais'];

    /** Signatures génériques de l'ancien CMS : jamais présentées comme une personne. */
    public const GENERIC_AUTHORS = ['afriquinfos', 'afriquinfos-editeur', 'afriquinfoscom', 'afriquinfos-com', 'redaction-afriquinfos',
        'redaction', 'la-redaction', 'admin', 'editeur'];

    /** Balise <title> : titre SEO (ou H1), suffixe ajouté seulement s'il reste de la place. */
    public static function pageTitle(Article $a): string
    {
        $base = trim((string) ($a->seo_title ?: $a->title));

        return mb_strlen($base) + mb_strlen(self::SUFFIX) <= self::TITLE_MAX ? $base.self::SUFFIX : $base;
    }

    /** Retire la mention d'agence « Abidjan (© 2026 Afriquinfos)- » en tête des chapôs importés. */
    public static function cleanLead(?string $text): string
    {
        $text = trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        // « Abidjan (© 2026 Afriquinfos)- », « Paris (@Afriquinfos 2026) - », « (Afriquinfos) : »…
        $text = preg_replace('/^[^()\n]{0,60}\(\s*(?:©|@|\(c\)|&copy;)?\s*(?:\d{4}\s*)?@?\s*Afriquinfos(?:\.com)?\s*(?:\d{4})?\s*\)\s*[-–—:]+\s*/iu', '', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /** Texte brut du corps (HTML ou blocs historiques). */
    public static function bodyText(?array $body): string
    {
        $parts = [];
        foreach ($body ?? [] as $b) {
            if (! is_string($b) || preg_match('/^\[img:/', $b)) {
                continue;
            }
            // les images encodées et les légendes ne sont pas du texte lu
            $b = preg_replace('/<(figure|figcaption|script|style)\b[^>]*>.*?<\/\1>/is', ' ', $b) ?? $b;
            $b = preg_replace('/^(## |> )/', '', $b) ?? $b;
            $parts[] = html_entity_decode(strip_tags(str_replace(['<br', '</p>', '</li>', '</h2>'], [' <br', ' </p>', ' </li>', ' </h2>'], $b)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $parts)) ?? '');
    }

    public static function wordCount(string $text): int
    {
        return preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}’\'-]*/u', $text);
    }

    /** Temps de lecture : mots du texte seul ÷ 230, au moins 1 minute. */
    public static function readTime(?array $body): int
    {
        return max(1, (int) round(self::wordCount(self::bodyText($body)) / self::WORDS_PER_MINUTE));
    }

    private static function same(string $a, string $b): bool
    {
        $n = fn ($s) => Str::slug(self::cleanLead($s));

        return $n($a) !== '' && $n($a) === $n($b);
    }

    /** Coupe à la fin d'une phrase ou d'un mot, sans dépasser $max caractères. */
    public static function excerpt(string $text, int $max = self::META_MAX): string
    {
        $text = trim($text);
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);
        $sentence = max(mb_strrpos($cut, '. ') ?: 0, mb_strrpos($cut, ' ? ') ?: 0, mb_strrpos($cut, ' ! ') ?: 0);
        if ($sentence >= self::META_MIN - 20) {
            return mb_substr($cut, 0, $sentence + 1);
        }
        $space = mb_strrpos($cut, ' ') ?: mb_strlen($cut);

        return rtrim(mb_substr($cut, 0, $space), ' ,;:–—-').'…';
    }

    /**
     * Meta description publique : la meta saisie si elle est distincte du titre, sinon le chapô
     * nettoyé, sinon le début du texte. Jamais une copie du titre.
     */
    public static function description(Article $a): string
    {
        $title = (string) $a->title;
        foreach ([$a->meta_desc, $a->chapo, self::bodyText($a->body)] as $candidate) {
            $clean = self::cleanLead($candidate);
            if ($clean !== '' && ! self::same($clean, $title) && mb_strlen($clean) >= 40) {
                return self::excerpt($clean);
            }
        }

        return self::excerpt(self::cleanLead($a->chapo ?: $title));
    }

    /** Erreur de validation de la meta saisie dans l'admin, ou null si elle est correcte. */
    public static function metaError(?string $meta, string $title): ?string
    {
        $meta = trim((string) $meta);
        $len = mb_strlen($meta);
        if ($meta === '') {
            return 'Rédigez la description pour les moteurs de recherche (120 à 160 caractères) avant de publier.';
        }
        if (self::same($meta, $title)) {
            return 'La description pour les moteurs de recherche ne doit pas reprendre le titre : résumez l’article en 120 à 160 caractères.';
        }
        if ($len < self::META_MIN || $len > self::META_MAX) {
            return 'La description pour les moteurs de recherche doit faire entre 120 et 160 caractères (actuellement '.$len.').';
        }

        return null;
    }

    /** Slug : coupé à la fin d'un mot, sans mot vide final, 70 caractères au plus. */
    public static function slug(string $title, int $max = 70): string
    {
        // élisions retirées (l’état → etat, qu’il → il) plutôt que collées au mot suivant (letat)
        $title = preg_replace("/\\b(?:l|d|qu|j|n|s|c|m|t|jusqu|lorsqu|puisqu)['’]/iu", '', $title) ?? $title;
        $words = array_values(array_filter(explode('-', Str::slug($title))));
        $out = [];
        foreach ($words as $w) {
            if (mb_strlen(implode('-', [...$out, $w])) > $max) {
                break;
            }
            $out[] = $w;
        }
        while (count($out) > 1 && in_array(end($out), self::STOP_WORDS, true)) {
            array_pop($out);
        }

        return implode('-', $out) ?: 'article';
    }

    public static function slugNeedsFix(string $slug): bool
    {
        $last = Str::afterLast($slug, '-');

        return mb_strlen($slug) > 70 || (str_contains($slug, '-') && in_array($last, self::STOP_WORDS, true));
    }

    public static function authorSlug(?string $name): string
    {
        return Str::slug((string) $name) ?: 'redaction-afriquinfos';
    }

    public static function isGenericAuthor(?string $name): bool
    {
        $slug = Str::slug((string) $name);

        return $slug === '' || in_array($slug, self::GENERIC_AUTHORS, true) || str_starts_with($slug, 'afriquinfos');
    }

    /** Adresse de la page auteur ; les signatures génériques mènent à la page de la rédaction. */
    public static function authorUrl(?string $name): string
    {
        return route('author', self::isGenericAuthor($name) ? 'redaction-afriquinfos' : self::authorSlug($name));
    }

    public static function authorLabel(?string $name): string
    {
        return self::isGenericAuthor($name) ? 'La rédaction d’Afriquinfos' : (string) $name;
    }
}
