<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('backgrounds', function (Blueprint $table) {
            $table->boolean('render_in_app')->default(true)->after('camera_type');
            $table->boolean('render_in_kiosk')->default(true)->after('render_in_app');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('backgrounds', function (Blueprint $table) {
            $table->dropColumn(['render_in_app', 'render_in_kiosk']);
        });
    }
};
