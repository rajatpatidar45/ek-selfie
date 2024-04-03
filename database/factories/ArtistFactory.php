<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Artist>
 */
class ArtistFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $items = [
            [
               'thumb' =>  'alex_thumb.jpg',
               'full' => 'alex_full.png',
            ],
            [
                'thumb' =>  'metejoor_thumb.jpg',
                'full' =>  'metejoor_full.png',
            ]
        ];

        $index = rand(0,1);
        $item = $items[$index];
        return [
            //
            "name" => $this->faker->name(),
            'thumbnail' =>  env('APP_URL') ."/images/" . $item['thumb'],
            'fullimage' => env('APP_URL') ."/images/" .$item['full'],
            'is_active' => true
        ];
    }
}