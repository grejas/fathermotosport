<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visera extra de regalo del 3.er correo de recuperación (72 h): el color que eligió el
 * cliente y de qué pedido abandonado vino el regalo (uno por pedido abandonado).
 * Aditiva: ningún pedido existente cambia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'gift_visor_color_id')) {
                $table->foreignUuid('gift_visor_color_id')->nullable()->constrained('visor_colors')->nullOnDelete();
                $table->string('gift_visor_color', 100)->nullable();
                $table->foreignUuid('gift_from_order_id')->nullable()->constrained('orders')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'gift_visor_color_id')) {
                $table->dropConstrainedForeignId('gift_from_order_id');
                $table->dropConstrainedForeignId('gift_visor_color_id');
                $table->dropColumn('gift_visor_color');
            }
        });
    }
};
