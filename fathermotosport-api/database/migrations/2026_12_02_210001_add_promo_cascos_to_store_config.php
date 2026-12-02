<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Promo "2 o más cascos": con N cascos en el pedido, X% de descuento a todos los cascos.
 * Se maneja desde el panel (Configuración de la tienda). Se deja ACTIVA al 15% con 2
 * cascos (pedido de Gerson, 2-dic-2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_config', function (Blueprint $table) {
            $table->boolean('promo_cascos_activa')->default(false);
            $table->decimal('promo_cascos_porcentaje', 5, 2)->default(15);
            $table->unsignedTinyInteger('promo_cascos_minimo')->default(2);
            $table->unsignedBigInteger('promo_cascos_categoria_id')->default(1);
            $table->date('promo_cascos_hasta')->nullable();
        });

        DB::table('store_config')->update(['promo_cascos_activa' => true]);
    }

    public function down(): void
    {
        Schema::table('store_config', function (Blueprint $table) {
            $table->dropColumn(['promo_cascos_activa', 'promo_cascos_porcentaje', 'promo_cascos_minimo', 'promo_cascos_categoria_id', 'promo_cascos_hasta']);
        });
    }
};
