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
        $users = [
            [
            'name' => 'Admin',
            'email' => 'ximus@proximus.com',
            'role' => Constants::ROLE_ADMIN,
            'password' => bcrypt('hello@proximus')
            ],
            [
                'name' => 'Rahul Singh',
                'email' => 'rahul@pixelstudio.be',
                'role' => Constants::ROLE_ADMIN,
                'password' => bcrypt('5jtUyNhlJcZdSAJt')
            ],
            [
                'name' => 'Michael Steurs',
                'email' => 'michael@pixelstudio.be',
                'role' => Constants::ROLE_ADMIN,
                'password' => bcrypt('AxpxEgyXO64prJIn')
            ],
            [
                'name' => 'Ian Verbeek',
                'email' => 'ian@macit.be',
                'role' => Constants::ROLE_ADMIN,
                'password' => bcrypt('yAopNkvSozcjj3wD')
            ],
            [
                'name' => 'Prashu Patel',
                'email' => 'prashu@pixelstudio.be',
                'role' => Constants::ROLE_ADMIN,
                'password' => bcrypt('cQc8NIGpadzMTjRss')
            ],
            [
                'name' => 'Jayant Patidar',
                'email' => 'jayant@pixelstudio.be',
                'role' => Constants::ROLE_ADMIN,
                'password' => bcrypt('KVYTfix3RBxFG2OH')
            ],
            [
                'name' => 'Video Converter user',
                'email' => 'rajat@pixelstudio.be',
                'role' => Constants::ROLE_PRINTER,
                'password' => bcrypt('R1vHZJmDnVCcOByc')
            ]
        ];

        foreach ($users as $user) {
            $exists = User::where('email', $user['email'])->exists();
            if (!$exists) {
                User::create($user);
            }
        }
    }
}