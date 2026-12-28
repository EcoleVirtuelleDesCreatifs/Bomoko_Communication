<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    /** Durée annoncée dans la politique de confidentialité ; le tableau de bord n'affiche pas plus de 12 mois. */
    public const RETENTION_MONTHS = 13;

    /** Supprime les visites trop anciennes, au plus une fois par jour. */
    public static function purgeExpired(): void
    {
        if (\Illuminate\Support\Facades\Cache::add('page_views.purge', true, now()->addDay())) {
            static::where('day', '<', now()->subMonths(self::RETENTION_MONTHS)->toDateString())->delete();
        }
    }

    public const UPDATED_AT = null;
    protected $fillable = ['path', 'referrer_host', 'utm_source', 'device', 'visitor', 'day'];
    protected $casts = ['day' => 'date'];
}
