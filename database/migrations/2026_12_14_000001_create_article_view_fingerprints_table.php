<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_view_fingerprints', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->date('day');
            $table->string('fp', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['article_id', 'day', 'fp'], 'avf_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_view_fingerprints');
    }
};
