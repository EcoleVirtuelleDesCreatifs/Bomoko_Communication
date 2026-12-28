<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Informations légales relevées sur le papier à en-tête de BOMOKO : ne remplit que les champs vides. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['legal_form', 'capital', 'rccm', 'idu', 'ncc', 'legal_address'] as $key) {
            // Un champ enregistré vide dans les paramètres passerait avant la valeur par défaut
            DB::table('settings')->where('key', $key)->where(fn ($q) => $q->whereNull('value')->orWhere('value', ''))
                ->update(['value' => Setting::DEFAULTS[$key], 'updated_at' => now()]);
        }
        Cache::forget('settings.all');
    }

    public function down(): void
    {
        // Rien à annuler : ces valeurs se modifient dans Paramètres › Mentions légales.
    }
};
