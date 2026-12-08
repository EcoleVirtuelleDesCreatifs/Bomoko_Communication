<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sector extends Model
{
    use FlushesSiteCache;

    protected $fillable = ['name', 'slug', 'position'];

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
