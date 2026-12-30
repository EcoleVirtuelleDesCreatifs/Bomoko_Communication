<?php

namespace App\Support\Veille;

use Illuminate\Support\Str;

/** Lecture des dates écrites sur les portails : 29-01-2027, 18 January 2027, 10-Feb-27, 2027-01-29T16:30:00Z… */
class Dates
{
    private const MONTHS = ['jan' => 1, 'fev' => 2, 'feb' => 2, 'mar' => 3, 'avr' => 4, 'apr' => 4, 'mai' => 5, 'may' => 5, 'juin' => 6, 'jun' => 6, 'juil' => 7, 'jul' => 7,
        'aou' => 8, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12, 'abr' => 4, 'ago' => 8, 'set' => 9, 'out' => 10, 'dez' => 12];
    private const MONTH = '(janvier|january|janeiro|jan|fevrier|fevereiro|fevr|fev|february|feb|mars|march|marco|mar|avril|avr|april|apr|abril|abr|maio|mai|may|junho|julho|juin|june|jun|juillet|juil|july|jul|aout|august|aug|septembre|september|sept|sep|octobre|october|oct|novembre|november|novembro|nov|decembre|december|dec|agosto|ago|setembro|set|outubro|out|dezembro|dez)';

    /** Expressions qui annoncent la date limite, puis la date de publication. */
    public const DEADLINE = '(date\s+(et\s+heure\s+)?limite|date\s+de\s+cl[oô]ture|cl[oô]tur[eé]e?(\s+le)?|date\s+d\W?expiration|expire\s+le|limite\b|deadline|closing\s+date|closing\s*(?=:)|tender\s+end\s+date(\s*&\s*time)?|validade|data\s+limite|encerramento|abertura|closes?\b(\s+on)?|submission\s+date|date\s+de\s+remise|au\s+plus\s+tard\s+le)';
    public const PUBLISHED = '(publi[eé]e?\b(\s+le)?|date\s+de\s+publication|date\s+d\W?ajout|mis\s+en\s+ligne(\s+le)?|posted(\s+on)?|published(\s+on(\s+the)?)?|publication\s+date|tender\s+start\s+date(\s*&\s*time)?)';

    /** Première date du texte, au format AAAA-MM-JJ. */
    public static function parse(?string $text): ?string
    {
        $t = strtolower(Str::ascii((string) $text));
        $found = [];
        if (preg_match('/\b(20\d{2})[-\/.](\d{1,2})[-\/.](\d{1,2})(?!\d)/', $t, $m, PREG_OFFSET_CAPTURE)) {
            $found[$m[0][1]] = [$m[1][0], $m[2][0], $m[3][0]];
        }
        if (preg_match('/\b(\d{1,2})[-\/.](\d{1,2})[-\/.](20\d{2}|\d{2})(?!\d)/', $t, $m, PREG_OFFSET_CAPTURE)) {
            $found[$m[0][1]] ??= [$m[3][0], $m[2][0], $m[1][0]];
        }
        if (preg_match('/\b(\d{1,2})(?:er|st|nd|rd|th)?[\s\-.]+' . self::MONTH . '\.?,?[\s\-.]+(20\d{2}|\d{2})(?!\d)/', $t, $m, PREG_OFFSET_CAPTURE)) {
            $found[$m[0][1]] ??= [$m[3][0], self::month($m[2][0]), $m[1][0]];
        }
        if (preg_match('/\b' . self::MONTH . '\.?\s+(\d{1,2})(?:st|nd|rd|th)?,?\s+(20\d{2})/', $t, $m, PREG_OFFSET_CAPTURE)) {
            $found[$m[0][1]] ??= [$m[3][0], self::month($m[1][0]), $m[2][0]];
        }
        ksort($found);
        foreach ($found as [$y, $mo, $d]) {
            $y = (int) $y + ((int) $y < 100 ? 2000 : 0);
            if (checkdate((int) $mo, (int) $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }
        return null;
    }

    /** Date qui suit une expression (« Date de clôture : 18 January 2027 12:00 »). */
    public static function after(string $label, string $text): ?string
    {
        return preg_match('~\b' . $label . '\s*:?\s*(.{4,40})~iu', $text, $m) ? self::parse(end($m)) : null;
    }

    /** Toutes les dates d'un texte, dans l'ordre. */
    public static function all(string $text): array
    {
        preg_match_all('~\b20\d{2}[-/.]\d{1,2}[-/.]\d{1,2}|\b\d{1,2}[-/.]\d{1,2}[-/.](?:20)?\d{2}\b|\b\d{1,2}(?:er)?[\s-]+\p{L}{3,9}\.?[\s-]+(?:20)?\d{2}\b|\b\p{L}{3,9}\.?\s+\d{1,2},?\s+20\d{2}\b~u', $text, $m);
        return array_values(array_filter(array_map(self::parse(...), $m[0])));
    }

    private static function month(string $m): int
    {
        return self::MONTHS[substr($m, 0, 4)] ?? self::MONTHS[substr($m, 0, 3)];
    }
}
