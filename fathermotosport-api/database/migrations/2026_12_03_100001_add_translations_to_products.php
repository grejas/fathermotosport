<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Traducciones guardadas del producto (en, pt): nombre, color, descripciones y ficha.
 * Antes la web las pedía a Google Translate en el navegador de cada visita: fallaban a
 * veces y Google no las indexaba. El español sigue en las columnas de siempre.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'translations')) {
            Schema::table('products', function (Blueprint $table) {
                $table->json('translations')->nullable()->after('specs');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'translations')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('translations');
            });
        }
    }
};
