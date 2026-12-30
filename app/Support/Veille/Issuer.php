<?php

namespace App\Support\Veille;

use App\Models\TenderBuyer;
use App\Models\TenderSource;

/** Émetteurs des avis : nature d'un acheteur et annuaire qui s'enrichit à chaque recherche. */
class Issuer
{
    public const KINDS = ['ministeres' => 'Ministères', 'collectivites' => 'Collectivités', 'agences' => 'Autres organismes publics', 'organisations' => 'Organisations internationales'];

    /** Mots qui désignent la nature d'un acheteur, en français, anglais et portugais. */
    public const WORDS = [
        'ministeres' => ['minist', 'primature', 'présidence', 'presidence', 'state department', 'treasury'],
        'collectivites' => ['commune', 'mairie', 'municip', 'conseil régional', 'conseil regional', 'district', 'county', 'council', 'conselho aut', 'governorate', 'prefecture', 'préfecture'],
    ];

    public static function kind(string $name, TenderSource $source): string
    {
        $name = mb_strtolower($name);
        foreach (self::WORDS as $kind => $words) {
            foreach ($words as $w) {
                if (str_contains($name, $w)) {
                    return $kind;
                }
            }
        }
        // La Banque mondiale publie les avis d'organismes nationaux
        return $source->type === 'worldbank' || ($source->country && $source->country !== Countries::REGION) ? 'agences' : 'organisations';
    }

    /** Compte un nouvel avis pour cet acheteur. */
    public static function record(?string $name, ?string $country, TenderSource $source): void
    {
        $plain = Countries::plain($name);
        if (strlen($plain) < 3 || $source->kind === 'news' || $source->type === 'internal') {
            return;
        }
        $buyer = TenderBuyer::firstOrNew(['key' => sha1($country . '|' . $plain)]);
        $buyer->fill(['name' => $buyer->name ?: $name, 'country' => $country, 'kind' => self::kind($name, $source), 'notices' => $buyer->notices + 1, 'last_notice_at' => now()])->save();
    }
}
