<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** L'adresse IP et le navigateur des visiteurs ne sont plus conservés avec leur demande. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', fn (Blueprint $table) => $table->dropColumn(['ip', 'user_agent']));
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
        });
    }
};
