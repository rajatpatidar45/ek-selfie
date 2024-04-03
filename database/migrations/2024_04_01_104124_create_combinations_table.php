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
        Schema::create('combinations', function (Blueprint $table) {
            $table->id();
            $table->string('combination_name');
            $table->string('asset_type')->default('image');
            $table->string('asset_path');
            $table->integer('capture_second')->default(0);

            $table->string('hand_type')->nullable();

            if(!Schema::hasColumn('combinations', 'team_id')){
                $table->unsignedBigInteger('team_id')->nullable();
                $table->foreign('team_id')->references('id')->on('teams');
            }

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('combinations');
    }
};
