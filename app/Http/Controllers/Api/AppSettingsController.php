<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Utils\Constants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AppSettingsController extends Controller
{

    public function index(Request $request)
    {
        //    $host_url = 'https://dev-kiosk-selfie-v2.onmymobile.be';
        //    $isKiosk = str_contains($host_url, 'kiosk');
        //    Log::info('kiosk url'.$isKiosk);

        //     $storage_url = 'https://dev-selfie-v2.onmymobile.be'; // e.g. https://dev-selfie-v2.onmymobile.be
        //     $config_url =  config('app.url');
        //     Log::info('config url'.$config_url);
        //     if ($isKiosk) {
        //         $parsed = parse_url($storage_url);
        //         $scheme = $parsed['scheme'] ?? 'https';
        //         $host   = $parsed['host'] ?? '';

        //         // If already has kiosk somewhere, keep as-is
        //         if (!str_contains($host, 'kiosk')) {

        //             // dev-xxxx  -> dev-kiosk-xxxx
        //             if (str_starts_with($host, 'dev-')) {
        //                 $host = 'dev-kiosk-' . substr($host, 4); // remove "dev-"
        //             } else {
        //                 // xxxx -> kiosk-xxxx
        //                 $host = 'kiosk-' . $host;
        //             }
        //         }

        //         $storage_url = $scheme . '://' . $host;
        //     }

        //     Log::info('STORAGE URL: ' . $storage_url);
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

    public function show(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'keys' => 'nullable|array|min:1',
            'keys.*' => 'string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }
        try {
            $data = $validator->validated();
            $keys = $data['keys'] ?? [];
            if (count($keys) === 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation error',
                    'errors' => ['keys' => ['At least one key is required.']],
                ], 422);
            }

            $settings = AppSettings::whereIn('key', $keys)->pluck('value', 'key')->toArray();
            if (empty($settings)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Setting not found',
                ], 404);
            }
            Log::info('host  url'. $request->host());
            Log::info('full   url'. $request->fullUrl());
            $isKiosk = str_contains($request->host(), 'kiosk');
            Log::info('is kiosk'. $isKiosk);
            $storage_url = config('app.url'); // e.g. https://dev-selfie-v2.onmymobile.be
            Log::info('config url'. $storage_url);

            if ($isKiosk) {
                $parsed = parse_url($storage_url);
                $scheme = $parsed['scheme'] ?? 'https';
                $host   = $parsed['host'] ?? '';

                // If already has kiosk somewhere, keep as-is
                if (!str_contains($host, 'kiosk')) {

                    // dev-xxxx  -> dev-kiosk-xxxx
                    if (str_starts_with($host, 'dev-')) {
                        $host = 'dev-kiosk-' . substr($host, 4); // remove "dev-"
                    } else {
                        // xxxx -> kiosk-xxxx
                        $host = 'kiosk-' . $host;
                    }
                }

            }

            Log::info('STORAGE URL: ' . $storage_url);
            $values = [];
            foreach ($settings as $key => $value) {
                $values[$key] = $storage_url . '/storage/' . $value;
            }

            return response()->json([
                'status' => true,
                'values' => $values,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Unexpected error',
            ], 500);
        }
    }

    public function gif(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'camera_type' => 'required|in:portrait,selfie',
            'position' => 'nullable|in:middle,right',
            'hand_type' => 'nullable|in:left,right',
            'locale' => 'nullable|in:en,nl,fr,de',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $data = $validator->validated();
            $key = null;
            $locale = $data['locale'] ?? null;
            $localeRequested = !empty($locale);
            $value = null;

            if ($data['camera_type'] === 'portrait') {
                if (empty($data['position'])) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Validation error',
                        'errors' => ['position' => ['The position field is required.']],
                    ], 422);
                }

                $baseKey = $data['position'] === 'right'
                    ? Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF
                    : Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF;
                $key = $baseKey;

                if ($localeRequested) {
                    $localeKey = $baseKey . '_' . $locale;
                    $value = AppSettings::where('key', $localeKey)->value('value');
                    if ($value !== null) {
                        $key = $localeKey;
                    }
                }
            }

            if ($data['camera_type'] === 'selfie') {
                if (empty($data['hand_type'])) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Validation error',
                        'errors' => ['hand_type' => ['The hand_type field is required.']],
                    ], 422);
                }

                $baseKey = $data['hand_type'] === 'left'
                    ? Constants::APP_SETTINGS_SELFIE_LEFT_GIF
                    : Constants::APP_SETTINGS_SELFIE_RIGHT_GIF;
                $key = $baseKey;

                if ($localeRequested) {
                    $localeKey = $baseKey . '_' . $locale;
                    $value = AppSettings::where('key', $localeKey)->value('value');
                    if ($value !== null) {
                        $key = $localeKey;
                    }
                }
            }

            if ($value === null && !$localeRequested) {
                $value = $key ? AppSettings::where('key', $key)->value('value') : null;
            }
            if ($value === null) {
                return response()->json([
                    'status' => false,
                    'message' => 'Setting not found',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'key' => $key,
                'value' => config('app.url') . Storage::url($value),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Unexpected error',
            ], 500);
        }
    }
}
