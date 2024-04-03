<?php

namespace Database\Seeders;

use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        
        User::create([
            'name' => 'Admin',
            'email' => 'ximus@proximus.com',
            'role' => Constants::ROLE_ADMIN,
            'password' => bcrypt('hello@proximus'
            )]);
        User::factory()->count(20)->create();
    }
}