<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Valeurs par défaut (reprises de la maquette v5). */
    public const DEFAULTS = [
        'site_name' => 'BOMOKO',
        'site_tagline' => 'Agence de communication à Abidjan',
        'site_description' => "Agence de communication multiculturelle à vocation panafricaine basée à Abidjan.",
        'phone_display' => '',
        'phone_tel' => '',
        'whatsapp' => '',
        'email' => 'info@bomoko-africa.com',
        'email_presse' => 'info@bomoko-africa.com',
        'email_rh' => 'info@bomoko-africa.com',
        'notify_email' => 'afriquinfos.all@gmail.com',
        'address' => 'Immeuble Émeraude, 2 Plateaux',
        'city' => "Abidjan, Côte d'Ivoire",
        'opening_hours' => 'Lun – Ven · 8 h – 18 h',
        'geo_lat' => '5.3847',
        'geo_lng' => '-3.9959',
        'linkedin' => '', 'facebook' => '', 'x' => '', 'instagram' => '', 'youtube' => '',
        'booking_url' => '',
        'countries' => '',                  // vide : liste de Presence::DEFAULTS
        'kit_media' => '',
        'ga4_id' => '',
        'gsc_verification' => '',
        'bing_verification' => '',
        'default_og_image' => 'assets/img/og-bomoko.jpg',
        'title_suffix' => '| BOMOKO',
        'legal_form' => 'SAS', 'capital' => '10 000 000', 'rccm' => 'CI-ABJ-03-2022-B16-00105', 'idu' => 'CI-2022-0032003-D', 'ncc' => '2243445-Y',
        'artci_ref' => '',
        'legal_address' => 'Abidjan Plateau 01, Boîte Postale 12662',
        'publication_director' => '', 'host_info' => '',
        'head_scripts' => '',
    ];

    /** Informations légales attendues dans les mentions légales. */
    public const LEGAL = ['legal_form' => 'forme juridique', 'capital' => 'capital', 'rccm' => 'RCCM', 'idu' => 'IDU', 'legal_address' => 'siège social', 'ncc' => 'compte contribuable',
        'publication_director' => 'directeur de la publication', 'host_info' => 'hébergeur'];

    /** Date de la dernière réécriture des pages légales : à changer quand leur texte change. */
    public const LEGAL_TEXT_DATE = '2026-12-28';

    /** Date affichée sur les pages légales : le texte, ou une information légale modifiée depuis dans les paramètres. */
    public static function legalUpdatedAt(): string
    {
        $saved = static::whereIn('key', [...array_keys(self::LEGAL), 'artci_ref', 'site_name', 'address', 'city', 'email', 'phone_display', 'ga4_id'])->max('updated_at');
        return max(self::LEGAL_TEXT_DATE, substr((string) $saved, 0, 10));
    }

    /** @return array<int, string> libellés encore vides */
    public static function missingLegal(): array
    {
        return array_values(array_filter(self::LEGAL, fn ($label, $key) => !filled(self::get($key)), ARRAY_FILTER_USE_BOTH));
    }

    public static function all_cached(): array
    {
        // memo : une seule lecture du cache par page, au lieu d'une par réglage affiché
        $saved = Cache::memo()->rememberForever('settings.all', function () {
            $db = [];
            try {
                if (Schema::hasTable('settings')) {
                    $db = static::query()->pluck('value', 'key')->toArray();
                }
            } catch (\Throwable) {
            }
            return array_merge(self::DEFAULTS, array_filter($db, fn ($v) => $v !== null));
        });
        return $saved + self::DEFAULTS;     // réglage ajouté par une mise à jour, absent d'un cache plus ancien
    }

    public static function get(string $key, $default = null)
    {
        $all = static::all_cached();
        $v = $all[$key] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        Cache::memo()->forget('settings.all');
    }
}
