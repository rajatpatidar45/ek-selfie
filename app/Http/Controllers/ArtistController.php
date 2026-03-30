<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArtistStoreRequest;
use App\Http\Requests\ArtistUpdateRequest;
use App\Models\Artist;
use App\Models\ArtistAsset;
use App\Models\Media;
use App\Models\MediaAsset;
use App\Models\MediaToken;
use App\Models\ModelMeta;
use App\Models\Team;
use App\Models\Video;
use App\Jobs\RegenerateMediaFromPlayersJob;
use App\Services\ArtistVideoUploadService;
use App\Services\ImageUploadService;
use App\Utils\Constants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class ArtistController extends Controller
{
    protected $_imageUploadService ;
    protected ArtistVideoUploadService $artistVideoUploadService;

    public function __construct(ImageUploadService $imageUploadService, ArtistVideoUploadService $artistVideoUploadService){
        $this->_imageUploadService = $imageUploadService;
        $this->artistVideoUploadService = $artistVideoUploadService;
    }

    /**
     * Show the application artists.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Artist::latest()->select('id','name', 'thumbnail','team_id','background_thumbnail','tshirt_thumbnail', 'is_active')->get();
            
            return Datatables::of($data)->addIndexColumn()
                ->addColumn('action', function($row){
                 
                    $route = route("artist.edit",[$row->id]);
                    $route_delete = route("artist.delete",[$row->id]);
                    $btn = '<a href="'.$route.'" class="btn btn-primary btn-sm theme-color" data-bs-toggle="tooltip" title="Edit"><i class="fa fa-edit"></i></a>
                    <a href="'.$route_delete.'" class="btn btn-sm theme-color delete-data" data-bs-toggle="tooltip" title="Delete" onclick="return ConfirmForDeleteUser()"><i class="fa fa-trash"></i></a>';
                    return $btn;
                })
                ->addColumn('thumbnail', function ($row){
                    return "<a data-fancybox='gallery' href='".$row->thumbnail."'><img width='50' height='50' src='".$row->thumbnail."' onError='this.src=`/images/user_placeholder.png`' /></a>";
                })
                ->addColumn('background_thumbnail', function ($row){
                    return "<a data-fancybox='gallery' href='".$row->background_thumbnail."'><img width='50' height='50' src='".$row->background_thumbnail."' onError='this.src=`/images/user_placeholder.png`' /></a>";
                })
                ->addColumn('tshirt_thumbnail', function ($row){
                    return "<a data-fancybox='gallery' href='".$row->tshirt_thumbnail."'><img width='50' height='50' src='".$row->tshirt_thumbnail."' onError='this.src=`/images/user_placeholder.png`' /></a>";
                })
                ->addColumn('asset', function ($row){
                    return ArtistAsset::where('artist_id',$row->id)->count();
                })
                ->addColumn('team', function ($row){
                    return $row->team ? $row->team->name : '';
                })
                ->editColumn('name', function ($row){
                    $name = $row->getRawOriginal('name') ?? $row->name;
                    return Str::title(str_replace('_', ' ', (string) $name));
                })
                ->addColumn('is_active', function ($row){
                    return $row->is_active == true ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-danger">No</span>';
                })
                
                ->rawColumns(['thumbnail','background_thumbnail','tshirt_thumbnail','team','action', 'assest', 'is_active'])
                ->make(true);
        }

        return view('artist.index');
    } 

    public function create(){
        $response['teams'] = Team::all();
        return view('artist.create', $response);
    }
   
    public function store(ArtistStoreRequest $request){

        $data = $request->validated();

        $artist_facing_mode = $request->input(Constants::ARTIST_FACINGMODE);
        $artist_langauge = $request->input(Constants::LANGUAGES_SELECT);
       
        if($request->hasFile('thumbnail')){
            $data['thumbnail'] = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/artists/thumbnail')->getPath();
        }else{
            $data['thumbnail'] = '/images/user_placeholder.png';
        }

        if($request->hasFile('background_thumbnail')){
            $data['background_thumbnail'] = $this->_imageUploadService->uploadFile($request->file('background_thumbnail'), 'public/artists/background_thumbnail')->getPath();
        }

        if($request->hasFile('tshirt_thumbnail')){
            $data['tshirt_thumbnail'] = $this->_imageUploadService->uploadFile($request->file('tshirt_thumbnail'), 'public/artists/tshirt_thumbnail')->getPath();
        }
        
        $artist = Artist::create($data);
        
        $artist_images = $request->file(Constants::ARTIST_IMAGES) ?? [];

        foreach($artist_images as $key => $image){
            $artist_asset_image_path = $image->store('image', 'public');

            ArtistAsset::create([
                'thumbnail' =>  $artist_asset_image_path,
                'fullimage' =>  $artist_asset_image_path,
                'artist_id' =>  $artist->id,
                'facingmode'=>  $artist_facing_mode[$key],
                'locale'    =>  $artist_langauge[$key],
            ]);
        }
        
        return redirect()->route('artists.index')->with('success',"Artist saved successfully!");
    }

    public function view(Artist $artist){
       $images = ArtistAsset::where('artist_id',$artist->id)->get();
       return view('artist.view',['artist'=>$artist,'images'=>$images]);
    }

    public function edit(Artist $artist){
        $artist->load(['videos' => function ($query) {
            $query->orderBy('position');
        }]);
        $response['teams'] = Team::all();
        $response['artist'] = $artist;
        $response['images'] = ArtistAsset::where('artist_id', $artist->id)->get(); 
        $response['videos'] = $artist->videos->keyBy('position');
        return view('artist.edit', $response);
    }

    /**update artist */
    public function update(ArtistUpdateRequest $request, $artist_id){
        
        set_time_limit(0);
        Log::info('inside update artist');

        $artist = Artist::find($artist_id);
        $batchId = uniqid('artist_video_', true);
        $requestStart = microtime(true);
        $data = $request->validated();
        $videoFiles = $this->artistVideoUploadService->extractUploadedVideos($request);
        $imageFiles = $this->artistVideoUploadService->extractUploadedImages($request);
        if (!empty($videoFiles)) {
            $request->validate([
                'videos' => ['nullable', 'array'],
                'videos.*' => ['nullable', 'file', 'mimetypes:video/quicktime', 'mimes:mov', 'max:512000'],
            ]);
        }
        if (!empty($imageFiles)) {
            $request->validate([
                'images' => ['nullable', 'array'],
                'images.*' => ['nullable', 'file', 'mimetypes:image/png', 'mimes:png', 'max:51200'],
            ]);
        }

        Log::info('Artist update request received', [
            'artist_id' => $artist->id,
            'video_count' => count($videoFiles),
            'batch_id' => $batchId,
        ]);

        $data['thumbnail'] = $artist->thumbnail;
        $removable_photos = [];
        if($request->hasFile('thumbnail')){
            if(!empty($artist->thumbnail) && ($artist->thumbnail !== '/images/user_placeholder.png')){
                array_push($removable_photos, $artist->thumbnail);
            }
            $data['thumbnail'] = $this->_imageUploadService->uploadFile($request->file('thumbnail'), 'public/artists/thumbnail')->getPath();
        }

        $data['background_thumbnail'] = $artist->background_thumbnail;
        if($request->hasFile('background_thumbnail')){
            if(!empty($artist->background_thumbnail)){
                array_push($removable_photos, $artist->background_thumbnail);
            }
            $data['background_thumbnail'] = $this->_imageUploadService->uploadFile($request->file('background_thumbnail'), 'public/artists/background_thumbnail')->getPath();
        }

        $data['tshirt_thumbnail'] = $artist->tshirt_thumbnail;
        if($request->hasFile('tshirt_thumbnail')){
            if(!empty($artist->tshirt_thumbnail)){
                array_push($removable_photos, $artist->tshirt_thumbnail);
            }

            $data['tshirt_thumbnail'] = $this->_imageUploadService->uploadFile($request->file('tshirt_thumbnail'), 'public/artists/tshirt_thumbnail')->getPath();
        }
       
        // $artist_assest = $request->file(Constants::ARTIST_IMAGES);
        // $artist_facing_mode = $request->input(Constants::ARTIST_FACINGMODE);
        // $artist_langauge = $request->input(Constants::LANGUAGES_SELECT);
        // $all_images_links = $request->image_link;

        /**update artist */
        $artist->update($data);
        
        if(count($removable_photos) > 0){
            foreach ($removable_photos as $key => $photo_path) {
                $this->_imageUploadService->removeFile($photo_path);
            }
        }

        $positionedVideos = $this->artistVideoUploadService->mapVideoFilesToPositions($videoFiles);
        if (is_string($positionedVideos)) {
            Log::warning('Artist video filename validation failed', [
                'artist_id' => $artist->id,
                'batch_id' => $batchId,
                'error' => $positionedVideos,
            ]);
            return redirect()->back()->withInput()->withErrors([
                'videos' => $positionedVideos,
            ]);
        }

        $positionedImages = $this->artistVideoUploadService->mapImageFilesToPositions($imageFiles);
        if (is_string($positionedImages)) {
            Log::warning('Artist image filename validation failed', [
                'artist_id' => $artist->id,
                'batch_id' => $batchId,
                'error' => $positionedImages,
            ]);
            return redirect()->back()->withInput()->withErrors([
                'images' => $positionedImages,
            ]);
        }

        if (!empty($positionedVideos)) {
            $missingImages = array_diff(array_keys($positionedVideos), array_keys($positionedImages));
            if (!empty($missingImages)) {
                $missingList = implode(', ', $missingImages);
                Log::warning('Artist image required for uploaded videos', [
                    'artist_id' => $artist->id,
                    'batch_id' => $batchId,
                    'missing_positions' => $missingImages,
                ]);
                return redirect()->back()->withInput()->withErrors([
                    'images' => "PNG image required for video positions: {$missingList}.",
                ]);
            }
        }

        $results = [];
        $videoResponse = $this->processArtistVideoUploads($positionedVideos, $positionedImages, $artist, $data['name'] ?? null, [
            'artist_id' => $artist->id,
            'batch_id' => $batchId,
        ], $results);
            if ($videoResponse) {
            return $videoResponse->with('video_results', $results);
            }

        Log::info('Artist update request finished', [
            'artist_id' => $artist->id,
            'batch_id' => $batchId,
            'duration_ms' => (int) round((microtime(true) - $requestStart) * 1000),
        ]);
           
        // if($artist_assest){
        //     foreach($artist_assest as $key => $image){
        //         $artist_asset_image_path = $image->store('image', 'public'); 
        //         $all_images_links[] =  $artist_asset_image_path ;
        //     }
        // }
           
        // ArtistAsset::where('artist_id',$artist_id)->delete();
        // if($all_images_links){
        //     foreach($all_images_links as $key => $image_link){
        //         if (strpos($image_link, "http") === 0 || strpos($image_link, "https") === 0){
        //             $image_link = strstr($image_link, 'image');
        //         }

        //         ArtistAsset::create([                        
        //             'thumbnail' =>  $image_link,
        //             'fullimage' =>  $image_link,
        //             'artist_id' =>  $artist_id,
        //             'facingmode'=>  $artist_facing_mode[$key],
        //             'locale'    =>  $artist_langauge[$key]
        //         ]);
        //     }
        // }

        return redirect()->route('artist.edit', [$artist->id])
            ->with('success',"Artist updated successfully!")
            ->with('video_results', $results);
    }

    public function uploadMedia(Request $request, $artist_id)
    {
        try {
            $artist = Artist::findOrFail($artist_id);
            $request->validate([
                'position' => ['required', 'integer', 'min:1', 'max:6'],
                'video' => ['nullable', 'file', 'mimetypes:video/quicktime', 'mimes:mov', 'max:512000'],
                'image' => ['nullable', 'file', 'mimetypes:image/png', 'mimes:png', 'max:51200'],
            ]);

            $position = (int) $request->input('position');
            $videoFile = $request->file('video');
            $imageFile = $request->file('image');
            Log::info('Artist media upload received', [
                'artist_id' => $artist->id,
                'position' => $position,
                'has_video' => (bool) $videoFile,
                'has_image' => (bool) $imageFile,
            ]);

            if (!$videoFile && !$imageFile) {
                return response()->json([
                    'status' => 'failed',
                    'message' => 'No files uploaded.',
                ], 422);
            }

            if ($videoFile && !$imageFile) {
                return response()->json([
                    'status' => 'failed',
                    'message' => "PNG image required for video position {$position}.",
                ], 422);
            }

            // if ($imageFile && !$videoFile) {
            //     return response()->json([
            //         'status' => 'failed',
            //         'message' => "Video required for image position {$position}.",
            //     ], 422);
            // }

            $context = [
                'artist_id' => $artist->id,
                'batch_id' => uniqid('artist_video_', true),
            ];
            $normalizedName = $this->artistVideoUploadService->normalizeName($artist->name);
            $video = $artist->videos()->where('position', $position)->first();

            if (!$videoFile && $imageFile) {
                if (!$video) {
                    return response()->json([
                        'status' => 'failed',
                        'message' => "Video for position {$position} does not exist yet.",
                    ], 422);
                }

                $imageResult = $this->artistVideoUploadService->updateArtistVideoImage(
                    $video,
                    $imageFile,
                    $context + ['position' => $position, 'video_id' => $video->id]
                );
                if (!empty($imageResult['error'])) {
                    return response()->json([
                        'status' => 'failed',
                        'message' => $imageResult['error'],
                    ], 422);
                }

                return response()->json([
                    'status' => 'updated',
                    'position' => $position,
                    'message' => "Updated image for position {$position}.",
                ]);
            }

            if (!$video) {
                $duplicateExists = Video::query()
                    ->where('name', $normalizedName)
                    ->where('position', $position)
                    ->exists();
                if ($duplicateExists) {
                    return response()->json([
                        'status' => 'failed',
                        'message' => "Video for position {$position} already exists for this artist.",
                    ], 422);
                }

                $createError = $this->artistVideoUploadService->createArtistVideo(
                    $artist,
                    $normalizedName,
                    $position,
                    $videoFile,
                    $imageFile,
                    $context + ['position' => $position]
                );
                if ($createError) {
                    return response()->json([
                        'status' => 'failed',
                        'message' => $createError,
                    ], 422);
                }

                return response()->json([
                    'status' => 'created',
                    'position' => $position,
                    'message' => "Uploaded new video for position {$position}.",
                ]);
            }

            $replaceResult = $this->artistVideoUploadService->replaceArtistVideo(
                $video,
                $videoFile,
                $imageFile,
                $context + ['position' => $position, 'video_id' => $video->id]
            );
            if (!empty($replaceResult['error'])) {
                return response()->json([
                    'status' => 'failed',
                    'message' => $replaceResult['error'],
                ], 422);
            }
            if (!empty($replaceResult['replaced'])) {
                Log::info('Artist video replaced; regenerating media combos if enabled', [
                    'artist_id' => $artist->id,
                    'video_id' => $video->id,
                    'token' => $video->name . '_' . $video->position,
                ]);
                $this->deleteMediaCombinationsForToken($video->name . '_' . $video->position, true);
            }

            return response()->json([
                'status' => 'updated',
                'position' => $position,
                'message' => "Replaced video for position {$position}.",
            ]);
        } catch (\Throwable $exception) {
            Log::error('Artist media upload failed', [
                'artist_id' => $artist_id,
                'error' => $exception->getMessage(),
            ]);
            return response()->json([
                'status' => 'failed',
                'message' => 'Upload failed. Please try again.',
            ], 500);
        }
    }

    public function delete(Artist $artist){
        if(!empty($artist->thumbnail) && ($artist->thumbnail !== '/images/user_placeholder.png')){
            $this->_imageUploadService->removeFile($artist->thumbnail);
        }

        if(!empty($artist->background_thumbnail)){
            $this->_imageUploadService->removeFile($artist->background_thumbnail);
        }

        if(!empty($artist->tshirt_thumbnail)){
            $this->_imageUploadService->removeFile($artist->tshirt_thumbnail);
        }

        $artist->delete();
        
        return redirect()->back()->with('success',"Artist deleted successfully");
    }

    private function processArtistVideoUploads(array $videoFiles, array $imageFiles, Artist $artist, ?string $nameOverride, array $context = [], array &$results = [])
    {
        if (empty($videoFiles) && empty($imageFiles)) {
            return null;
        }

        $normalizedName = $this->artistVideoUploadService->normalizeName($nameOverride ?? $artist->name);
        $existingVideos = $artist->videos()->get()->keyBy('position');
        $positions = array_unique(array_merge(array_keys($videoFiles), array_keys($imageFiles)));
        foreach ($positions as $position) {
            $position = (int) $position;
            if ($position < 1 || $position > 6) {
                continue;
            }

            $file = $videoFiles[$position] ?? null;
            $imageFile = $imageFiles[$position] ?? null;
            $video = $existingVideos->get($position);
            if ($file && !$imageFile) {
                $results[$position] = [
                    'status' => 'failed',
                    'message' => "PNG image required for video position {$position}.",
                ];
                return redirect()->back()->withInput()->withErrors([
                    'images' => "PNG image required for video position {$position}.",
                ]);
            }
            if (!$file) {
                if (!$imageFile) {
                    continue;
                }
                if (!$video) {
                    $results[$position] = [
                        'status' => 'failed',
                        'message' => "Video for position {$position} does not exist yet.",
                    ];
                    return redirect()->back()->withInput()->withErrors([
                        'images' => "Video for position {$position} does not exist yet.",
                    ]);
                }

                $imageResult = $this->artistVideoUploadService->updateArtistVideoImage($video, $imageFile, $context);
                if (!empty($imageResult['error'])) {
                    $results[$position] = [
                        'status' => 'failed',
                        'message' => $imageResult['error'],
                    ];
                    return redirect()->back()->withInput()->withErrors([
                        'images' => $imageResult['error'],
                    ]);
                }
                $results[$position] = [
                    'status' => 'updated',
                    'message' => "Updated image for position {$position}.",
                ];
                continue;
            }
            if (!$video) {
                Log::info('Artist video create started', $context + [
                    'position' => $position,
                ]);
                $duplicateExists = Video::query()
                    ->where('name', $normalizedName)
                    ->where('position', $position)
                    ->exists();
                if ($duplicateExists) {
                    $results[$position] = [
                        'status' => 'failed',
                        'message' => "Video for position {$position} already exists for this artist.",
                    ];
                    return redirect()->back()->withInput()->withErrors([
                        'videos' => "Video for position {$position} already exists for this artist.",
                    ]);
                }

                $createError = $this->artistVideoUploadService->createArtistVideo($artist, $normalizedName, $position, $file, $imageFile, $context);
                if ($createError) {
                    $results[$position] = [
                        'status' => 'failed',
                        'message' => $createError,
                    ];
                    return redirect()->back()->withInput()->withErrors([
                        'videos' => $createError,
                    ]);
                }
                $results[$position] = [
                    'status' => 'created',
                    'message' => "Uploaded new video for position {$position}.",
                ];
                Log::info('Artist video create finished', $context + [
                    'position' => $position,
                ]);
                continue;
            }

            Log::info('Artist video replace started', $context + [
                'position' => $position,
                'video_id' => $video->id,
            ]);
            $replaceResult = $this->artistVideoUploadService->replaceArtistVideo($video, $file, $imageFile, $context);
            if (!empty($replaceResult['error'])) {
                $results[$position] = [
                    'status' => 'failed',
                    'message' => $replaceResult['error'],
                ];
                return redirect()->back()->withInput()->withErrors([
                    'videos' => $replaceResult['error'],
                ]);
            }
            if (!empty($replaceResult['replaced'])) {
                $this->deleteMediaCombinationsForToken($video->name . '_' . $video->position);
                $results[$position] = [
                    'status' => 'updated',
                    'message' => "Replaced video for position {$position}.",
                ];
            }
            Log::info('Artist video replace finished', $context + [
                'position' => $position,
                'video_id' => $video->id,
            ]);
        }

        return null;
    }

    private function deleteMediaCombinationsForToken(string $token, bool $regenerate = false): void
    {
        $mediaIds = MediaToken::where('token', $token)->pluck('media_id');
        $medias = $mediaIds->isEmpty()
            ? collect()
            : Media::whereIn('id', $mediaIds)->get(['id', 'name']);

        if ($medias->isEmpty()) {
            return;
        }

        $mediaIds = $medias->pluck('id')->all();
        $regenerationPayloads = [];
        if ($regenerate && $this->shouldRegenerateMediaOnReplace()) {
            Log::info('Building media regeneration payloads', [
                'token' => $token,
                'media_ids' => $mediaIds,
            ]);
            $regenerationPayloads = $this->buildMediaRegenerationPayloads($mediaIds);
        }

        MediaAsset::whereIn('media_id', $mediaIds)->delete();
        ModelMeta::whereIn('model_id', $mediaIds)
            ->where('model_type', Media::class)
            ->where('key', 'players')
            ->delete();
        Media::whereIn('id', $mediaIds)->delete();

        Log::info('Deleted media combinations after artist video update', [
            'token' => $token,
            'count' => count($mediaIds),
            'names' => $medias->pluck('name')->all(),
        ]);

        if (!empty($regenerationPayloads)) {
            Log::info('Dispatching media regeneration jobs', [
                'token' => $token,
                'count' => count($regenerationPayloads),
            ]);
            foreach ($regenerationPayloads as $payload) {
                RegenerateMediaFromPlayersJob::dispatch($payload['players'], $payload['options']);
            }
        }
    }

    private function buildMediaRegenerationPayloads(array $mediaIds): array
    {
        if (empty($mediaIds)) {
            return [];
        }

        $medias = Media::whereIn('id', $mediaIds)->get([
            'id',
            'camera_type',
            'hand_type',
            'capture_second',
        ]);

        if ($medias->isEmpty()) {
            return [];
        }

        $metaRows = ModelMeta::whereIn('model_id', $mediaIds)
            ->where('model_type', Media::class)
            ->where('key', 'players')
            ->orderBy('position')
            ->get(['model_id', 'value', 'position']);

        $playersByMedia = [];
        foreach ($metaRows as $row) {
            $playersByMedia[$row->model_id][] = [
                'player_id' => (int) $row->value,
                'meta_position' => (int) $row->position,
            ];
        }

        $payloads = [];
        foreach ($medias as $media) {
            $players = $playersByMedia[$media->id] ?? [];
            if (empty($players)) {
                continue;
            }
            $positionOverride = null;
            if ($media->camera_type === 'selfie' && $media->hand_type) {
                $positionOverride = $media->hand_type === 'left' ? 6 : ($media->hand_type === 'right' ? 5 : null);
            }

            $normalizedPlayers = [];
            foreach ($players as $player) {
                $position = $positionOverride ?? ($player['meta_position'] + 1);
                $normalizedPlayers[] = [
                    'player_id' => $player['player_id'],
                    'position' => $position,
                ];
            }
            $players = $normalizedPlayers;

            $payloads[] = [
                'players' => $players,
                'options' => [
                    'capture_second' => $media->capture_second,
                    'camera_type' => $media->camera_type,
                    'hand_type' => $media->hand_type,
                ],
            ];
        }

        return $payloads;
    }

    private function shouldRegenerateMediaOnReplace(): bool
    {
        return (bool) config('app.media_regenerate_on_replace', false);
    }
}
