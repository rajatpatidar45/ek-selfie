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
        Schema::table('player_media_counts', function (Blueprint $table) {
            $table->index(['player_id', 'created_at'], 'pmc_player_created_idx');
            $table->index(['player_id', 'type', 'created_at'], 'pmc_player_type_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('player_media_counts', function (Blueprint $table) {
            $table->dropIndex('pmc_player_created_idx');
            $table->dropIndex('pmc_player_type_created_idx');
        });
    }
};
