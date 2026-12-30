<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journal d'un marché : modifications constatées, décisions, étapes et commentaires. */
class TenderEvent extends Model
{
    protected $fillable = ['tender_id', 'user_id', 'type', 'body', 'data'];
    protected $casts = ['data' => 'array'];

    public const TYPES = ['version' => 'Modification', 'official' => 'Statut officiel', 'class' => 'Classement', 'decision' => 'Décision', 'stage' => 'Étape', 'comment' => 'Commentaire', 'merge' => 'Rapprochement'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }
}
