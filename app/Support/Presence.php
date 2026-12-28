<?php

namespace App\Support;

/**
 * Pays où BOMOKO est présente ou a des références.
 * Seule liste à modifier : l'accueil et les pages Agence, Expertises et Références s'en servent.
 * Après un changement : refaire l'image de la carte (carte-presence-pays-*.webp)
 * et mettre à jour les phrases correspondantes dans lang/en_site.php.
 */
class Presence
{
    /** Pays du siège en premier. */
    public const COUNTRIES = [
        "Côte d'Ivoire", 'RD Congo', 'Congo', 'Guinée', 'Sénégal', 'Togo', 'Niger', 'Madagascar', 'Afrique du Sud',
    ];

    public static function count(): int
    {
        return count(self::COUNTRIES);
    }

    public static function list(): string
    {
        return implode(', ', self::COUNTRIES);
    }
}
