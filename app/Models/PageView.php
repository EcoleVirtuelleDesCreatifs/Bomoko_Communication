<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public const UPDATED_AT = null;
    protected $fillable = ['path', 'referrer_host', 'utm_source', 'device', 'visitor', 'day'];
    protected $casts = ['day' => 'date'];
}
