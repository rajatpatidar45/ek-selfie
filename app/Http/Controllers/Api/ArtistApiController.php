<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\PlayerMediaCount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('media')
                    ->whereColumn('media.id', 'player_media_counts.media_id');
            })
            ->where('created_at', '>=', now()->subDays(30));

        if ($request->has('is_kiosk_mode')) {
            $selectedCountsQuery->where('is_kiosk_mode', $request->boolean('is_kiosk_mode'));
        }

        if ($request->filled('type')) {
            $selectedCountsQuery->where('type', $request->input('type'));
        }
        $selectedCounts = $selectedCountsQuery
            ->selectRaw('
                player_id,
                COUNT(*) as total,
                SUM(CASE WHEN position = 1 THEN 1 ELSE 0 END) as total_pos_1,
                SUM(CASE WHEN position = 2 THEN 1 ELSE 0 END) as total_pos_2,
                SUM(CASE WHEN position = 3 THEN 1 ELSE 0 END) as total_pos_3,
                SUM(CASE WHEN position = 4 THEN 1 ELSE 0 END) as total_pos_4
            ')
            ->groupBy('player_id')
            ->get();

        $countsByPlayer = [];
        foreach ($selectedCounts as $row) {
            $playerId = (int) $row->player_id;
            $countsByPlayer[$playerId] = [
                'total' => (int) $row->total,
                1 => (int) $row->total_pos_1,
                2 => (int) $row->total_pos_2,
                3 => (int) $row->total_pos_3,
                4 => (int) $row->total_pos_4,
            ];
        }

        $response = $response
            ->map(function ($artist) use ($countsByPlayer) {
                $playerCounts = $countsByPlayer[$artist->id] ?? ['total' => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0];
                $artist->setAttribute('selected_count_1', $playerCounts[1]);
                $artist->setAttribute('selected_count_2', $playerCounts[2]);
                $artist->setAttribute('selected_count_3', $playerCounts[3]);
                $artist->setAttribute('selected_count_4', $playerCounts[4]);
                $artist->setAttribute('selected_count', $playerCounts['total']);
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
