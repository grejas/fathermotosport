<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sales tax de EE. UU. con Stripe Tax: el cálculo que fijó el impuesto al crear el pedido
 * y la transacción que lo registra para la declaración cuando se paga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('tax_calculation_id')->nullable()->after('tax');
            $table->string('tax_transaction_id')->nullable()->after('tax_calculation_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['tax_calculation_id', 'tax_transaction_id']);
        });
    }
};
