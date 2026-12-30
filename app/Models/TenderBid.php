<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Candidature de BOMOKO : qualification, décision et suivi jusqu'au résultat. */
class TenderBid extends Model
{
    protected $fillable = ['tender_id', 'owner_id', 'stage', 'feasibility', 'potential', 'partners', 'cost', 'revenue', 'margin', 'decision', 'decided_by', 'decided_at', 'submitted_at', 'submitted_amount', 'proof', 'result_at', 'awarded_amount', 'reason'];
    protected $casts = ['cost' => 'float', 'revenue' => 'float', 'margin' => 'float', 'submitted_amount' => 'float', 'awarded_amount' => 'float', 'decided_at' => 'datetime', 'submitted_at' => 'date', 'result_at' => 'date'];
    protected $attributes = ['stage' => 'analyse'];

    public const STAGES = ['analyse' => 'Analyse', 'decision' => 'Décision GO / NO GO', 'preparation' => 'Préparation', 'validation' => 'Validation interne', 'submitted' => 'Soumise, en attente', 'won' => 'Remportée', 'lost' => 'Perdue', 'dropped' => 'Abandonnée'];
    public const ACTIVE = ['analyse', 'decision', 'preparation', 'validation'];
    /** Étapes ouvertes seulement après un GO. */
    public const AFTER_GO = ['preparation', 'validation', 'submitted', 'won', 'lost'];
    public const DECISIONS = ['go' => ['GO', 'done'], 'conditional' => ['GO sous conditions', 'scheduled'], 'follow' => ['À suivre', 'draft'], 'nogo' => ['NO GO', 'new']];
    public const RATINGS = ['0' => 'Nul', '1' => 'Faible', '2' => 'Moyen', '3' => 'Bon', '4' => 'Très bon'];

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
