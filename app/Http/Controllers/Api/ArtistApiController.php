<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\PlayerMediaCount;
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
        $query = Artist::query()->with(['assets', 'videos']);

        if($request->has('team_id') && !empty($request->team_id)){
            $query->where(['team_id' => $request->team_id, 'is_active' => true]);
        }

        $response = $query->get();

        $artistIds = $response->pluck('id')->filter()->values();
        $selectedCountsQuery = PlayerMediaCount::whereIn('player_id', $artistIds)
            ->where('created_at', '>=', now()->subDays(30));

        if ($request->has('is_kiosk_mode')) {
            $selectedCountsQuery->where('is_kiosk_mode', $request->boolean('is_kiosk_mode'));
        }

        if ($request->filled('type')) {
            $selectedCountsQuery->where('type', $request->input('type'));
        }
        $selectedCounts = $selectedCountsQuery
            ->selectRaw('player_id, COUNT(*) as total')
            ->groupBy('player_id')
            ->pluck('total', 'player_id');

        $response = $response
            ->map(function ($artist) use ($selectedCounts) {
                $artist->setAttribute('selected_count', (int) ($selectedCounts[$artist->id] ?? 0));
                return $artist;
            })
            ->sortByDesc('selected_count')
            ->values();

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
