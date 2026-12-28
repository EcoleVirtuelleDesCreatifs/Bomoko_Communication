<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->char('hash', 40)->unique();              // sha1 du texte français
            $table->text('source');
            $table->text('target')->nullable();
            $table->string('status', 10)->default('missing')->index();   // missing | review | auto | manual
            $table->string('path')->nullable();              // première page où le texte a été vu
            $table->timestamps();
        });
        \Illuminate\Support\Facades\Cache::forget('seo.sitemap');
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
