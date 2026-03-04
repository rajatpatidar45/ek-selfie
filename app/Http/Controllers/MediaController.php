<?php

namespace App\Http\Controllers;

use App\Http\Requests\MediaStoreRequest;
use App\Http\Requests\MediaUpdateRequest;
use App\Models\AppSettings;
use App\Models\Artist;
use App\Models\Media;
use App\Models\MediaAsset;
use App\Models\MediaToken;
use App\Models\ModelMeta;
use App\Models\Team;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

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
        // $query = Media::query();

        // if(!empty($request->search)){
        //     $query->where('name', 'like', '%'.$request->search.'%');
        // }
        // $response['medias'] = $query->orderBy('created_at', 'Desc')->get();
        if ($request->ajax()) {
            $query = Media::query()->with('players');
            $medias = $query;

            return DataTables::eloquent($medias)
                ->addIndexColumn()
                ->filterColumn('name', function ($query, $keyword) {
                    $rawKeyword = Str::of($keyword)->trim()->lower()->value();

                    // Displayed media names are alphabetic segments joined by hyphens.
                    // Treat digits/underscores as invalid search input for this column.
                    if (preg_match('/[0-9_]/', $rawKeyword)) {
                        $query->whereRaw('1 = 0');
                        return;
                    }

                    $normalized = Str::of($keyword)
                        ->lower()
                        ->replaceMatches('/[^a-z]+/', ' ')
                        ->squish()
                        ->value();

                    if ($normalized === '') {
                        return;
                    }

                    $tokens = array_filter(explode(' ', $normalized));

                    $query->where(function ($nameQuery) use ($tokens) {
                        foreach ($tokens as $token) {
                            $escapedToken = preg_quote($token, '/');

                            // Match only player-first-name slots in stored pattern:
                            // start OR after "_<number>_", then "<token>_"
                            $nameQuery->whereRaw(
                                'LOWER(name) REGEXP ?',
                                ['(^|_[0-9]+_)'.$escapedToken.'[a-z]*_']
                            );
                        }
                    });
                })
                ->addColumn('players', function (Media $media) {
                    return $media->players->pluck('name')->implode(', ');
                })
                ->editColumn('name', function (Media $media) {
                    $displayName = Str::of($media->name)
                        ->replace('_', ' ')
                        ->squish()
                        ->title();

                    $shortName = collect(preg_split('/_\\d+_?/', $media->name))
                        ->filter()
                        ->map(function ($segment) {
                            return Str::of($segment)->explode('_')->first();
                        })
                        ->filter()
                        ->map(function ($name) {
                            return Str::of($name)->title();
                        })
                        ->implode('-');

                    return '<span class="media-name" title="'.$displayName.'">'.$shortName.'</span>';
                })
                ->addColumn('camera_type_display', function (Media $media) {
                    if ($media->camera_type === 'selfie') {
                        return $media->camera_type.': '.$media->hand_type;
                    }

                    return $media->camera_type;
                })
                ->addColumn('active', function (Media $media) {
                    if ($media->is_active) {
                        return '<span class="badge badge-success">Yes</span>';
                    }

                    return '<span class="badge badge-danger">No</span>';
                })
                ->addColumn('action', function (Media $media) {
                    $editUrl = route('media.edit', ['media' => $media->id]);
                    $deleteUrl = route('media.delete', ['media' => $media->id]);

                    return '<a href="'.$editUrl.'" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" title="Edit"><i class="fa fa-eye"></i></a>
                        <button class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete" onclick="ConfirmForDelete(\''.$deleteUrl.'\')">
                            <i class="fa fa-trash"></i>
                        </button>';
                })
                ->rawColumns(['name', 'active', 'action'])
                ->make(true);
        }
        return view('media.index');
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
        if($request->hasFile('overlay_image')){
            $data['overlay_image'] = $this->_imageUploadService->uploadFile($request->file('overlay_image'), 'public/media/overlay_image')->getPath();
        }
        $media = Media::create($data);
        if ($media){
            $asset_locales = $request->asset_locale;
            $assets_webm = $request->assets_webm;
            $asset_mp4 = $request->assets_mp4;
            foreach ($asset_locales as $key => $locale) {
                $data['media_id']   = $media->id;
                $data['locale']         = $locale;
                $data['asset_webm']     = $assets_webm[$locale] ?? null;
                $data['asset_mp4']      = $asset_mp4[$locale] ?? null;
                MediaAsset::create($data);
            }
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

        $data['overlay_image'] = $media->overlay_image;
        if($request->hasFile('overlay_image')){
            $data['overlay_image'] = $this->_imageUploadService->uploadFile($request->file('overlay_image'), 'public/media/overlay_image')->getPath();
        }
        
        if(!empty($media->overlay_image) && $media->overlay_image !== $data['overlay_image']){
            $this->_imageUploadService->removeFile($media->overlay_image);
        }

        $media->update($data);

        if ($media){
            $asset_locales = $request->asset_locale;
            $assets_webm = $request->assets_webm;
            $asset_mp4 = $request->assets_mp4;
            foreach ($asset_locales as $key => $locale) {
                $match = ['media_id' => $media->id, 'locale' => $locale];
                $asset_data = $match;
                $asset_data['asset_webm']     = $assets_webm[$locale] ?? null;
                $asset_data['asset_mp4']      = $asset_mp4[$locale] ?? null;
                MediaAsset::updateOrCreate($match, $asset_data);
            }
        }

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

    public function deleteAction(Request $request, Media $media){
        
        $mediaId = $media->id;
        if (MediaAsset::where('media_id', $mediaId)->exists()) {
            MediaAsset::where('media_id', $mediaId)->delete();
        }
        if (MediaToken::where('media_id', $mediaId)->exists()) {
            MediaToken::where('media_id', $mediaId)->delete();
        }
        if (ModelMeta::where(['model_id' => $mediaId, 'model_type' => Media::class])->exists()) {
            ModelMeta::where(['model_id' => $mediaId, 'model_type' => Media::class])->delete();
        }
        $media->delete();
        Cache::forget(self::CACHE_KEY);
        $successMessage = 'Media deleted successfully';
        Session::flash('success', $successMessage);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'redirect' => route('media.index'),
                'type' => 'success',
                'message' => $successMessage,
            ]);
        }

        return redirect()->route('media.index')->with('success', $successMessage);
    }

    public function getApiMedias(Request $request){
        $query = Media::with('players')->whereHas('media_assets', function ($q) use ($request){
            // return $q->where(['locale' =>  $request->locale, 'is_active' => true])->whereNotNull('asset_webm')->whereNotNull('asset_mp4');
            return $q->where(['locale' =>  $request->locale, 'is_active' => true]);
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
