<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Llegadas a la tienda (una por sesión) con su origen: canal, fuente, campaña, país… */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id')->nullable()->index();
            $table->uuid('session_id')->nullable();
            $table->boolean('new_visitor')->nullable();
            $table->string('channel', 30)->index();
            $table->string('source', 80)->index();
            $table->string('medium', 80)->nullable();
            $table->string('campaign', 120)->nullable()->index();
            $table->string('content', 120)->nullable();
            $table->string('term', 120)->nullable();
            $table->string('referrer_host', 120)->nullable();
            $table->string('landing_path', 200)->nullable();
            $table->string('click_id_type', 20)->nullable();
            $table->string('locale', 8)->nullable();
            $table->string('device', 10)->nullable();
            $table->char('country', 2)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
