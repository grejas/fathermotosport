<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de mensajes de campaña por WhatsApp: uno por contacto y campaña (evita duplicados). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_envios')) {
            return;
        }
        Schema::create('whatsapp_envios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('popup_lead_id')->constrained('popup_leads')->cascadeOnDelete();
            $table->string('campana', 40);
            $table->string('idioma', 5);
            $table->string('estado', 20); // enviado | fallido
            $table->string('wamid')->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamps();
            $table->unique(['popup_lead_id', 'campana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_envios');
    }
};
