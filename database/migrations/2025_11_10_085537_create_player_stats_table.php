<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('player_stats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('player_id')->nullable();
            $table->string('player_name')->nullable();
            $table->string('type'); // camera, filter
            $table->string('camera_type')->nullable(); // selfie, portrait, null
            $table->string('hand_type')->nullable(); // left, right, null
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('team_name')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->unsignedBigInteger('background_id')->nullable();
            $table->string('filter')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_stats');
    }
};
