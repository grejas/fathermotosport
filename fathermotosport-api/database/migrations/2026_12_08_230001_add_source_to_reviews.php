<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Canal donde se hizo la compra de la reseña cuando no fue en la web (p. ej. tiktok_live):
 * la web lo dice en la reseña, en lugar de "compra verificada".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'source')) {
                $table->string('source', 30)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
