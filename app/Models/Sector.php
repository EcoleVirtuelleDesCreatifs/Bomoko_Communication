<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sector extends Model
{
    use FlushesSiteCache;

    protected $fillable = ['name', 'slug', 'position', 'displayed_count'];
    protected $casts = ['displayed_count' => 'integer'];

    /** Nombre affiché sur le site : celui saisi dans le tableau de bord, sinon le nombre de références actives. */
    public function total(): int
    {
        return $this->displayed_count ?? (int) ($this->clients_count ?? $this->clients()->where('is_active', true)->count());
    }

    /** Total des références affiché sur l'accueil et la page Références. */
    public static function grandTotal(): int
    {
        return static::withCount(['clients' => fn ($q) => $q->where('is_active', true)])->get()->sum(fn (self $s) => $s->total())
            + Client::where('is_active', true)->whereNull('sector_id')->count();
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
