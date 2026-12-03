<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'show_last')) {
            Schema::table('products', function (Blueprint $table) {
                // Manda el producto al final de su categoría en el catálogo, sin importar la fecha.
                $table->boolean('show_last')->default(false)->after('released_at')->index();
            });
        }

        // Pedido de Gerson (3-dic-2026): el Pista GP R Gloss Black va al final de la lista de cascos.
        DB::table('products')->where('slug', 'casco-agv-pista-gp-r-gloss-black')->update(['show_last' => true]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['show_last']);
            $table->dropColumn('show_last');
        });
    }
};
