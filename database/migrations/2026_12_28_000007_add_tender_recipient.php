<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/** Liste des destinataires déjà enregistrée dans les réglages : ajoute l'adresse de BOMOKO. */
return new class extends Migration
{
    private const EMAIL = 'bilebossombra@bomoko-africa.com';

    public function up(): void
    {
        $saved = trim((string) Setting::where('key', 'veille_emails')->value('value'));
        if ($saved !== '' && !str_contains(strtolower($saved), self::EMAIL)) {
            Setting::put(['veille_emails' => $saved . "\n" . self::EMAIL]);
        }
    }

    public function down(): void
    {
    }
};
