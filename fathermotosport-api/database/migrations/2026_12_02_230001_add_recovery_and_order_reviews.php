<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recuperación de carritos (3 correos) y reseñas pedidas por correo tras la entrega.
 *
 * - orders.cart_recovery_step / cart_recovery_sent_at: por qué correo de la secuencia va el pedido
 *   abandonado (0 = ninguno, 1 = 1 h, 2 = 24 h, 3 = 72 h). Un correo por paso, nunca dos.
 * - orders.review_requested_at: cuándo se pidió la reseña (una sola vez por pedido).
 * - reviews.order_id / author_name / author_country: reseña escrita desde el enlace del
 *   correo, también por quien compró sin cuenta (user_id pasa a ser opcional). Una por
 *   producto y pedido.
 *
 * Aditiva: nada existente cambia de valor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'cart_recovery_step')) {
                $table->unsignedTinyInteger('cart_recovery_step')->default(0);
            }
            if (! Schema::hasColumn('orders', 'cart_recovery_sent_at')) {
                $table->timestamp('cart_recovery_sent_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'review_requested_at')) {
                $table->timestamp('review_requested_at')->nullable();
            }
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignUuid('user_id')->nullable()->change();
        });

        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'order_id')) {
                $table->foreignUuid('order_id')->nullable()->after('user_id')->constrained('orders')->nullOnDelete();
                $table->string('author_name', 60)->nullable()->after('order_id');
                $table->string('author_country', 2)->nullable()->after('author_name');
                $table->unique(['order_id', 'product_id']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (Schema::hasColumn('reviews', 'order_id')) {
                $table->dropUnique(['order_id', 'product_id']);
                $table->dropConstrainedForeignId('order_id');
                $table->dropColumn(['author_name', 'author_country']);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['cart_recovery_step', 'cart_recovery_sent_at', 'review_requested_at']);
        });
    }
};
