<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Site officiel suivi par la veille des appels d'offres. */
class TenderSource extends Model
{
    protected $fillable = ['name', 'type', 'url', 'country', 'link_pattern', 'note', 'is_active', 'position', 'last_run_at', 'last_status', 'last_message', 'last_count', 'kind', 'found_url', 'fails', 'last_ok_at'];
    protected $casts = ['is_active' => 'boolean', 'last_run_at' => 'datetime', 'last_ok_at' => 'datetime'];
    protected $attributes = ['kind' => 'notice', 'fails' => 0];

    public const KINDS = ['notice' => 'Avis de marchés', 'news' => 'Actualités'];

    /** Résultat de la dernière lecture : [texte, couleur]. */
    public const STATES = ['ok' => ['Lue', 'done'], 'empty' => ['Aucun avis ouvert', 'draft'], 'blind' => ['Illisible', 'new'], 'error' => ['Erreur', 'new']];

    /** Façons de lire une source. */
    public const TYPES = [
        'page' => 'Page web (détection automatique)',
        'rss' => 'Flux RSS ou Atom',
        'worldbank' => 'Banque mondiale (interface officielle)',
        'ted' => 'Union européenne, TED (interface officielle)',
        'ocds' => 'Données ouvertes OCDS (JSON)',
        'undp' => 'PNUD (liste des avis)',
        'gdelt' => 'Presse mondiale, GDELT (interface officielle)',
        'manual' => 'À consulter à la main (site fermé aux programmes)',
    ];

    /** [texte, couleur] de l'état affiché. */
    public function state(): array
    {
        return $this->type === 'manual' ? ['À la main', 'draft'] : (self::STATES[$this->last_status] ?? ['Pas encore lue', 'draft']);
    }

    /** Une source en panne est réessayée à chaque recherche, puis chaque jour, puis chaque semaine. */
    public function resting(): bool
    {
        $hours = $this->fails >= 10 ? 167 : ($this->fails >= 3 ? 23 : 0);
        return $hours && $this->last_run_at?->gt(now()->subHours($hours));
    }

    /** Page à ouvrir dans un navigateur. */
    public function site(): string
    {
        return in_array($this->type, ['worldbank', 'ted', 'ocds', 'gdelt', 'rss'], true) ? 'https://' . parse_url($this->url, PHP_URL_HOST) : ($this->found_url ?: $this->url);
    }

    public function tenders(): HasMany
    {
        return $this->hasMany(Tender::class);
    }
}
