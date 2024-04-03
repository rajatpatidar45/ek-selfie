<?php

namespace App\Utils;

use App\Models\AppSettings;

class Helpers
{
    public static function GetSetting($key){
        $setting = AppSettings::where('key', $key)->first();
        return $setting ? $setting->value : null;
    }
}