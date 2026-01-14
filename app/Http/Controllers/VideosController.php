<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use App\Models\Video;
use Illuminate\Support\Facades\Storage;
use App\Models\Artist;
use App\Models\Media;
use App\Models\MediaAsset;
use App\Models\MediaToken;
use App\Models\ModelMeta;
use Illuminate\Support\Facades\Log;

class VideosController extends Controller
{
    /**
     * Show the application Videos.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function indexAction(Request $request)
    {
        $query = Video::query();

        if(!empty($request->search)){
            $normalizedSearch = $this->normalizeName($request->search);
            $query->where('name', 'like', '%'.$normalizedSearch.'%');
        }
        $videos = $query->orderBy('name', 'ASC')->get();
        $artists = Artist::orderBy('name', 'ASC')->get();
        $artistMap = [];
        foreach ($artists as $artist) {
            $artistMap[$this->normalizeName($artist->name)] = $artist->name;
        }
        foreach ($videos as $video) {
            $video->display_name = $artistMap[$video->name] ?? $video->name;
        }

        $response['videos'] = $videos;
        return view('videos.index', $response);
    }

    public function createAction(){
        $response['artists'] = Artist::orderBy('name', 'ASC')->get();
        return view('videos.create', $response);
    }
   
    public function storeAction(Request $request){
        $data = $request->validate([
            'artist_id' => ['required', 'integer', 'exists:artists,id'],
            'position' => ['required', 'integer', 'between:1,6'],
            'video' => ['required', 'file', 'mimetypes:video/quicktime', 'mimes:mov', 'max:512000'],
        ]);

        $artist = Artist::find($data['artist_id']);
        $data['name'] = $this->normalizeName($artist->name);
        $data['url'] = $this->buildVideoUrl($data['name'], (int) $data['position']);

        $duplicateExists = Video::query()
            ->where('name', $data['name'])
            ->where('position', $data['position'])
            ->exists();
        if ($duplicateExists) {
            $message = 'Video for this artist and position already exists.';
            if ($request->wantsJson()) {
                return response()->json(['message' => $message], 422);
            }
            return redirect()->back()->withInput()->withErrors(['position' => $message]);
        }

        $disk = Storage::disk('public');
        $videoPath = $data['url'];
        if ($disk->exists($videoPath)) {
            $message = 'Video file already exists on the server.';
            if ($request->wantsJson()) {
                return response()->json(['message' => $message], 422);
            }
            return redirect()->back()->withInput()->withErrors(['video' => $message]);
        }

        $disk->makeDirectory('player_videos');
        $storedPath = $disk->putFileAs('player_videos', $request->file('video'), basename($videoPath));
        if (!$storedPath) {
            $message = 'Video upload failed. Please try again.';
            if ($request->wantsJson()) {
                return response()->json(['message' => $message], 500);
            }
            return redirect()->back()->withInput()->withErrors(['video' => $message]);
        }

        try {
            Video::create($data);
        } catch (\Throwable $exception) {
            if ($disk->exists($videoPath)) {
                $disk->delete($videoPath);
            }
            throw $exception;
        }

        Session::flash('success', 'Video saved successfully');
        if($request->wantsJson()){
            return response()->json(['redirect' => route('videos.index')]);
        }
        
        return redirect()->route('videos.index')->with('success',"Video saved successfully!");
    }

    public function editAction(Video $video){
        $artists = Artist::orderBy('name', 'ASC')->get();
        $selectedArtistId = $video->artist_id;
        if (!$selectedArtistId) {
            foreach ($artists as $artist) {
                if ($this->normalizeName($artist->name) === $video->name) {
                    $selectedArtistId = $artist->id;
                    break;
                }
            }
        }

        $response['video'] = $video;
        $response['video_url'] = $video->url ? Storage::url($video->url) : null;
        $response['artists'] = $artists;
        $response['selected_artist_id'] = $selectedArtistId;
        return view('videos.edit', $response);
    }

    /**update media */
    public function updateAction(Request $request, Video $video){
        $data = $request->validate([
            'video' => ['nullable', 'file', 'mimetypes:video/quicktime', 'mimes:mov', 'max:512000'],
        ]);

        $data['artist_id'] = $video->artist_id;
        $data['name'] = $video->name;
        $data['position'] = $video->position;
        $data['url'] = $video->url;

        $disk = Storage::disk('public');
        $tempVideoPath = null;
        if ($request->hasFile('video')) {
            $videoPath = $data['url'];
            $disk->makeDirectory('player_videos');
            $tempFilename = 'tmp_' . uniqid('video_', true) . '.mov';
            $storedPath = $disk->putFileAs('player_videos', $request->file('video'), $tempFilename);
            if (!$storedPath) {
                $message = 'Video upload failed. Please try again.';
                if ($request->wantsJson()) {
                    return response()->json(['message' => $message], 500);
                }
                return redirect()->back()->withInput()->withErrors(['video' => $message]);
            }

            $tempVideoPath = 'player_videos/' . $tempFilename;
        }

        if ($tempVideoPath) {
            $original = $video->only(['name', 'position', 'url', 'artist_id']);
            try {
                $video->update($data);
            } catch (\Throwable $exception) {
                if ($disk->exists($tempVideoPath)) {
                    $disk->delete($tempVideoPath);
                }
                throw $exception;
            }

            $originalUrl = $original['url'] ?? null;
            $finalPath = $data['url'];
            $backupPath = null;
            if ($disk->exists($finalPath)) {
                $backupPath = $finalPath . '.bak_' . uniqid('', true);
                $disk->move($finalPath, $backupPath);
            }

            $moved = $disk->move($tempVideoPath, $finalPath);
            if (!$moved) {
                $video->update($original);
                if ($disk->exists($tempVideoPath)) {
                    $disk->delete($tempVideoPath);
                }
                if ($backupPath && $disk->exists($backupPath)) {
                    $disk->move($backupPath, $finalPath);
                }
                $message = 'Video upload failed. Please try again.';
                if ($request->wantsJson()) {
                    return response()->json(['message' => $message], 500);
                }
                return redirect()->back()->withInput()->withErrors(['video' => $message]);
            }

            if ($backupPath && $disk->exists($backupPath)) {
                $disk->delete($backupPath);
            }

            if (!empty($originalUrl) && $originalUrl !== $finalPath && $disk->exists($originalUrl)) {
                $disk->delete($originalUrl);
            }
        }

        if ($tempVideoPath) {
            $this->deleteMediaCombinationsForToken($original['name'] . '_' . $original['position']);
        }

        Session::flash('success', 'Video updated successfully');
        if($request->wantsJson()){
            return response()->json(['redirect' => route('videos.index')]);
        }

        return redirect()->back()->with('success',"Video updated successfully");
    }

