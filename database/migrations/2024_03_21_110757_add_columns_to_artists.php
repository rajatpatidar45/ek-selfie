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
        Schema::table('artists', function (Blueprint $table) {
            if(Schema::hasColumn('artists', 'fullimage')){
                $table->dropColumn('fullimage');
            }

            if(!Schema::hasColumn('artists', 'background_thumbnail')){
                $table->string('background_thumbnail')->nullable();
            }

            if(!Schema::hasColumn('artists', 'tshirt_thumbnail')){
                $table->string('tshirt_thumbnail')->nullable();
            }

            if(!Schema::hasColumn('artists', 'team_id')){
                $table->unsignedBigInteger('team_id')->nullable();
                $table->foreign('team_id')->references('id')->on('teams');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('artists', function (Blueprint $table) {
            if(!Schema::hasColumn('artists', 'fullimage')){
                $table->string('fullimage')->nullable();
            }
        });
    }
};
