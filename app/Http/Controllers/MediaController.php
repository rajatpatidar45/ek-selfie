<?php

namespace App\Http\Controllers;

use App\Http\Requests\MediaStoreRequest;
use App\Http\Requests\MediaUpdateRequest;
use App\Models\Artist;
use App\Models\Media;
use App\Models\ModelMeta;
use App\Models\Team;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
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
        return view('media.create', $response);
    }
   
    public function storeAction(MediaStoreRequest $request){

        $data = $request->validated();

        $mime_type = $request->file('asset')->getMimeType();
        $asset_type = 'image';
        if(strpos($mime_type, 'video/') !== false){
            $asset_type = 'video';
        }

        $data['asset_path'] = $this->_imageUploadService->uploadFile($request->file('asset'), 'public/medias')->getPath();
        $data['asset_ios'] = $this->_imageUploadService->uploadFile($request->file('asset_ios'), 'public/medias')->getPath();
        $data['asset_type'] = $asset_type;
        $data['asset_mime'] = $mime_type;
        
        $media = Media::create($data);
        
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
        return view('media.edit', $response);
    }

    /**update media */
    public function updateAction(MediaUpdateRequest $request, Media $media){
        
        $data = $request->validated();

        $data['asset_path'] = $media->asset_path;
        if($request->hasFile('asset')){
            $asset_type = 'image';
            $mime_type = $request->file('asset')->getMimeType();
            if(strpos($mime_type, 'video/') !== false){
                $asset_type = 'video';
            }

            $data['asset_type'] = $asset_type;
            $data['asset_path'] = $this->_imageUploadService->uploadFile($request->file('asset'), 'public/medias')->getPath();
            $data['asset_mime'] = $mime_type;
        }

        if($request->hasFile('asset_ios')){
            $data['asset_ios'] = $this->_imageUploadService->uploadFile($request->file('asset_ios'), 'public/medias')->getPath();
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
        $media->delete();
        Cache::forget(self::CACHE_KEY);
        Session::flash('success', 'Media updated successfully');
        return redirect()->back()->with('success',"Media deleted successfully");
    }

    public function getApiMedias(Request $request){
        $query = Media::with('players');
        
        if(!empty($request->camera_type)){
            $query->where('camera_type', $request->camera_type);
        }

        $mediaCollection = $query->get();

        $medias = $mediaCollection->map(function ($media) {
            $players_ids = $media->players->pluck('id')->toArray();
            $response = $media->toArray();
            $response['players_ids'] = $players_ids;

            unset($response['players']);
            return $response;
        });

        return response()->json($medias);
    }
}