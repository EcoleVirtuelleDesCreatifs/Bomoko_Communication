<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Client extends Model
{
    use FlushesSiteCache;

    protected $fillable = ['sector_id', 'name', 'country', 'logo', 'logo_width', 'logo_height', 'website', 'description', 'on_home', 'is_active', 'position'];
    protected $casts = ['on_home' => 'boolean', 'is_active' => 'boolean'];

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    public function logoUrl(): ?string
    {
        return media_url($this->logo);
    }
}
