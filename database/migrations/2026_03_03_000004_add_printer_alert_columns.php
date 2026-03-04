<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('printers', function (Blueprint $table) {
            $table->timestamp('alert_3')->nullable()->after('status');
            $table->timestamp('alert_2')->nullable()->after('alert_3');
            $table->timestamp('alert_1')->nullable()->after('alert_2');
        });
    }

    public function down(): void
    {
        Schema::table('printers', function (Blueprint $table) {
            $table->dropColumn([
                'alert_3',
                'alert_2',
                'alert_1',
            ]);
        });
    }
};
