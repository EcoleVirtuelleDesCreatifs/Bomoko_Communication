<?php

namespace App\Models;

use App\Support\Veille\Countries;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Avis d'appel d'offres trouvé par la veille. */
class Tender extends Model
{
    protected $fillable = ['tender_source_id', 'hash', 'kind', 'title', 'reference', 'buyer', 'country', 'category', 'summary', 'url', 'published_at', 'deadline_at', 'score', 'matched', 'status', 'emailed_at', 'alerted_at', 'reminded_at', 'last_seen_at'];
    protected $casts = ['matched' => 'array', 'published_at' => 'date', 'deadline_at' => 'date', 'emailed_at' => 'datetime', 'alerted_at' => 'datetime', 'reminded_at' => 'datetime', 'last_seen_at' => 'datetime'];

    public const STATUSES = ['new' => 'À examiner', 'kept' => 'Retenu', 'dismissed' => 'Écarté'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(TenderSource::class, 'tender_source_id');
    }

    /** Avis de marchés, sans les actualités. */
    public function scopeNotices(Builder $q): Builder
    {
        return $q->where('kind', 'notice');
    }

    /** Encore ouvert, ou sans date limite connue et publié depuis moins de deux mois. */
    public function scopeOpen(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->where(fn ($n) => $n->whereNull('deadline_at')->where(fn ($p) => $p->whereNull('published_at')->orWhere('published_at', '>=', today()->subDays(60)->toDateString())))->orWhere('deadline_at', '>=', today()->toDateString()));
    }

    public function countryName(): string
    {
        return Countries::name($this->country);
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
