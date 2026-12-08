<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use FlushesSiteCache;

    protected $fillable = ['name', 'slug', 'description', 'seo_title', 'seo_description', 'position'];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
