<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * De dónde llegó el comprador (utm_source/medium/campaign/content, landing y los ids de
 * clic de TikTok, Meta y Google): para saber qué cuenta o anuncio trae ventas, no solo
 * visitas. Aditiva y nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'attribution')) {
                $table->json('attribution')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'attribution')) {
                $table->dropColumn('attribution');
            }
        });
    }
};
