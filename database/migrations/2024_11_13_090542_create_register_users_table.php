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
        Schema::create('register_users', function (Blueprint $table) {
            $table->id();
            $table->integer('mail_recipient_id');
            $table->string('locale')->default('en');
            $table->string('mobile_number_country_code')->nullable();
            $table->string('email');
            $table->string('mobile_number');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('postal_code');
            $table->string('birthdate');
            $table->boolean('accept_mail_newsletter')->default(false);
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
        Schema::dropIfExists('register_users');
    }
};
