<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recuperación por WhatsApp (whatsapp:recuperar): cuándo salió el mensaje del pedido
 * abandonado y, si falló, por qué. Un solo mensaje por pedido.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'whatsapp_recovery_sent_at')) {
                $table->timestamp('whatsapp_recovery_sent_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'whatsapp_recovery_error')) {
                $table->string('whatsapp_recovery_error', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_recovery_sent_at', 'whatsapp_recovery_error']);
        });
    }
};
