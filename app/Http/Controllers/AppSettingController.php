<?php

namespace App\Http\Controllers;

use App\Models\AppSettings;
use App\Models\PrinterAllowedIp;

use Illuminate\Http\Request;
use App\Utils\Constants;
use Exception;
use Illuminate\Support\Facades\Log;
use Image;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Storage;

class AppSettingController extends Controller
{
    /**
     * Show the application users.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $settings = AppSettings::pluck('value', 'key')->toArray();
        $settings['is_video_reel_app'] = $settings['is_video_reel_app'] ?? 0;
        $settings['is_video_reel_kiosk'] = $settings['is_video_reel_kiosk'] ?? 0;
        $printerAllowedIps = PrinterAllowedIp::query()
            ->orderBy('ip_address')
            ->pluck('ip_address')
            ->toArray();
        $selfieGifKeys = [];
        $portraitGifKeys = [];
        foreach (Constants::SELFIE_GIF_LOCALES as $locale) {
            $selfieGifKeys[] = Constants::APP_SETTINGS_SELFIE_LEFT_GIF . '_' . $locale;
            $selfieGifKeys[] = Constants::APP_SETTINGS_SELFIE_RIGHT_GIF . '_' . $locale;
            $portraitGifKeys[] = Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF . '_' . $locale;
            $portraitGifKeys[] = Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF . '_' . $locale;
        }
        $assetKeys = [
            Constants::APP_SETTINGS_PORTRAIT_OVERLAY_IMAGE,
            Constants::APP_SETTINGS_SELFIE_OVERLAY_IMAGE,
            Constants::APP_SETTINGS_PORTRAIT_FLAMES_OVERLAY_IMAGE,
            Constants::APP_SETTINGS_PORTRAIT_DEVILS_OVERLAY_IMAGE,
            Constants::APP_SETTINGS_SELFIE_FLAMES_OVERLAY_IMAGE,
            Constants::APP_SETTINGS_SELFIE_DEVILS_OVERLAY_IMAGE,
            Constants::APP_SETTINGS_SPLASH_SCREEN_GIF_IMAGE,
            Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF,
            Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF,
            Constants::APP_SETTINGS_SELFIE_LEFT_GIF,
            Constants::APP_SETTINGS_SELFIE_RIGHT_GIF,
            'video_reel_image',
            ...$selfieGifKeys,
            ...$portraitGifKeys,
        ];

        // foreach ($assetKeys as $key) {
        //     if (!empty($settings[$key])) {
        //         $settings[$key] = Storage::url($settings[$key]);
        //     }
        // }

        foreach ($assetKeys as $key) {
            if (!empty($settings[$key])) {
                $value = $settings[$key];
                $settings[$key] = str_starts_with($value, '/storage/')
                    ? $value
                    : Storage::url($value);
            }
        }

        $response['settings'] = $settings;
        $response['printerAllowedIps'] = $printerAllowedIps;
        return view('app_settings',$response);
    }

    public function update(Request $request){
        // print_r($request->all()); exit;
        $validationRules = [
            Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_APP_WELCOME_BACKGROUND_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_FUNFACTOR_WITH_PHOTO_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_FUNFACTOR_WITH_FILTER_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_MAIN_LOGO => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_SECOND_LOGO => ['mimes:jpeg,png,jpg'],
            'device_restriction_logo' => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_PORTRAIT_OVERLAY_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_SELFIE_OVERLAY_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_PORTRAIT_FLAMES_OVERLAY_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_PORTRAIT_DEVILS_OVERLAY_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_SELFIE_FLAMES_OVERLAY_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_SELFIE_DEVILS_OVERLAY_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_SPLASH_SCREEN_GIF_IMAGE => ['mimes:gif'],
            Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF => ['mimes:gif'],
            Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF => ['mimes:gif'],
            Constants::APP_SETTINGS_SELFIE_LEFT_GIF => ['mimes:gif'],
            Constants::APP_SETTINGS_SELFIE_RIGHT_GIF => ['mimes:gif'],
            'video_reel_image' => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_STAGING_PASSCODE => ['nullable','required_if:settings.is_protected,1','digits:4'],
            Constants::APP_SETTINGS_KIOSK_PASSCODE => ['nullable','required_if:settings.is_kiosk_protected,1','digits:4'],
            'settings.ios_version' => ['nullable', 'integer'],
            'settings.ipad_version' => ['nullable', 'integer'],
            'settings.android_version' => ['nullable', 'integer'],
            'printer_allowed_ips' => ['nullable', function ($attribute, $value, $fail) {
                $ips = preg_split('/[\s,]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY);

                foreach ($ips as $ip) {
                    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                        $fail("The {$ip} value is not a valid IP address.");
                    }
                }
            }],
        ];
        foreach (Constants::SELFIE_GIF_LOCALES as $locale) {
            $validationRules[Constants::APP_SETTINGS_SELFIE_LEFT_GIF . '_' . $locale] = ['mimes:gif'];
            $validationRules[Constants::APP_SETTINGS_SELFIE_RIGHT_GIF . '_' . $locale] = ['mimes:gif'];
            $validationRules[Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF . '_' . $locale] = ['mimes:gif'];
            $validationRules[Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF . '_' . $locale] = ['mimes:gif'];
        }
        $validationMessages = [
            'settings.staging_passcode.required_if' => 'Please enter a staging passcode when staging protection is enabled.',
            'settings.staging_passcode.digits'      => 'The staging passcode must be exactly 4 digits.',

            'settings.kiosk_passcode.required_if'   => 'Please enter a kiosk passcode when kiosk protection is enabled.',
            'settings.kiosk_passcode.digits'        => 'The kiosk passcode must be exactly 4 digits.',
        ];

        $this->validate($request, $validationRules, $validationMessages);

        $requeseted_background_image = $request->file( Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE);
        $requeseted_welcome_background_image = $request->file( Constants::APP_SETTINGS_APP_WELCOME_BACKGROUND_IMAGE);
        $requested_funfactor_with_photo_image = $request->file(Constants::APP_SETTINGS_FUNFACTOR_WITH_PHOTO_IMAGE);
        $requested_funfactor_with_filter_image = $request->file(Constants::APP_SETTINGS_FUNFACTOR_WITH_FILTER_IMAGE);
        $requeseted_main_logo_image = $request->file( Constants::APP_SETTINGS_MAIN_LOGO);
        $requeseted_second_logo_image = $request->file( Constants::APP_SETTINGS_SECOND_LOGO); 
        $requeseted_device_restriction_logo = $request->file('device_restriction_logo');
        $requeseted_no_background_image = $request->file('no_background_image');
        $requeseted_generate_background_image = $request->file('generate_background_image');
        $requeseted_video_reel_image = $request->file('video_reel_image');
        $requeseted_portrait_overlay_image = $request->file(Constants::APP_SETTINGS_PORTRAIT_OVERLAY_IMAGE);
        $requeseted_selfie_overlay_image = $request->file(Constants::APP_SETTINGS_SELFIE_OVERLAY_IMAGE);
        $requested_portrait_flames_overlay_image = $request->file(Constants::APP_SETTINGS_PORTRAIT_FLAMES_OVERLAY_IMAGE);
        $requested_portrait_devils_overlay_image = $request->file(Constants::APP_SETTINGS_PORTRAIT_DEVILS_OVERLAY_IMAGE);
        $requested_selfie_flames_overlay_image = $request->file(Constants::APP_SETTINGS_SELFIE_FLAMES_OVERLAY_IMAGE);
        $requested_selfie_devils_overlay_image = $request->file(Constants::APP_SETTINGS_SELFIE_DEVILS_OVERLAY_IMAGE);
        $requested_splash_screen_gif_image = $request->file(Constants::APP_SETTINGS_SPLASH_SCREEN_GIF_IMAGE);
        $requeseted_portrait_right_gif = $request->file(Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF);
        $requeseted_portrait_middle_gif = $request->file(Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF);
        $requeseted_selfie_left_gif = $request->file(Constants::APP_SETTINGS_SELFIE_LEFT_GIF);
        $requeseted_selfie_right_gif = $request->file(Constants::APP_SETTINGS_SELFIE_RIGHT_GIF);
        $requested_selfie_left_gifs = [];
        $requested_selfie_right_gifs = [];
        $requested_portrait_right_gifs = [];
        $requested_portrait_middle_gifs = [];
        foreach (Constants::SELFIE_GIF_LOCALES as $locale) {
            $requested_selfie_left_gifs[$locale] = $request->file(Constants::APP_SETTINGS_SELFIE_LEFT_GIF . '_' . $locale);
            $requested_selfie_right_gifs[$locale] = $request->file(Constants::APP_SETTINGS_SELFIE_RIGHT_GIF . '_' . $locale);
            $requested_portrait_right_gifs[$locale] = $request->file(Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF . '_' . $locale);
            $requested_portrait_middle_gifs[$locale] = $request->file(Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF . '_' . $locale);
        }

       
        $background_image_path =$requeseted_background_image? $requeseted_background_image->store('image', 'public'): null;
        $main_logo_image_path = $requeseted_main_logo_image ? $requeseted_main_logo_image->store('image', 'public'): null;
        $second_logo_image_path =$requeseted_second_logo_image  ? $requeseted_second_logo_image ->store('image', 'public'): null;
        $device_restriction_logo_path = $requeseted_device_restriction_logo ? $requeseted_device_restriction_logo->store('image', 'public') : null;
        $background_welcome_image_path =$requeseted_welcome_background_image  ? $requeseted_welcome_background_image ->store('image', 'public'): null;
        $funfactor_with_photo_image_path = $requested_funfactor_with_photo_image ? $requested_funfactor_with_photo_image->store('image', 'public') : null;
        $funfactor_with_filter_image_path = $requested_funfactor_with_filter_image ? $requested_funfactor_with_filter_image->store('image', 'public') : null;
        $no_background_image_path = $requeseted_no_background_image  ? $requeseted_no_background_image ->store('image', 'public'): null;
        $generate_background_image_path = $requeseted_generate_background_image  ? $requeseted_generate_background_image ->store('image', 'public'): null;
        $video_reel_image_path = $requeseted_video_reel_image ? $requeseted_video_reel_image->store('image', 'public') : null;
        $portrait_overlay_image_path = $requeseted_portrait_overlay_image ? $requeseted_portrait_overlay_image->store('image', 'public'): null;
        $selfie_overlay_image_path = $requeseted_selfie_overlay_image ? $requeseted_selfie_overlay_image->store('image', 'public'): null;
        $portrait_flames_overlay_image_path = $requested_portrait_flames_overlay_image ? $requested_portrait_flames_overlay_image->store('image', 'public') : null;
        $portrait_devils_overlay_image_path = $requested_portrait_devils_overlay_image ? $requested_portrait_devils_overlay_image->store('image', 'public') : null;
        $selfie_flames_overlay_image_path = $requested_selfie_flames_overlay_image ? $requested_selfie_flames_overlay_image->store('image', 'public') : null;
        $selfie_devils_overlay_image_path = $requested_selfie_devils_overlay_image ? $requested_selfie_devils_overlay_image->store('image', 'public') : null;
        $splash_screen_gif_image_path = $requested_splash_screen_gif_image ? $requested_splash_screen_gif_image->store('image', 'public') : null;
        $portrait_right_gif_path = $requeseted_portrait_right_gif ? $requeseted_portrait_right_gif->store('image', 'public'): null;
        $portrait_middle_gif_path = $requeseted_portrait_middle_gif ? $requeseted_portrait_middle_gif->store('image', 'public'): null;
        $selfie_left_gif_path = $requeseted_selfie_left_gif ? $requeseted_selfie_left_gif->store('image', 'public'): null;
        $selfie_right_gif_path = $requeseted_selfie_right_gif ? $requeseted_selfie_right_gif->store('image', 'public'): null;
        $selfie_left_gif_paths = [];
        $selfie_right_gif_paths = [];
        $portrait_right_gif_paths = [];
        $portrait_middle_gif_paths = [];
        foreach (Constants::SELFIE_GIF_LOCALES as $locale) {
            $selfie_left_gif_paths[$locale] = $requested_selfie_left_gifs[$locale]
                ? $requested_selfie_left_gifs[$locale]->store('image', 'public')
                : null;
            $selfie_right_gif_paths[$locale] = $requested_selfie_right_gifs[$locale]
                ? $requested_selfie_right_gifs[$locale]->store('image', 'public')
                : null;
            $portrait_right_gif_paths[$locale] = $requested_portrait_right_gifs[$locale]
                ? $requested_portrait_right_gifs[$locale]->store('image', 'public')
                : null;
            $portrait_middle_gif_paths[$locale] = $requested_portrait_middle_gifs[$locale]
                ? $requested_portrait_middle_gifs[$locale]->store('image', 'public')
                : null;
        }

        try{
            if(!empty($background_image_path )){ 
                $key = Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE;
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$background_image_path 
                ]);
            }

            if(!empty($background_welcome_image_path )){
                $key = Constants::APP_SETTINGS_APP_WELCOME_BACKGROUND_IMAGE;
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$background_welcome_image_path 
                ]);
            }

            if(!empty($funfactor_with_photo_image_path )){
                $key = Constants::APP_SETTINGS_FUNFACTOR_WITH_PHOTO_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$funfactor_with_photo_image_path
                ]);
            }

            if(!empty($funfactor_with_filter_image_path )){
                $key = Constants::APP_SETTINGS_FUNFACTOR_WITH_FILTER_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$funfactor_with_filter_image_path
                ]);
            }

            if(!empty($main_logo_image_path )){
                $key = Constants::APP_SETTINGS_MAIN_LOGO;
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$main_logo_image_path 
                ]);
            }

            if(!empty($second_logo_image_path)){
                $key = Constants::APP_SETTINGS_SECOND_LOGO;
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$second_logo_image_path 
                ]);
            }

            if(!empty($device_restriction_logo_path)){
                $key = 'device_restriction_logo';
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$device_restriction_logo_path 
                ]);
            }

            if(!empty($no_background_image_path)){
                $key = 'no_background_image';
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$no_background_image_path 
                ]);
            }

            if(!empty($generate_background_image_path)){
                $key = 'generate_background_image';
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$generate_background_image_path 
                ]);
            }

            if(!empty($video_reel_image_path)){
                $key = 'video_reel_image';
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$video_reel_image_path
                ]);
            }

            if(!empty($portrait_overlay_image_path)){
                $key = Constants::APP_SETTINGS_PORTRAIT_OVERLAY_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $portrait_overlay_image_path 
                ]);
            }

            if(!empty($selfie_overlay_image_path)){
                $key = Constants::APP_SETTINGS_SELFIE_OVERLAY_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $selfie_overlay_image_path 
                ]);
            }

            if(!empty($portrait_flames_overlay_image_path)){
                $key = Constants::APP_SETTINGS_PORTRAIT_FLAMES_OVERLAY_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $portrait_flames_overlay_image_path 
                ]);
            }

            if(!empty($portrait_devils_overlay_image_path)){
                $key = Constants::APP_SETTINGS_PORTRAIT_DEVILS_OVERLAY_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $portrait_devils_overlay_image_path 
                ]);
            }

            if(!empty($selfie_flames_overlay_image_path)){
                $key = Constants::APP_SETTINGS_SELFIE_FLAMES_OVERLAY_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $selfie_flames_overlay_image_path 
                ]);
            }

            if(!empty($selfie_devils_overlay_image_path)){
                $key = Constants::APP_SETTINGS_SELFIE_DEVILS_OVERLAY_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $selfie_devils_overlay_image_path 
                ]);
            }

            if(!empty($splash_screen_gif_image_path)){
                $key = Constants::APP_SETTINGS_SPLASH_SCREEN_GIF_IMAGE;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  '/storage/'.$splash_screen_gif_image_path 
                ]);
            }

            if(!empty($portrait_right_gif_path)){
                $key = Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $portrait_right_gif_path 
                ]);
            }

            if(!empty($portrait_middle_gif_path)){
                $key = Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $portrait_middle_gif_path 
                ]);
            }

            if(!empty($selfie_left_gif_path)){
                $key = Constants::APP_SETTINGS_SELFIE_LEFT_GIF;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $selfie_left_gif_path 
                ]);
            }

            if(!empty($selfie_right_gif_path)){
                $key = Constants::APP_SETTINGS_SELFIE_RIGHT_GIF;
                $this->deleteOldSettingFile($key);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' =>  $selfie_right_gif_path 
                ]);
            }

            foreach (Constants::SELFIE_GIF_LOCALES as $locale) {
                if(!empty($portrait_right_gif_paths[$locale])){
                    $key = Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF . '_' . $locale;
                    $this->deleteOldSettingFile($key);
                    AppSettings::updateOrCreate(['key' => $key], [
                        'key' => $key,
                        'value' =>  $portrait_right_gif_paths[$locale]
                    ]);
                }
                if(!empty($portrait_middle_gif_paths[$locale])){
                    $key = Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF . '_' . $locale;
                    $this->deleteOldSettingFile($key);
                    AppSettings::updateOrCreate(['key' => $key], [
                        'key' => $key,
                        'value' =>  $portrait_middle_gif_paths[$locale]
                    ]);
                }
                if(!empty($selfie_left_gif_paths[$locale])){
                    $key = Constants::APP_SETTINGS_SELFIE_LEFT_GIF . '_' . $locale;
                    $this->deleteOldSettingFile($key);
                    AppSettings::updateOrCreate(['key' => $key], [
                        'key' => $key,
                        'value' =>  $selfie_left_gif_paths[$locale]
                    ]);
                }
                if(!empty($selfie_right_gif_paths[$locale])){
                    $key = Constants::APP_SETTINGS_SELFIE_RIGHT_GIF . '_' . $locale;
                    $this->deleteOldSettingFile($key);
                    AppSettings::updateOrCreate(['key' => $key], [
                        'key' => $key,
                        'value' =>  $selfie_right_gif_paths[$locale]
                    ]);
                }
            }

            if(!empty($request->app_locale)){
                $key = "app_locale";
                $value = implode(",", $request->app_locale);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' => $value
                ]);
            }

            $settings = $request->settings ?? [];
            $videoReelAppEnabled = (string) ($settings['is_video_reel_app'] ?? '0') === '1';
            $videoReelKioskEnabled = (string) ($settings['is_video_reel_kiosk'] ?? '0') === '1';
            foreach ($settings as $key => $value) {
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' => $value ?? ''
                ]);
            }

            $allowedIps = collect(preg_split('/[\s,]+/', (string) $request->input('printer_allowed_ips', ''), -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn ($ip) => trim($ip))
                ->filter()
                ->unique()
                ->values();

            PrinterAllowedIp::query()->whereNotIn('ip_address', $allowedIps->all())->delete();

            foreach ($allowedIps as $ip) {
                PrinterAllowedIp::updateOrCreate(
                    ['ip_address' => $ip],
                    ['ip_address' => $ip]
                );
            }

        }catch(Exception $e){
            Log::error($e);
        }

        return redirect()->back()->with('success',"App setting updated successfully!");
    } 

    public function ImageSave($requeseted_image , $image_name){
        $img = Image::make($requeseted_image);
        $path = storage_path().'/app/public/image/'.$image_name;
        $img->save($path, 100);
    }

    private function deleteOldSettingFile($key)
    {
        $oldValue = AppSettings::where('key', $key)->value('value');
        if (!$oldValue) {
            return;
        }

        $relativePath = ltrim(str_replace('/storage/', '', $oldValue), '/');
        if ($relativePath && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    public function verifyPasscode(Request $request) {
        $isKiosk = (bool) $request->is_kiosk_type;
        $cookieName = $isKiosk ? 'kiosk_passcode_validated' : 'app_passcode_validated';

        // Determine which passcode field and validation message to use
        $passcodeField = $isKiosk ? 'kiosk_passcode' : 'staging_passcode';
        $passcodeLabel = $isKiosk ? 'kiosk toegangscode' : 'staging toegangscode';

        try {
                Log::info('Passcode verify request received', [
                    'mode' => $isKiosk ? 'kiosk' : 'app',
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'expects_json' => $request->expectsJson(),
                    'is_ajax' => $request->ajax(),
                    'session_id' => optional($request->session())->getId(),
                    'session_cookie_present' => $request->hasCookie(config('session.cookie')),
                    'session_cookie_name' => config('session.cookie'),
                    'validation_cookie_name' => $cookieName,
                    'validation_cookie_present' => $request->hasCookie($cookieName),
                    'csrf_token_present' => $request->has('_token'),
                    'user_agent' => $request->userAgent(),
                    'ip' => $request->ip(),
                    'referer' => $request->headers->get('referer'),
                ]);

                // Validate dynamically
                $request->validate(
                    [
                        $passcodeField => 'required|string|digits:4',
                    ],
                    [
                        "$passcodeField.required" => "Het veld voor de $passcodeLabel is verplicht",
                        "$passcodeField.digits"   => "De $passcodeLabel moet exact 4 cijfers bevatten",
                    ]
                );

                // Get input and stored passcode
                $passcode = $request->input($passcodeField);
                $appSetting = AppSettings::where('key', $passcodeField)->value('value');

                // Log::info("Passcode: $passcode, App Setting: $appSetting");

                // Validate passcode
                if ($passcode == $appSetting) {
                    $cookie = cookie(
                        $cookieName,
                        '1',
                        60 * 24,
                        '/',
                        null,
                        $request->isSecure(),
                        true,
                        false,
                        'lax'
                    );

                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json(['status' => 'ok'])->cookie($cookie);
                    }

                    return redirect()->back()->withCookie($cookie);
                } else {
                    Log::warning('Invalid passcode attempt', [
                        'mode' => $isKiosk ? 'kiosk' : 'app',
                        'passcode_length' => strlen((string) $passcode),
                        'validation_cookie_name' => $cookieName,
                        'session_id' => optional($request->session())->getId(),
                    ]);
                    $message = 'Ongeldige toegangscode';

                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'message' => $message,
                            'errors' => [$passcodeField => [$message]],
                        ], 422);
                    }

                    return redirect()->back()
                        ->withErrors([$passcodeField => $message])
                        ->withInput();
                }
            } catch (Exception $e) {
                Log::error('Passcode verification failed unexpectedly', [
                    'mode' => $isKiosk ? 'kiosk' : 'app',
                    'validation_cookie_name' => $cookieName,
                    'session_id' => optional($request->session())->getId(),
                    'error' => $e->getMessage(),
                ]);
                $message = 'Er is een fout opgetreden. Probeer het opnieuw.';

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => $message], 500);
                }

                return redirect()->back()->with('error', $message);
            }
    }
}
