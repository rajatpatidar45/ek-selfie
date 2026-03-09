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
        Schema::table('printers', function (Blueprint $table) {
            $table->string('booth_name')->after('printer_name');
            $table->boolean('print_module_active')->default(false)->after('status');
            $table->boolean('automation_enabled')->default(false) ->after('print_module_active');
            $table->boolean('reset_flag')->default(false)->after('automation_enabled');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('printers', function (Blueprint $table) {
            $table->dropColumn([
                'booth_name',
                'print_module_active',
                'automation_enabled',
                'reset_flag',
            ]);
        });
    }
};
