<?php

namespace App\Support\Veille;

/** Note de 0 à 100 : à quel point un avis correspond aux métiers de l'agence, et pourquoi. */
class Scorer
{
    private array $keywords;
    private array $ignored;
    private array $excluded;
    private array $home;

    public function __construct()
    {
        $this->keywords = Config::keywords();
        $this->ignored = array_filter(array_map(Countries::plain(...), Config::lines('ignored')));
        usort($this->ignored, fn ($a, $b) => strlen($b) <=> strlen($a));
        $this->excluded = array_filter(array_map(Countries::plain(...), Config::lines('excluded')));
        $this->home = Config::home();
    }

    /** @return array{score: int, matched: array<int, string>} */
    public function rate(string $title, ?string $details = null, ?string $country = null): array
    {
        $title = $this->clean($title);
        $details = $this->clean((string) $details);
        $score = 0;
        $why = [];
        foreach ($this->keywords as $word => [$label, $points]) {
            if ($this->has($title, $word)) {
                $score += $points;
                $why[] = $label;
            } elseif ($details !== '' && $this->has($details, $word)) {
                $score += intdiv($points, 2);           // cité seulement dans le descriptif
                $why[] = $label . ' (descriptif)';
            }
        }
        if (!$score) {
            return ['score' => 0, 'matched' => []];
        }
        foreach ($this->excluded as $word) {
            if ($this->has($title, $word)) {
                $score -= 30;
                $why[] = 'moins : ' . $word;
            }
        }
        if ($score > 0 && in_array($country, $this->home, true)) {
            $score += 10;
            $why[] = 'pays où BOMOKO est présente';
        }
        return ['score' => max(0, min(100, $score)), 'matched' => $why];
    }

    private function clean(string $text): string
    {
        $t = ' ' . Countries::plain($text) . ' ';
        foreach ($this->ignored as $x) {
            $t = preg_replace('/ ' . preg_quote($x, '/') . 's? /', ' ', $t);
        }
        return $t;
    }

    /** Mot entier, pluriel de chaque mot accepté. */
    private function has(string $text, string $word): bool
    {
        return (bool) preg_match('/ ' . implode('(?:s|x|es)? ', array_map(fn ($w) => preg_quote($w, '/'), explode(' ', $word))) . '(?:s|x|es)? /', $text);
    }
}
