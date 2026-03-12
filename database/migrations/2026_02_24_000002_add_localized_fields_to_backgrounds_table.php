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
            $table->string('fr_name')->nullable()->after('name');
            $table->string('nl_name')->nullable()->after('fr_name');
            $table->string('de_name')->nullable()->after('nl_name');
            $table->text('fr_message')->nullable()->after('message');
            $table->text('nl_message')->nullable()->after('fr_message');
            $table->text('de_message')->nullable()->after('nl_message');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('backgrounds', function (Blueprint $table) {
            $table->dropColumn([
                'fr_name',
                'nl_name',
                'de_name',
                'fr_message',
                'nl_message',
                'de_message',
            ]);
        });
    }
};

