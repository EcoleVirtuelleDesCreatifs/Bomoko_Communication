<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Descriptions Google des pages légales : ne remplace que les textes d'origine. */
return new class extends Migration
{
    private const DESCRIPTIONS = [
        'mentions-legales' => ["Mentions légales du site bomoko-africa.com : éditeur, directeur de la publication, hébergeur, propriété intellectuelle et crédits.", "Mentions légales du site bomoko-africa.com : identité de l'éditeur, propriété intellectuelle, responsabilité et droit applicable."],
        'confidentialite' => ["Comment BOMOKO collecte, utilise et protège vos données personnelles : formulaire de contact, newsletter, mesure d'audience et cookies.", "Comment BOMOKO collecte, utilise et protège vos données personnelles : formulaires, rendez-vous, newsletter, durées de conservation, cookies et droits."],
    ];

    public function up(): void
    {
        foreach (self::DESCRIPTIONS as $key => [$old, $new]) {
            DB::table('seo_pages')->where('key', $key)->where('description', $old)->update(['description' => $new, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Textes éditoriaux : rien à annuler.
    }
};
