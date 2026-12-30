<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une même procédure vue sur un site donné. */
class TenderPublication extends Model
{
    protected $fillable = ['tender_id', 'tender_source_id', 'hash', 'url', 'reference', 'deadline_at', 'last_seen_at'];
    protected $casts = ['deadline_at' => 'date', 'last_seen_at' => 'datetime'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(TenderSource::class, 'tender_source_id');
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }
}
