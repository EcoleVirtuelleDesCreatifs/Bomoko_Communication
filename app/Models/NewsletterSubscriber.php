<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NewsletterSubscriber extends Model
{
    protected $fillable = ['email', 'status', 'token', 'source', 'unsubscribed_at'];
    protected $casts = ['unsubscribed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn ($s) => $s->token = $s->token ?: Str::random(48));
    }
}
