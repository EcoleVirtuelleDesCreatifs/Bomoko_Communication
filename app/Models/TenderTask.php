<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenderTask extends Model
{
    protected $fillable = ['tender_id', 'owner_id', 'title', 'due_at', 'done_at'];
    protected $casts = ['due_at' => 'date', 'done_at' => 'datetime'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }
}
