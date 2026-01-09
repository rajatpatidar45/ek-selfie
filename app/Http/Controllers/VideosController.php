<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use App\Models\Video;
use Illuminate\Support\Facades\Storage;
use App\Models\Artist;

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
            'artist_name' => ['required', 'string', 'exists:artists,name'],
            'position' => ['required', 'integer', 'between:1,6'],
        ]);

        $data['name'] = $this->normalizeName($data['artist_name']);
        $data['url'] = $this->buildVideoUrl($data['name'], (int) $data['position']);
        unset($data['artist_name']);

        Video::create($data);

        Session::flash('success', 'Video saved successfully');
        if($request->wantsJson()){
            return response()->json(['redirect' => route('videos.index')]);
        }
        
        return redirect()->route('videos.index')->with('success',"Video saved successfully!");
    }

    public function editAction(Video $video){
        $artists = Artist::orderBy('name', 'ASC')->get();
        $selectedArtistName = null;
        foreach ($artists as $artist) {
            if ($this->normalizeName($artist->name) === $video->name) {
                $selectedArtistName = $artist->name;
                break;
            }
        }

        $response['video'] = $video;
        $response['video_url'] = $video->url ? Storage::url($video->url) : null;
        $response['artists'] = $artists;
        $response['selected_artist_name'] = $selectedArtistName;
        return view('videos.edit', $response);
    }

    /**update media */
    public function updateAction(Request $request, Video $video){
        $data = $request->validate([
            'artist_name' => ['required', 'string', 'exists:artists,name'],
            'position' => ['required', 'integer', 'between:1,6'],
        ]);

        $data['name'] = $this->normalizeName($data['artist_name']);
        $data['url'] = $this->buildVideoUrl($data['name'], (int) $data['position']);
        unset($data['artist_name']);

        $video->update($data);

        Session::flash('success', 'Video updated successfully');
        if($request->wantsJson()){
            return response()->json(['redirect' => route('videos.index')]);
        }

        return redirect()->back()->with('success',"Video updated successfully");
    }

    public function deleteAction(Video $video){
        $video->delete();
        Session::flash('success', 'Video deleted successfully');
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
}

