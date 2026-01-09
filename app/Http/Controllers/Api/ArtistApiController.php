<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ArtistApiController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $query = Artist::query()->with(['assets', 'videos'])->orderByDesc('created_at');

        if($request->has('team_id') && !empty($request->team_id)){
            $query->where(['team_id' => $request->team_id, 'is_active' => true]);
        }

        $response = $query->get();

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
        $request->validate([
            "name" => "required",
        ]);
        return Artist::create($request->all());
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Artist  $artist
     * @return \Illuminate\Http\Response
     */
    public function show(string $artist)
    {
        //
        return Artist::with(['assets', 'videos'])->findOrFail($artist);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Artist  $artist
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Artist $artist)
    {
        //
        $request->validate(["name" => ["required"]]);
        $artist->update($request->all());
        return response($artist);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Artist  $artist
     * @return \Illuminate\Http\Response
     */
    public function destroy(Artist $artist)
    {
        //
        return response($artist->delete(), Response::HTTP_NO_CONTENT);
    }

    /**
     * Search artist resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function search(Request $request)
    {
        $current_page = $request->current_page;
        $per_page = $request->per_page;
        $query = Artist::query();
        if (isset($request->name)){
            $query->whereRaw('LOWER(name) LIKE (?)', '%' . strtolower($request->name) . '%');
        }
        return $query->paginate($per_page, ["*"], null, $current_page);
    }
}
