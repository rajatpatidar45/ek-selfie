<?php

namespace Database\Seeders;

use App\Models\UserMedia;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\URL;

class ImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    { $data = UserMedia::all();
        if($data->isEmpty()){
            for($i=0; $i<20; $i++){
                UserMedia::create([
                    'user_id'=>rand(1,20),
                    'source_url'=>env('APP_URL') ."/images/alex_thumb.jpg",
                ]);
            }
        }
   
    }
}