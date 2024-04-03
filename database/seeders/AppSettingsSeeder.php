<?php

namespace Database\Seeders;

use App\Utils\Constants;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\URL;
use App\Models\AppSettings;

class AppSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //
        \App\Models\AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_CSS,
            'value' => ''
        ]);
        AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_TRANSLATION_URL,
            'value' => URL::to('/') . '/translations/translations.json'
        ]);
        AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_MAIN_LOGO,
            'value' => URL::to('/storage/image').'/main_logo_image.jpg',
        ]);
        AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_SECOND_LOGO,
            'value' => URL::to('/storage/image').'/second_logo_image.jpg',
        ]);
        AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_APP_BACKGROUND_COLOR,
            'value' => '#f1f1f1'
        ]);
        AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE,
            'value' => URL::to('/storage/image') . '/background_image.jpg'
        ]);
        AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_PRIMARY_COLOR,
            'value' => '#542791'
        ]);
        AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_SECONDARY_COLOR,
            'value' => '#40C1E1'
        ]);
        AppSettings::updateOrCreate([
            'key' => Constants::APP_SETTINGS_REGISTRATION_REQUIRED,
            'value' => 0
        ]);
    }
}