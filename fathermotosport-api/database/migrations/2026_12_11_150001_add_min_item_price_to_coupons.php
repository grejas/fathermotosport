<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            // Cupón solo para productos con precio unitario mayor a este monto (null = todo el carrito).
            $table->decimal('min_item_price', 10, 2)->nullable()->after('minimum_amount');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('min_item_price');
        });
    }
};
