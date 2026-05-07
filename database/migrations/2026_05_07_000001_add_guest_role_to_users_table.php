<?php

use App\Utils\Constants;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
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
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement(sprintf(
            "ALTER TABLE users MODIFY role ENUM('%s', '%s', '%s', '%s') NOT NULL DEFAULT '%s'",
            Constants::ROLE_USER,
            Constants::ROLE_GUEST,
            Constants::ROLE_ADMIN,
            Constants::ROLE_PRINTER,
            Constants::ROLE_USER
        ));
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::table('users')
            ->where('role', Constants::ROLE_GUEST)
            ->update(['role' => Constants::ROLE_USER]);

        DB::statement(sprintf(
            "ALTER TABLE users MODIFY role ENUM('%s', '%s', '%s') NOT NULL DEFAULT '%s'",
            Constants::ROLE_USER,
            Constants::ROLE_ADMIN,
            Constants::ROLE_PRINTER,
            Constants::ROLE_USER
        ));
    }
};
