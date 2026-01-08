<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('media_assets', function (Blueprint $table) {
            $table->string('job_id')->nullable()->after('media_id');
        });
    }

    public function down()
    {
        Schema::table('media_assets', function (Blueprint $table) {
            $table->dropColumn('job_id');
        });
    }
};
