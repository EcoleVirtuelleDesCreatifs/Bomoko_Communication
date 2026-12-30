<?php

namespace App\Support\Veille;

use App\Models\Tender;
use App\Models\TenderSource;
use Illuminate\Support\Collection;

/** Rapproche deux publications d'une même procédure. En cas de doute, rien n'est fusionné : la fiche propose le rapprochement. */
class Matcher
{
    /** Marché déjà connu par un autre site. */
    public static function find(array $item, TenderSource $source): ?Tender
    {
        $ref = self::reference($item['reference']);
        if (!$ref && !$item['deadline_at']) {
            return null;
        }
        return Tender::where('kind', $item['kind'])->where('country', $item['country'])->whereNull('merged_into')->where('tender_source_id', '!=', $source->id)
            ->where(fn ($q) => $q->when($ref, fn ($w) => $w->orWhere('reference', $item['reference']))->when($item['deadline_at'], fn ($w, $d) => $w->orWhereDate('deadline_at', $d)))->limit(200)->get()
            ->first(function ($t) use ($item, $ref) {
                $like = self::similarity($t->title, $item['title']);
                $same = self::lot($t->title) === self::lot($item['title']);
                return $same && (($ref && self::reference($t->reference) === $ref && $like >= 0.3) || ($item['deadline_at'] && $t->deadline_at?->toDateString() === $item['deadline_at'] && $like >= 0.8));
            });
    }

    /** Procédure citée par un rectificatif, une annulation ou un résultat, d'après sa référence. */
    public static function origin(array $item): ?Tender
    {
        $text = ' ' . Countries::plain($item['title'] . ' ' . $item['reference']) . ' ';
        return Tender::where('kind', 'notice')->where('country', $item['country'])->whereNull('merged_into')->whereNotNull('reference')->latest('id')->limit(3000)->get(['id', 'reference', 'title'])
            ->first(fn ($t) => ($r = self::reference($t->reference)) && str_contains($text, " {$r} ") && self::lot($t->title) === self::lot($item['title']))?->fresh();
    }

    /** Fiches ressemblantes, à confirmer par une personne. */
    public static function suggestions(Tender $tender): Collection
    {
        return Tender::where('kind', $tender->kind)->where('country', $tender->country)->whereNull('merged_into')->where('id', '!=', $tender->id)->latest('id')->limit(1500)->get(['id', 'title', 'reference', 'deadline_at', 'tender_source_id'])
            ->map(fn ($t) => $t->setAttribute('like', self::similarity($t->title, $tender->title)))->filter(fn ($t) => $t->like >= 0.55)->sortByDesc('like')->take(5)->values();
    }

    /** Référence assez précise pour identifier un marché : six caractères au moins, dont un chiffre. */
    public static function reference(?string $ref): ?string
    {
        $r = Countries::plain($ref);
        return strlen(str_replace(' ', '', $r)) >= 6 && preg_match('/\d/', $r) ? $r : null;
    }

    public static function similarity(string $a, string $b): float
    {
        [$a, $b] = array_map(fn ($t) => array_unique(array_filter(explode(' ', Countries::plain($t)), fn ($w) => strlen($w) > 2)), [$a, $b]);
        $all = count(array_unique([...$a, ...$b]));
        return $all ? count(array_intersect($a, $b)) / $all : 0;
    }

    /** « lot 2 » : deux lots d'un même marché restent deux fiches. */
    private static function lot(string $title): ?string
    {
        return preg_match('/ lots? (?:number |no |n |numero )?(\d+[a-z]?|[a-z]) /', ' ' . Countries::plain($title) . ' ', $m) ? $m[1] : null;
    }
}
