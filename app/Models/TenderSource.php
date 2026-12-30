<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Site officiel suivi par la veille des appels d'offres. */
class TenderSource extends Model
{
    protected $fillable = ['name', 'type', 'url', 'country', 'link_pattern', 'note', 'is_active', 'position', 'last_run_at', 'last_status', 'last_message', 'last_count', 'kind', 'found_url', 'fails', 'last_ok_at', 'family', 'language', 'priority', 'terms'];
    protected $casts = ['is_active' => 'boolean', 'last_run_at' => 'datetime', 'last_ok_at' => 'datetime'];
    protected $attributes = ['kind' => 'notice', 'fails' => 0, 'priority' => 2];

    public const KINDS = ['notice' => 'Avis de marchés', 'news' => 'Actualités'];

    /** Résultat de la dernière lecture : [texte, couleur]. */
    public const STATES = ['ok' => ['Opérationnelle', 'done'], 'empty' => ['Aucun avis ouvert', 'draft'], 'partial' => ['Lecture partielle', 'scheduled'], 'odd' => ['Résultat inhabituel', 'scheduled'], 'blind' => ['Illisible', 'new'], 'error' => ['Indisponible', 'new'], 'restricted' => ['Accès restreint', 'new']];

    public const FAMILIES = ['national' => 'Portail national', 'ministere' => 'Ministère ou agence', 'bailleur' => 'Bailleur ou coopération', 'onu' => 'Nations unies', 'region' => 'Organisation régionale', 'ong' => 'ONG', 'presse' => 'Presse et régulateurs'];
    public const PRIORITIES = [1 => 'Stratégique : à chaque recherche, alerte en cas de panne', 2 => 'Ordinaire : à chaque recherche', 3 => 'Basse : une fois par jour'];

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
        return !$this->is_active ? ['Suspendue', 'draft'] : ($this->type === 'manual' ? ['À la main', 'draft'] : (self::STATES[$this->last_status] ?? ['Pas encore lue', 'draft']));
    }

    /** Une source en panne est réessayée à chaque recherche, puis chaque jour, puis chaque semaine. */
    public function resting(): bool
    {
        $hours = $this->fails >= 10 ? 167 : ($this->fails >= 3 || ($this->fails && $this->last_status === 'restricted') || $this->priority === 3 ? 23 : 0);
        return $hours && $this->last_run_at?->gt(now()->subHours($hours));
    }

    /** Page à ouvrir dans un navigateur. */
    public function site(): string
    {
        return in_array($this->type, ['worldbank', 'ted', 'ocds', 'gdelt', 'rss'], true) ? 'https://' . parse_url($this->url, PHP_URL_HOST) : ($this->found_url ?: $this->url);
    }

    /** Prochaine lecture prévue pour une source mise au repos. */
    public function nextTry(): ?\Illuminate\Support\Carbon
    {
        return $this->resting() ? $this->last_run_at->copy()->addHours($this->fails >= 10 ? 167 : 23) : null;
    }

    public function checks(): HasMany
    {
        return $this->hasMany(TenderSourceCheck::class);
    }

    public function tenders(): HasMany
    {
        return $this->hasMany(Tender::class);
    }
}
