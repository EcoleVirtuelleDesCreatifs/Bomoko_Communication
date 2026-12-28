<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Site officiel suivi par la veille des appels d'offres. */
class TenderSource extends Model
{
    protected $fillable = ['name', 'type', 'url', 'country', 'link_pattern', 'note', 'is_active', 'position', 'last_run_at', 'last_status', 'last_message', 'last_count'];
    protected $casts = ['is_active' => 'boolean', 'last_run_at' => 'datetime'];

    /** Façons de lire une source. */
    public const TYPES = [
        'page' => 'Page web (détection automatique)',
        'rss' => 'Flux RSS ou Atom',
        'worldbank' => 'Banque mondiale (interface officielle)',
        'ted' => 'Union européenne, TED (interface officielle)',
        'ocds' => 'Données ouvertes OCDS (JSON)',
        'undp' => 'PNUD (liste des avis)',
        'manual' => 'À consulter à la main (site fermé aux programmes)',
    ];

    public function tenders(): HasMany
    {
        return $this->hasMany(Tender::class);
    }
}
