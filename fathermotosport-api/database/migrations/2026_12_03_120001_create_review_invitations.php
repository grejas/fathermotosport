<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invitaciones a reseñar para clientes que compraron por WhatsApp o TikTok (fuera de la
 * web). El equipo crea en el panel una por cliente y producto, se la manda por WhatsApp
 * y el cliente reseña desde un enlace único, sin cuenta. Un uso por enlace.
 *
 * reviews.review_invitation_id: la reseña vino de una invitación (compra confirmada por
 * el equipo al crearla). Aditiva: nada existente cambia de valor.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('review_invitations')) {
            Schema::create('review_invitations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('token', 40)->unique();
                $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('customer_name', 60);
                $table->string('customer_country', 2)->nullable();
                $table->string('customer_phone', 30)->nullable();
                $table->string('channel', 20)->default('whatsapp');
                $table->string('locale', 2)->default('es');
                $table->string('note', 255)->nullable();
                $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('used_at')->nullable();
                $table->timestamp('expires_at');
                $table->timestamps();
            });
        }

        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'review_invitation_id')) {
                $table->foreignUuid('review_invitation_id')->nullable()->after('order_id')
                    ->constrained('review_invitations')->nullOnDelete();
                $table->unique('review_invitation_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (Schema::hasColumn('reviews', 'review_invitation_id')) {
                $table->dropUnique(['review_invitation_id']);
                $table->dropConstrainedForeignId('review_invitation_id');
            }
        });
        Schema::dropIfExists('review_invitations');
    }
};
