<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Ajoute l'emplacement « Bannière haut de page » aux emplacements déjà enregistrés,
    // sans toucher aux campagnes ni aux emplacements existants. Sans ligne `slots`,
    // l'admin utilise la liste par défaut, qui contient déjà cet emplacement.
    public function up(): void
    {
        $row = DB::table('admin_data')->where('key', 'slots')->first();
        if (! $row) {
            return;
        }
        $slots = json_decode($row->value ?? '[]', true);
        if (! is_array($slots) || collect($slots)->contains(fn ($s) => ($s['id'] ?? null) === 'top')) {
            return;
        }
        $slots[] = ['id' => 'top', 'name' => 'Bannière haut de page', 'where' => 'Sous la barre du haut, toutes les pages', 'w' => 970, 'h' => 90, 'format' => '970 × 90'];
        DB::table('admin_data')->where('key', 'slots')->update([
            'value' => json_encode($slots, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);
    }

    public function down(): void {}
};
