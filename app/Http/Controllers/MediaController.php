<?php

namespace App\Http\Controllers;

use App\Http\Requests\MediaStoreRequest;
use App\Http\Requests\MediaUpdateRequest;
use App\Models\AppSettings;
use App\Models\Artist;
use App\Models\Media;
use App\Models\MediaAsset;
use App\Models\ModelMeta;
use App\Models\Team;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class MediaController extends Controller
{
    const CACHE_KEY = 'cache_media';

    protected $_imageUploadService ;
    public function __construct(ImageUploadService $imageUploadService){
        $this->_imageUploadService = $imageUploadService;
    }

    /**
     * Show the application Media.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function indexAction(Request $request)
    {
        $response['medias'] = Media::paginate();
        return view('media.index', $response);
    }

    public function createAction(){
        $response['teams'] = Team::all();
        $response['artists'] = Artist::all();
        $languages = AppSettings::where(['key' => 'app_locale'])->first();
        $languages = explode(',', $languages->value) ?? '';
        $response['languages'] = $languages;

        return view('media.create', $response);
    }
   
    public function storeAction(MediaStoreRequest $request){

        $data = $request->validated();
        $data['asset_type'] = 'video';

        $media = Media::create($data);
        if ($media){

            $match['media_id']   = $media->id;
            $match['locale']     = $request->asset_locale;

            $assetData = $match;
            if($request->hasFile('asset')){

                $name = $request->file('asset')->getClientOriginalName();
                $name = str_replace(' ', '_', $name);
                $assetData['asset_webm'] = $this->_imageUploadService->uploadFile($request->file('asset'), 'public/medias', $name)->getPath();
            }
            if($request->hasFile('asset_ios')){

                $name_mp4 = $request->file('asset_ios')->getClientOriginalName();
                $name_mp4 = str_replace(' ', '_', $name_mp4);
                $assetData['asset_mp4'] = $this->_imageUploadService->uploadFile($request->file('asset_ios'), 'public/medias', $name_mp4)->getPath();
            }
            MediaAsset::UpdateOrCreate($match, $assetData);
        }
        
        $players = $request->players ?? [];

        foreach($players as $key => $player_id){
            $match = ['model_id' => $media->id, 'model_type' => get_class($media), 'key' => 'players', 'value' => $player_id];

            $meta = $match;
            $meta['position'] = $key;
            ModelMeta::updateOrCreate($match, $meta);
        }

        Cache::forget(self::CACHE_KEY);
        Session::flash('success', 'Media saved successfully');
        if($request->wantsJson()){
            return response()->json(['redirect' => route('media.index')]);
        }
        
        return redirect()->route('media.index')->with('success',"Media saved successfully!");
    }

    public function editAction(Media $media){
        $response['teams'] = Team::all();
        $response['artists'] = Artist::all();
        $media->load('players');
        $response['media'] = $media;
        $mediaAssets = $media->media_assets()->get();
        $mediaAssetsMapped = [];
        foreach ($mediaAssets as $key => $asset) {

            $mediaAssetsMapped[$asset->locale]['asset_mp4']  = $asset->asset_mp4;
            $mediaAssetsMapped[$asset->locale]['asset_webm'] = $asset->asset_webm;
        }

        $response['media_assets'] = $mediaAssetsMapped;
        $languages = AppSettings::where(['key' => 'app_locale'])->first();
        $languages = explode(',', $languages->value) ?? '';
        $response['languages'] = $languages;

        return view('media.edit', $response);
    }

    /**update media */
    public function updateAction(MediaUpdateRequest $request, Media $media){

        $data = $request->validated();

        $data['asset_type'] = $media->asset_type ?? 'video';

        $locale = $request->asset_locale;
        // $asset_lang = (array_keys($request->asset));

        if ($media && $request->asset){
                
            $file_data = $request->asset[$locale];

            $match['media_id'] = $media->id;
            $match['locale']   = $locale;
            $assetData = $match;

            if(isset($file_data['webm']) and $file_data['webm'] instanceof UploadedFile){
                $name = $file_data['webm']->getClientOriginalName();
                $name = str_replace(' ', '_', $name);
                $assetData['asset_webm'] = $this->_imageUploadService->uploadFile($file_data['webm'], 'public/medias', $name)->getPath();
            }

            if(isset($file_data['mp4']) and $file_data['mp4'] instanceof UploadedFile){
                $name = $file_data['mp4']->getClientOriginalName();
                $name = str_replace(' ', '_', $name);
                $assetData['asset_mp4'] = $this->_imageUploadService->uploadFile($file_data['mp4'], 'public/medias', $name)->getPath();
            }
            MediaAsset::UpdateOrCreate($match, $assetData);
        }
       
        $media->update($data);

        $players = $request->players ?? [];

        ModelMeta::where(['model_id' => $media->id, 'model_type' => get_class($media), 'key' => 'players'])->delete();

        foreach($players as $key => $player_id){
            $match = ['model_id' => $media->id, 'model_type' => get_class($media), 'key' => 'players', 'value' => $player_id];

            $meta = $match;
            $meta['position'] = $key;
            ModelMeta::updateOrCreate($match, $meta);
        }

        Cache::forget(self::CACHE_KEY);

        Session::flash('success', 'Media updated successfully');
        if($request->wantsJson()){
            return response()->json(['redirect' => route('media.index')]);
        }

        return redirect()->back()->with('success',"Media updated successfully");
    }

    public function deleteAction(Media $media){
        
        MediaAsset::where('media_id', $media->id)->delete();
        $media->delete();
        Cache::forget(self::CACHE_KEY);
        Session::flash('success', 'Media updated successfully');
        return redirect()->back()->with('success',"Media deleted successfully");
    }

    public function getApiMedias(Request $request){
        $query = Media::with('players')->whereHas('media_assets', function ($q) use ($request){
            return $q->where('locale', $request->locale);
        }, '>', 0);
        
        if(!empty($request->camera_type)){
            $query->where('camera_type', $request->camera_type);
        }

        $mediaCollection = $query->get();

        $medias = $mediaCollection->map(function ($media) use ($request) {
            $players_ids = $media->players->pluck('id')->toArray();
            $matchedLocaleMedia = $media->media_assets()->where('locale', '=', $request->locale)->first();
            $response = $media->toArray();
            $response['players_ids'] = $players_ids;

            if($matchedLocaleMedia){
                $response['asset_ios'] = $matchedLocaleMedia->asset_mp4;
                $response['asset_path'] = $matchedLocaleMedia->asset_webm;
            }

            unset($response['players']);
            return $response;
        });

        return response()->json($medias);
    }
}