<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('player_stats', function (Blueprint $table) {
            $table->boolean('is_kiosk_mode')->default(false)->after('filter');
            $table->index(['is_kiosk_mode', 'created_at'], 'ps_kiosk_created_idx');
        });

        Schema::table('player_media_counts', function (Blueprint $table) {
            $table->boolean('is_kiosk_mode')->default(false)->after('count');
            $table->index(['is_kiosk_mode', 'created_at'], 'pmc_kiosk_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('player_stats', function (Blueprint $table) {
            $table->dropIndex('ps_kiosk_created_idx');
            $table->dropColumn('is_kiosk_mode');
        });

        Schema::table('player_media_counts', function (Blueprint $table) {
            $table->dropIndex('pmc_kiosk_created_idx');
            $table->dropColumn('is_kiosk_mode');
        });
    }
};
