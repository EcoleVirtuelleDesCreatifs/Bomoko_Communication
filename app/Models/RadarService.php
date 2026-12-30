<?php

namespace App\Models;

use App\Support\Veille\Countries;
use Illuminate\Database\Eloquent\Model;

/** Prestation du catalogue BOMOKO : seule référence qui fait entrer un marché dans le radar commercial. */
class RadarService extends Model
{
    protected $fillable = ['family', 'name', 'status', 'priority', 'terms', 'codes', 'references', 'position'];

    /** @return array<string, array{0: string, 1: bool}>  terme simplifié => [terme, suffit à lui seul] */
    public function words(): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) $this->terms) as $line) {
            $strong = !str_starts_with($line = trim($line), '?');
            $line = trim(ltrim($line, '? '));
            if (($k = Countries::plain($line)) !== '' && !($out[$k][1] ?? false)) {
                $out[$k] = [$line, $strong];
            }
        }
        return $out;
    }

    /** Codes CPV ou UNSPSC, par leur début. */
    public function prefixes(): array
    {
        return array_values(array_filter(preg_split('/\D+/', (string) $this->codes), fn ($c) => strlen($c) >= 3));
    }
}
