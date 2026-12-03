<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * payments.currency era un enum (USD, BOB, BRL): un cobro en EUR (Scalapay) o MXN
 * (Mercado Pago) fallaba al guardarse. Pasa a texto de 10 caracteres; los valores
 * existentes no cambian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('currency', 10)->default('USD')->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('currency', ['USD', 'BOB', 'BRL'])->default('USD')->change();
        });
    }
};
