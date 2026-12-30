<?php

namespace App\Models;

use App\Support\Veille\Countries;
use App\Support\Veille\Notice;
use App\Support\Veille\Scorer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Marché trouvé par le radar : une fiche par procédure, quel que soit le nombre de sites qui la publient. */
class Tender extends Model
{
    protected $fillable = ['tender_source_id', 'hash', 'kind', 'title', 'reference', 'buyer', 'country', 'category', 'summary', 'url', 'published_at', 'deadline_at', 'score', 'matched', 'status', 'emailed_at', 'alerted_at', 'reminded_at', 'last_seen_at',
        'type', 'candidate', 'relevance', 'services', 'evidence', 'locked', 'official', 'deadline_time', 'budget', 'currency', 'lots', 'eligibility', 'merged_into'];
    protected $casts = ['matched' => 'array', 'services' => 'array', 'lots' => 'array', 'locked' => 'boolean', 'budget' => 'float', 'published_at' => 'date', 'deadline_at' => 'date', 'emailed_at' => 'datetime', 'alerted_at' => 'datetime', 'reminded_at' => 'datetime', 'last_seen_at' => 'datetime'];
    protected $attributes = ['kind' => 'notice', 'status' => 'new', 'relevance' => 'off', 'eligibility' => 'confirm', 'type' => 'other', 'locked' => false];

    public const STATUSES = ['new' => 'À examiner', 'kept' => 'Retenu', 'dismissed' => 'Écarté'];
    public const ELIGIBILITY = ['eligible' => ['Éligible', 'done'], 'confirm' => ['Éligibilité à confirmer', 'scheduled'], 'partner' => ['Avec un partenaire autorisé', 'scheduled'], 'no' => ['Non éligible', 'new']];
    /** Statuts officiels qui ferment la procédure. */
    public const ENDED = ['cancelled', 'awarded'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(TenderSource::class, 'tender_source_id');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(TenderPublication::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TenderEvent::class)->latest('id');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(TenderCheck::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(TenderTask::class)->orderByRaw('done_at is not null')->orderByRaw('due_at is null')->orderBy('due_at');
    }

    public function bid(): HasOne
    {
        return $this->hasOne(TenderBid::class);
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(RadarAsset::class);
    }

    /** Avis de marchés, sans les actualités ni les besoins à venir ; une fiche fusionnée ne compte pas. */
    public function scopeNotices(Builder $q): Builder
    {
        return $q->where('kind', 'notice')->whereNull('merged_into');
    }

    /** Marchés qui correspondent à une expertise validée de BOMOKO. */
    public function scopeTargeted(Builder $q): Builder
    {
        return $q->whereIn('relevance', Scorer::TARGET);
    }

    /** Encore ouvert, ou sans date limite connue et publié depuis moins de deux mois. */
    public function scopeOpen(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->whereNull('official')->orWhereNotIn('official', self::ENDED))
            ->where(fn ($w) => $w->where(fn ($n) => $n->whereNull('deadline_at')->where(fn ($p) => $p->whereNull('published_at')->orWhere('published_at', '>=', today()->subDays(60)->toDateString())))->orWhere('deadline_at', '>=', today()->toDateString()));
    }

    /** Avis passés : date limite dépassée, marché annulé ou attribué. */
    public function scopeClosed(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->whereIn('official', self::ENDED)->orWhere('deadline_at', '<', today()->toDateString()));
    }

    public function countryName(): string
    {
        return Countries::name($this->country);
    }

    /** Statut officiel, distinct du suivi interne : clé de Notice::OFFICIAL. */
    public function officialStatus(): string
    {
        $d = $this->daysLeft();
        return match (true) {
            $this->kind === 'forecast' => 'forecast',
            in_array($this->official, [...self::ENDED, 'suspended'], true) => $this->official,
            $d === null => 'unknown',
            $d < 0 => 'closed',
            default => $this->official ?: 'open',
        };
    }

    public function typeLabel(): string
    {
        return Notice::TYPES[$this->type] ?? Notice::TYPES['other'];
    }

    public function log(string $type, ?string $body = null, array $data = [], ?int $user = null): TenderEvent
    {
        return $this->events()->create(['type' => $type, 'body' => $body, 'data' => $data ?: null, 'user_id' => $user]);
    }

    /** Statut d'éligibilité déduit des contrôles ; sans contrôle rempli, il reste à confirmer. */
    public function recheck(): string
    {
        $c = $this->checks()->get()->where('required', true)->where('state', '!=', 'na');
        $no = $c->where('state', 'no');
        $state = match (true) {
            $no->where('partner_ok', false)->isNotEmpty() => 'no',
            $no->isNotEmpty() => 'partner',
            $c->isNotEmpty() && $c->every(fn ($x) => $x->state === 'yes') => 'eligible',
            default => 'confirm',
        };
        $this->update(['eligibility' => $state]);
        return $state;
    }

    /** Date de publication de l'offre ; si le site ne la donne pas, jour où la veille l'a trouvée. */
    public function publishedLabel(string $format = 'D MMMM YYYY'): string
    {
        return $this->published_at ? 'Publiée le ' . $this->published_at->locale('fr')->isoFormat($format)
            : 'Publication non indiquée par le site, repérée le ' . $this->created_at->locale('fr')->isoFormat($format);
    }

    /** Jours restants avant la date limite ; vide si elle est inconnue. */
    public function daysLeft(): ?int
    {
        return $this->deadline_at ? (int) today()->diffInDays($this->deadline_at, false) : null;
    }

    public function deadlineLabel(): string
    {
        $d = $this->daysLeft();
        return match (true) {
            $d === null => 'Date limite à vérifier',
            $d < 0 => 'Clôturé',
            $d === 0 => "Aujourd'hui",
            $d === 1 => 'Demain',
            default => "Dans {$d} jours",
        };
    }
}
