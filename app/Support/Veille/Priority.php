<?php

namespace App\Support\Veille;

use App\Models\Tender;
use App\Models\TenderBid;

/** Priorité commerciale sur 100, calculée sur les seuls critères connus. Ce n'est pas une probabilité de gagner. */
class Priority
{
    public const LEVELS = [85 => 'Stratégique', 70 => 'Très pertinent', 60 => 'À examiner', 40 => 'Secondaire', 0 => 'Faible priorité'];

    /** @return array{score: int, known: int, label: string, parts: array<int, array{0: string, 1: ?int, 2: int}>} */
    public static function of(Tender $t, ?TenderBid $bid): array
    {
        $rate = fn (?int $v, int $max) => $v === null ? null : (int) round($v / 4 * $max);
        $d = $t->daysLeft();
        $parts = [
            ['Pertinence métier', (int) round($t->score * 0.35), 35],
            ['Faisabilité et expérience disponibles', $rate($bid?->feasibility, 20), 20],
            ['Potentiel commercial', $rate($bid?->potential, 15), 15],
            ['Temps de préparation', $d === null ? null : ($d >= 30 ? 15 : ($d >= 15 ? 12 : ($d >= 7 ? 7 : ($d >= 3 ? 3 : 0)))), 15],
            ['Pays prioritaire', $t->country === null || $t->country === Countries::REGION ? null : (in_array($t->country, Config::home(), true) ? 10 : 4), 10],
        ];
        if ($t->relevance === 'partner' || $t->eligibility === 'partner') {
            $parts[] = ['Partenaires disponibles', $rate($bid?->partners, 5), 5];       // critère sans objet pour une candidature directe
        }
        $known = array_filter($parts, fn ($p) => $p[1] !== null);
        $max = array_sum(array_column($known, 2));
        $score = $max ? (int) round(array_sum(array_column($known, 1)) / $max * 100) : 0;
        foreach (self::LEVELS as $min => $label) {
            if ($score >= $min) {
                break;
            }
        }
        return ['score' => $score, 'known' => (int) round($max / array_sum(array_column($parts, 2)) * 100), 'label' => $label, 'parts' => $parts];
    }
}
