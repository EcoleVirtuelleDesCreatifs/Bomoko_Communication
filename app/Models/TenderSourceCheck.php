<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une lecture d'une source. */
class TenderSourceCheck extends Model
{
    public const UPDATED_AT = null;
    protected $fillable = ['tender_source_id', 'status', 'found', 'created', 'full', 'ms', 'message'];
    protected $casts = ['full' => 'boolean'];
}
