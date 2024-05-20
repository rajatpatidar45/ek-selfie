<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Utils\Constants;
use Illuminate\Http\Request;

class AppSettingsController extends Controller
{

    public function index()
    {
        $settings = AppSettings::get()->pluck('value', 'key')->toArray();

        if(isset($settings['app_locale'])){
            $locales = explode(',', $settings['app_locale']);
            $settings['languages'] = [];
            $all_languages = Constants::LANGUAGES;
            foreach($all_languages as $locale => $language){
                if(in_array($locale, $locales)){
                    array_push($settings['languages'], $language);
                }
            }
            
        }
        return $settings;
    }

}