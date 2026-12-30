<?php

namespace App\Support\Veille;

use App\Models\RadarService;
use Illuminate\Support\Str;

/** Classe un avis d'après le catalogue BOMOKO, calcule sa pertinence sur 100 et garde l'extrait qui la justifie. */
class Scorer
{
    public const CLASSES = ['direct' => 'Direct', 'partial' => 'Partiel', 'partner' => 'En partenariat', 'verify' => 'À vérifier', 'off' => 'Hors cible'];
    /** Classes qui entrent dans « Pour BOMOKO », les alertes et les récapitulatifs. */
    public const TARGET = ['direct', 'partial', 'partner'];
    /** Adéquation de la prestation, sur 50. */
    private const FIT = ['direct' => 50, 'partial' => 30, 'partner' => 40, 'verify' => 15, 'off' => 0];

    private array $services;
    private array $ignored;
    private array $excluded;

    public function __construct()
    {
        $this->services = RadarService::orderBy('position')->get()->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'status' => $s->status, 'priority' => $s->priority, 'proof' => filled($s->references), 'words' => $s->words(), 'codes' => $s->prefixes()])->all();
        $this->ignored = array_filter(array_map(Countries::plain(...), Config::lines('ignored')));
        usort($this->ignored, fn ($a, $b) => strlen($b) <=> strlen($a));
        $this->excluded = array_filter(array_map(Countries::plain(...), Config::lines('excluded')), fn ($w) => $w !== '' && !str_contains($w, 'individu'));     // l'appel réservé aux individus relève de l'éligibilité
    }

    /**
     * @param ?string $force classe choisie par une personne : seule la note est recalculée
     * @return array{score: int, relevance: string, services: array<int, int>, evidence: ?string, matched: array<int, string>}
     */
    public function rate(string $title, ?string $details = null, ?string $codes = null, ?string $force = null): array
    {
        $t = $this->clean($title);
        $d = $this->clean((string) $details);
        $hits = [];
        foreach ($this->services as $s) {
            if ($s['status'] === 'off') {
                continue;
            }
            $hit = ['strong' => [], 'weak' => [], 'detail' => [], 'hint' => []];
            foreach ($s['words'] as $word => [$label, $strong]) {
                if ($this->has($t, $word)) {
                    $hit[$strong ? 'strong' : 'weak'][] = $label;
                } elseif ($d !== '  ' && $this->has($d, $word)) {
                    $hit[$strong ? 'detail' : 'hint'][] = $label;
                }
            }
            foreach ($s['codes'] as $code) {
                if (preg_match('/(?<!\d)' . $code . '/', (string) $codes)) {
                    $hit['strong'][] = "code {$code}";
                }
            }
            if ($hit['strong'] || $hit['weak'] || $hit['detail'] || $hit['hint']) {
                $hits[] = $hit + $s;
            }
        }
        $any = fn (array $list, string $k) => (bool) array_filter($list, fn ($h) => $h[$k]);
        $active = array_filter($hits, fn ($h) => $h['status'] !== 'pending');
        $bad = array_values(array_filter($this->excluded, fn ($w) => $this->has($t, $w)));
        $why = [];
        // Niveau de preuve parmi les prestations confirmées, sinon parmi celles qui restent à valider
        $level = function (array $list) use ($any, $bad) {
            $main = $any($list, 'strong') || ($any($list, 'detail') && $any($list, 'weak'));
            return match (true) {
                $main && !$bad => 'direct',
                $main || $any($list, 'detail') => 'partial',
                $any($list, 'weak') && !$bad => 'verify',
                default => 'off',
            };
        };
        $class = $level($active);
        $used = $active;
        if (in_array($class, ['off', 'verify'], true) && in_array($level($hits), self::TARGET, true)) {
            [$class, $used] = ['verify', array_filter($hits, fn ($h) => $h['strong'] || $h['detail'])];
            $why[] = 'prestation pas encore validée dans le catalogue';
        } elseif ($class === 'off' && $level($hits) === 'verify') {
            [$class, $used] = ['verify', $hits];
        }
        $proofs = array_filter($used, fn ($h) => $h['strong'] || $h['detail']) ?: $used;
        if (in_array($class, ['direct', 'partial'], true) && !array_filter($proofs, fn ($h) => $h['status'] === 'direct')) {
            $class = 'partner';
        }
        $class = $force ?? $class;
        if ($class === 'off') {
            return ['score' => 0, 'relevance' => 'off', 'services' => [], 'evidence' => null, 'matched' => $hits ? array_merge(['termes trop généraux ou marché d\'une autre nature'], array_map(fn ($w) => 'moins : ' . $w, $bad)) : ['aucune prestation du catalogue repérée']];
        }
        $terms = [];
        foreach ($proofs as $h) {
            foreach (['strong' => '', 'detail' => ' (descriptif)', 'weak' => ' (mot général)', 'hint' => ' (descriptif, mot général)'] as $k => $note) {
                foreach ($h[$k] as $w) {
                    $terms[Countries::plain($w)] ??= $w . $note;
                }
            }
        }
        $solid = count(array_unique(array_merge([], ...array_map(fn ($h) => [...$h['strong'], ...$h['detail']], array_values($proofs)))));
        $score = self::FIT[$class] + ($solid ? min(25, 10 + 5 * $solid) : 5)                               // livrables reconnus, sur 25
            + (array_filter($proofs, fn ($h) => $h['proof']) ? 15 : 0)                                       // références de BOMOKO, sur 15
            + ($proofs ? max(array_map(fn ($h) => (int) $h['priority'], $proofs)) : 0);                      // priorité interne, sur 10
        foreach ($bad as $w) {
            $why[] = 'marché plus large : ' . $w;
        }
        $names = array_values(array_unique(array_column($proofs, 'name')));
        return ['score' => max(0, min(100, $score)), 'relevance' => $class, 'services' => array_values(array_column($proofs, 'id')), 'evidence' => $this->excerpt($title, (string) $details, array_keys($terms)),
            'matched' => array_merge(array_slice($names, 0, 4), array_values($terms), $why)];
    }

    /** Passage où le premier terme apparaît. */
    private function excerpt(string $title, string $details, array $words): ?string
    {
        foreach ([$title, $details] as $text) {
            foreach (preg_split('/(?<=[.;!?])\s+|\R/u', $text) as $part) {
                foreach ($words as $w) {
                    if ($this->has(' ' . Countries::plain($part) . ' ', $w)) {
                        return Str::limit(trim($part), 280);
                    }
                }
            }
        }
        return null;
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
        // Test rapide sur le début du premier mot : le motif complet ne tourne que si ce mot est présent
        return str_contains($text, ' ' . strtok($word, ' ')) && preg_match('/ ' . implode('(?:s|x|es)? ', array_map(fn ($w) => preg_quote($w, '/'), explode(' ', $word))) . '(?:s|x|es)? /', $text);
    }
}
