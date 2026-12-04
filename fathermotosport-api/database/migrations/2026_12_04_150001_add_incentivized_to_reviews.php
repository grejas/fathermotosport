<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reseñas incentivadas (cupón por opinar). La ley de EE. UU. (FTC) y de Reino Unido (DMCC)
 * exige que se note en la reseña publicada. Se marca en la invitación (y la reseña lo
 * hereda) o a mano en el panel. Aditiva: todo lo existente queda en false.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'incentivized')) {
                $table->boolean('incentivized')->default(false)->after('is_approved');
            }
        });

        Schema::table('review_invitations', function (Blueprint $table) {
            if (! Schema::hasColumn('review_invitations', 'incentivized')) {
                $table->boolean('incentivized')->default(false)->after('channel');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (Schema::hasColumn('reviews', 'incentivized')) {
                $table->dropColumn('incentivized');
            }
        });

        Schema::table('review_invitations', function (Blueprint $table) {
            if (Schema::hasColumn('review_invitations', 'incentivized')) {
                $table->dropColumn('incentivized');
            }
        });
    }
};
