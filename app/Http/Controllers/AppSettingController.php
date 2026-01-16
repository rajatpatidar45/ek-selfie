<?php

namespace App\Http\Controllers;

use App\Models\AppSettings;

use Illuminate\Http\Request;
use App\Utils\Constants;
use Exception;
use Illuminate\Support\Facades\Log;
use Image;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;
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
        $assetKeys = [
            Constants::APP_SETTINGS_PORTRAIT_OVERLAY_IMAGE,
            Constants::APP_SETTINGS_SELFIE_OVERLAY_IMAGE,
            Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF,
            Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF,
            Constants::APP_SETTINGS_SELFIE_LEFT_GIF,
            Constants::APP_SETTINGS_SELFIE_RIGHT_GIF,
        ];

        foreach ($assetKeys as $key) {
            if (!empty($settings[$key])) {
                $settings[$key] = Storage::url($settings[$key]);
            }
        }

        $response['settings'] = $settings;
        return view('app_settings',$response);
    }

    public function update(Request $request){
        $this->validate($request, [
            Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_APP_WELCOME_BACKGROUND_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_MAIN_LOGO => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_SECOND_LOGO => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_PORTRAIT_OVERLAY_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_SELFIE_OVERLAY_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF => ['mimes:gif'],
            Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF => ['mimes:gif'],
            Constants::APP_SETTINGS_SELFIE_LEFT_GIF => ['mimes:gif'],
            Constants::APP_SETTINGS_SELFIE_RIGHT_GIF => ['mimes:gif'],
        ]);

        $requeseted_background_image = $request->file( Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE);
        $requeseted_welcome_background_image = $request->file( Constants::APP_SETTINGS_APP_WELCOME_BACKGROUND_IMAGE);
        $requeseted_main_logo_image = $request->file( Constants::APP_SETTINGS_MAIN_LOGO);
        $requeseted_second_logo_image = $request->file( Constants::APP_SETTINGS_SECOND_LOGO); 
        $requeseted_no_background_image = $request->file('no_background_image');
        $requeseted_generate_background_image = $request->file('generate_background_image');
        $requeseted_portrait_overlay_image = $request->file(Constants::APP_SETTINGS_PORTRAIT_OVERLAY_IMAGE);
        $requeseted_selfie_overlay_image = $request->file(Constants::APP_SETTINGS_SELFIE_OVERLAY_IMAGE);
        $requeseted_portrait_right_gif = $request->file(Constants::APP_SETTINGS_PORTRAIT_RIGHT_GIF);
        $requeseted_portrait_middle_gif = $request->file(Constants::APP_SETTINGS_PORTRAIT_MIDDLE_GIF);
        $requeseted_selfie_left_gif = $request->file(Constants::APP_SETTINGS_SELFIE_LEFT_GIF);
        $requeseted_selfie_right_gif = $request->file(Constants::APP_SETTINGS_SELFIE_RIGHT_GIF);

       
        $background_image_path =$requeseted_background_image? $requeseted_background_image->store('image', 'public'): null;
        $main_logo_image_path = $requeseted_main_logo_image ? $requeseted_main_logo_image->store('image', 'public'): null;
        $second_logo_image_path =$requeseted_second_logo_image  ? $requeseted_second_logo_image ->store('image', 'public'): null;
        $background_welcome_image_path =$requeseted_welcome_background_image  ? $requeseted_welcome_background_image ->store('image', 'public'): null;
        $no_background_image_path = $requeseted_no_background_image  ? $requeseted_no_background_image ->store('image', 'public'): null;
        $generate_background_image_path = $requeseted_generate_background_image  ? $requeseted_generate_background_image ->store('image', 'public'): null;
        $portrait_overlay_image_path = $requeseted_portrait_overlay_image ? $requeseted_portrait_overlay_image->store('image', 'public'): null;
        $selfie_overlay_image_path = $requeseted_selfie_overlay_image ? $requeseted_selfie_overlay_image->store('image', 'public'): null;
        $portrait_right_gif_path = $requeseted_portrait_right_gif ? $requeseted_portrait_right_gif->store('image', 'public'): null;
        $portrait_middle_gif_path = $requeseted_portrait_middle_gif ? $requeseted_portrait_middle_gif->store('image', 'public'): null;
        $selfie_left_gif_path = $requeseted_selfie_left_gif ? $requeseted_selfie_left_gif->store('image', 'public'): null;
        $selfie_right_gif_path = $requeseted_selfie_right_gif ? $requeseted_selfie_right_gif->store('image', 'public'): null;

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

            if(!empty($request->app_locale)){
                $key = "app_locale";
                $value = implode(",", $request->app_locale);
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' => $value
                ]);
            }

            $settings = $request->settings ?? [];
            foreach ($settings as $key => $value) {
                AppSettings::updateOrCreate(['key' => $key], [
                    'key' => $key,
                    'value' => $value
                ]);
            }

        }catch(Exception $e){
            Log::error($e);
        }

        return redirect()->back()->with('success',"App setting save successfully!");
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
        $request->validate(
            [
            'staging_passcode' => 'required|string',
            ],
            [
                'staging_passcode.required' => 'Het veld voor de toegangscode is verplicht',
            ]
        );

       try {
            $passcode = $request->input('staging_passcode');
            $app_setting = AppSettings::where('key', 'staging_passcode')->pluck('value')->first();
            Log::info("Passcode: $passcode, App Setting: $app_setting");
        if ($passcode == $app_setting) {
            $userKey = Session::getId();
            Log::info("User Key: $userKey");
            Cache::put("has_passed_test_gate_{$userKey}", true, now()->addDay());
            Log::info("Cache Set: " . Cache::get("has_passed_test_gate_{$userKey}", false));
            return redirect()->back()->with('status', 'ok');
        } else {
            Log::info("Invalid Passcode Attempt: $passcode");
            return redirect()->back()
                ->withErrors(['staging_passcode' => 'Ongeldige toegangscode'])
                ->withInput();
        }
        return redirect()->back()->with('error', 'Toegangscode');
       } catch (Exception $e) {
            Log::error($e);
            return redirect()->back()->with('error', 'Er is een fout opgetreden. Probeer het opnieuw.');
       }
    }
}