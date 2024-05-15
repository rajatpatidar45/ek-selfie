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
        Schema::table('media', function (Blueprint $table) {
            if(Schema::hasColumn('media', 'asset_path')){
                $table->string('asset_path')->nullable()->change();
            }
            if(Schema::hasColumn('media', 'asset_mime')){
                $table->string('asset_mime')->nullable()->change();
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
        Schema::table('media', function (Blueprint $table) {
            if(Schema::hasColumn('media', 'asset_path')){
                $table->string('asset_path')->nullable(false)->change();
            }
            if(Schema::hasColumn('media', 'asset_mime')){
                $table->string('asset_mime')->nullable(false)->change();
            }
        });
    }
};
