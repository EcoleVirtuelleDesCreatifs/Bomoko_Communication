<?php

namespace App\Support;

/**
 * Pays où BOMOKO est présente ou a des références (Tableau de bord › Paramètres › Pays).
 * L'accueil et les pages Agence, Expertises et Références s'en servent.
 * Après un changement : refaire l'image de la carte (carte-presence-pays-*.webp) et traduire les phrases (Version anglaise).
 */
class Presence
{
    /** Liste d'origine, pays du siège en premier. */
    public const DEFAULTS = [
        "Côte d'Ivoire", 'RD Congo', 'Congo', 'Guinée', 'Sénégal', 'Togo', 'Niger', 'Madagascar', 'Afrique du Sud',
    ];

    /** @return array<int, string> */
    public static function countries(): array
    {
        return self::parse((string) setting('countries')) ?: self::DEFAULTS;
    }

    /** Un pays par ligne ou séparés par des virgules ; doublons et lignes vides retirés. */
    public static function parse(string $text): array
    {
        $text = str_replace(['’', "\u{00A0}"], ["'", ' '], $text);
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $text)))));
    }

    public static function count(): int
    {
        return count(self::countries());
    }

    public static function list(): string
    {
        return implode(', ', self::countries());
    }
}
