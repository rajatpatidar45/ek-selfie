<?php

namespace App\Http\Controllers;

use App\Http\Requests\CombinationStoreRequest;
use App\Http\Requests\CombinationUpdateRequest;
use App\Models\Artist;
use App\Models\Combination;
use App\Models\ModelMeta;
use App\Models\Team;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class CombinationController extends Controller
{
    const CACHE_KEY = 'cache_combinations';

    protected $_imageUploadService ;
    public function __construct(ImageUploadService $imageUploadService){
        $this->_imageUploadService = $imageUploadService;
    }

    /**
     * Show the application combinations.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function indexAction(Request $request)
    {
        $response['combinations'] = Combination::paginate();
        return view('combination.index', $response);
    }

    public function createAction(){
        $response['teams'] = Team::all();
        $response['artists'] = Artist::all();
        return view('combination.create', $response);
    }
   
    public function storeAction(CombinationStoreRequest $request){

        $data = $request->validated();

        $mime_type = $request->file('asset')->getMimeType();
        $asset_type = 'image';
        if(strpos($mime_type, 'video/') !== false){
            $asset_type = 'video';
        }

        $data['asset_path'] = $this->_imageUploadService->uploadFile($request->file('asset'), 'public/combinations')->getPath();
        $data['asset_type'] = $asset_type;
        
        $combination = Combination::create($data);
        
        $players = $request->players ?? [];

        foreach($players as $key => $player_id){
            $match = ['model_id' => $combination->id, 'model_type' => get_class($combination), 'key' => 'players', 'value' => $player_id];

            $meta = $match;
            $meta['position'] = $key;
            ModelMeta::updateOrCreate($match, $meta);
        }

        Cache::forget(self::CACHE_KEY);
        
        return redirect()->route('combinations.index')->with('success',"Combination saved successfully!");
    }

    public function editAction(Combination $combination){
        $response['teams'] = Team::all();
        $response['artists'] = Artist::all();
        $combination->load('players');
        $response['combination'] = $combination;
        return view('combination.edit', $response);
    }

    /**update combination */
    public function updateAction(CombinationUpdateRequest $request, Combination $combination){
        
        $data = $request->validated();

        $data['asset_path'] = $combination->asset_path;
        if($request->hasFile('asset')){
            $asset_type = 'image';
            $mime_type = $request->file('asset')->getMimeType();
            if(strpos($mime_type, 'video/') !== false){
                $asset_type = 'video';
            }

            $data['asset_type'] = $asset_type;
            $data['asset_path'] = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/combinations')->getPath();
        }
       
        $combination->update($data);

        $players = $request->players ?? [];

        ModelMeta::where(['model_id' => $combination->id, 'model_type' => get_class($combination), 'key' => 'players'])->delete();

        foreach($players as $key => $player_id){
            $match = ['model_id' => $combination->id, 'model_type' => get_class($combination), 'key' => 'players', 'value' => $player_id];

            $meta = $match;
            $meta['position'] = $key;
            ModelMeta::updateOrCreate($match, $meta);
        }

        Cache::forget(self::CACHE_KEY);

        return redirect()->back()->with('success',"Combination updated successfully");
    }

    public function deleteAction(Combination $combination){
        $combination->delete();
        Cache::forget(self::CACHE_KEY);
        Session::flash('success',"Combination deleted successfully");
        return redirect()->back()->with('success',"Combination deleted successfully");
    }

    public function getApiCombinations(Request $request){

        $combinations = Cache::remember('combinations', 86500, function () {
            $combinations = Combination::with('players')->get();

            return $combinations->map(function ($combination) {
                $players_ids = $combination->players->pluck('id')->toArray();
                $response = $combination->toArray();
                $response['players_ids'] = $players_ids;

                unset($response['players']);
                return $response;
            });
        });

        return response()->json($combinations);
    }
}