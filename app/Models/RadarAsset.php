<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Référentiel confidentiel de BOMOKO : pièces, références, CV, partenaires et inscriptions fournisseurs. */
class RadarAsset extends Model
{
    protected $fillable = ['owner_id', 'category', 'title', 'version', 'status', 'confidential', 'expires_at', 'countries', 'url', 'note', 'path', 'filename'];
    protected $casts = ['confidential' => 'boolean', 'expires_at' => 'date'];

    public const CATEGORIES = ['legal' => 'Pièce juridique', 'fiscal' => 'Pièce fiscale', 'social' => 'Pièce sociale', 'reference' => 'Référence', 'cv' => 'CV ou expert', 'template' => 'Modèle', 'partner' => 'Partenaire', 'registration' => 'Inscription fournisseur', 'other' => 'Autre'];
    public const STATUSES = ['todo' => 'À faire', 'pending' => 'En cours', 'active' => 'Validée', 'expired' => 'Expirée'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function tenders(): BelongsToMany
    {
        return $this->belongsToMany(Tender::class);
    }

    /** Une pièce confidentielle n'existe pas pour qui n'y a pas droit. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $q->when(!$user->radar('documents'), fn ($w) => $w->where('confidential', false));
    }

    public function daysLeft(): ?int
    {
        return $this->expires_at ? (int) today()->diffInDays($this->expires_at, false) : null;
    }
}
