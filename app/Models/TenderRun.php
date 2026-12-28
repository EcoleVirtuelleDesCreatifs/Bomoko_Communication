<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Passage de la veille : les sources sont lues une par une. */
class TenderRun extends Model
{
    protected $fillable = ['trigger', 'pending', 'total', 'found', 'created', 'failed', 'sent', 'message', 'finished_at'];
    protected $casts = ['pending' => 'array', 'finished_at' => 'datetime'];
}
