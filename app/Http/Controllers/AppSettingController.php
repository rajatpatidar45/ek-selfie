<?php

namespace App\Http\Controllers;

use App\Models\AppSettings;

use Illuminate\Http\Request;
use App\Utils\Constants;
use Exception;
use Illuminate\Support\Facades\Log;
use Image;
use Illuminate\Support\Facades\URL;

class AppSettingController extends Controller
{
    /**
     * Show the application users.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $response['settings'] = AppSettings::pluck('value', 'key')->toArray();
        return view('app_settings',$response);
    }

    public function update(Request $request){
        $this->validate($request, [
            Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_APP_WELCOME_BACKGROUND_IMAGE => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_MAIN_LOGO => ['mimes:jpeg,png,jpg'],
            Constants::APP_SETTINGS_SECOND_LOGO => ['mimes:jpeg,png,jpg'],
        ]);

        $requeseted_background_image = $request->file( Constants::APP_SETTINGS_APP_BACKGROUND_IMAGE);
        $requeseted_welcome_background_image = $request->file( Constants::APP_SETTINGS_APP_WELCOME_BACKGROUND_IMAGE);
        $requeseted_main_logo_image = $request->file( Constants::APP_SETTINGS_MAIN_LOGO);
        $requeseted_second_logo_image = $request->file( Constants::APP_SETTINGS_SECOND_LOGO); 

       
        $background_image_path =$requeseted_background_image? $requeseted_background_image->store('image', 'public'): null;
        $main_logo_image_path = $requeseted_main_logo_image ? $requeseted_main_logo_image->store('image', 'public'): null;
        $second_logo_image_path =$requeseted_second_logo_image  ? $requeseted_second_logo_image ->store('image', 'public'): null;
        $background_welcome_image_path =$requeseted_welcome_background_image  ? $requeseted_welcome_background_image ->store('image', 'public'): null;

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
}