    public function deleteAction(Request $request, Video $video){
        $this->deleteMediaCombinationsForToken($video->name . '_' . $video->position);
        if (!empty($video->url)) {
            $disk = Storage::disk('public');
            if ($disk->exists($video->url)) {
                $disk->delete($video->url);
            }
        }
        if (!empty($video->image_url)) {
            $disk = Storage::disk('public');
            if ($disk->exists($video->image_url)) {
                $disk->delete($video->image_url);
            }
        }
        $video->delete();
        Session::flash('success', 'Video deleted successfully');
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Video deleted successfully']);
        }
        return redirect()->back()->with('success',"Video deleted successfully");
    }

    private function normalizeName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\s+/', '_', $name);
        return strtolower($name ?? '');
    }

    private function buildVideoUrl(string $normalizedName, int $position): string
    {
        return 'player_videos/' . $normalizedName . '_' . $position . '.mov';
    }

    private function deleteMediaCombinationsForToken(string $token): void
    {
        $mediaIds = MediaToken::where('token', $token)->pluck('media_id');
        $medias = $mediaIds->isEmpty()
            ? collect()
            : Media::whereIn('id', $mediaIds)->get(['id', 'name']);

        if ($medias->isEmpty()) {
            return;
        }

        $mediaIds = $medias->pluck('id')->all();
        MediaAsset::whereIn('media_id', $mediaIds)->delete();
        ModelMeta::whereIn('model_id', $mediaIds)
            ->where('model_type', Media::class)
            ->where('key', 'players')
            ->delete();
        Media::whereIn('id', $mediaIds)->delete();

        Log::info('Deleted media combinations after video update', [
            'token' => $token,
            'count' => count($mediaIds),
            'names' => $medias->pluck('name')->all(),
        ]);
    }
}
