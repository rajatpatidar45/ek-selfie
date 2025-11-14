<?php

namespace App\Http\Controllers\Api;

use App\Models\Media;
use App\Models\PlayerStat;
use Illuminate\Http\Request;
use App\Models\PlayerMediaCount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;


class StatController extends Controller
{

    // public function index(Request $request)
    // {
    //     try {
    //         $rawCameraStats = DB::table('player_stats')
    //             ->select(
    //                 'camera_type',
    //                 'hand_type',
    //                 'player_id',
    //                 'player_name',
    //                 DB::raw('COUNT(*) as player_count'),
    //                 DB::raw('COUNT(DISTINCT media_id) as media_types')
    //             )
    //             ->where('type', 'camera')
    //             ->whereNotNull('camera_type')
    //             ->groupBy('camera_type', 'hand_type', 'player_name', 'player_id')
    //             ->get();

    //         $cameraStats = $rawCameraStats->groupBy('camera_type')->map(function ($group, $cameraType) {
    //             if ($cameraType === 'selfie') {
    //                 // group by hand_type for selfie
    //                 $handGroups = $group->groupBy('hand_type')->map(function ($handGroup) {
    //                     // each player => { count, media_types }
    //                     $players = $handGroup->mapWithKeys(function ($item) {
    //                         return [
    //                             $item->player_name => [
    //                                 'player_id' => $item->player_id ?? null,
    //                                 'count' => (int) $item->player_count,
    //                                 'media_types' => (int) $item->media_types,
    //                             ]
    //                         ];
    //                     });

    //                     // total_count for this hand (sum of player counts)
    //                     $total = $handGroup->sum('player_count');

    //                     return [
    //                         'players' => $players,
    //                         'total_count' => (int) $total,
    //                     ];
    //                 });

    //                 return [
    //                     'total_count' => (int) $group->sum('player_count'),
    //                     'left'  => $handGroups->get('left', ['players' => (object)[], 'total_count' => 0]),
    //                     'right' => $handGroups->get('right', ['players' => (object)[], 'total_count' => 0]),
    //                 ];
    //             }

    //             // for portrait or other camera types (no hand grouping)
    //             // $players = $group->mapWithKeys(function ($item) {
    //             //     return [
    //             //         $item->player_name => [
    //             //             'player_id' => $item->player_id ?? null,
    //             //             'count' => (int) $item->player_count,
    //             //             'media_types' => (int) $item->media_types,
    //             //         ]
    //             //     ];
    //             // });

    //             // $players = $group->groupBy('player_name')->map(function ($items) {
    //             //     return [
    //             //         'player_id' => $items->first()->player_id ?? null,
    //             //         'count' => (int) $items->sum('player_count'),
    //             //         'media_types' => (int) $items->sum('media_types'),
    //             //     ];
    //             // });

    //             $players = $group->groupBy('player_name')->map(function ($items) {
    //                 $uniqueMediaIds = $items->pluck('media_id')->unique()->count();

    //                 return [
    //                     'player_id' => $items->first()->player_id ?? null,
    //                     'count' => (int) $items->sum('player_count'),
    //                     'media_types' => (int) $uniqueMediaIds,
    //                 ];
    //             });


    //             return [
    //                 'total_count' => (int) $group->sum('player_count'),
    //                 'players' => $players,
    //             ];
    //         });

    //         // FILTER STATS (unchanged)
    //         $rawFilterStats = DB::table('player_stats')
    //             ->select('filter', DB::raw('COUNT(*) as filter_count'))
    //             ->where('type', 'filter')
    //             ->whereNotNull('filter')
    //             ->where('filter', '!=', '')
    //             ->groupBy('filter')
    //             ->get();

    //         $filterStats = [
    //             'total_count' => (int) $rawFilterStats->sum('filter_count'),
    //             'filters' => $rawFilterStats->mapWithKeys(fn($item) => [$item->filter => (int) $item->filter_count]),
    //         ];

    //         $finalStats = [
    //             'camera' => $cameraStats,
    //             'filter' => $filterStats,
    //         ];

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Stats fetched successfully',
    //             'data' => $finalStats
    //         ], 200);
    //     } catch (\Exception $e) {
    //         Log::error('Error fetching stats: ' . $e->getMessage());
    //         return response()->json(['message' => 'Error fetching stats', 'error' => $e->getMessage()], 500);
    //     }
    // }

    // public function index(Request $request)
    // {
    //     try {
    //         // ✅ Fixed Query Block
    //         $rawCameraStats = DB::table('player_stats')
    //             ->select(
    //                 'camera_type',
    //                 'hand_type',
    //                 'player_id',
    //                 'player_name',
    //                 DB::raw('COUNT(*) as player_count'),
    //                 DB::raw('COUNT(DISTINCT media_id) as media_types')
    //             )
    //             ->where('type', 'camera')
    //             ->whereNotNull('camera_type')
    //             ->groupBy('camera_type', 'hand_type', 'player_name', 'player_id')
    //             ->get();

    //         $cameraStats = $rawCameraStats->groupBy('camera_type')->map(function ($group, $cameraType) {
    //             if ($cameraType === 'selfie') {
    //                 // group by hand_type for selfie
    //                 $handGroups = $group->groupBy('hand_type')->map(function ($handGroup) {
    //                     // each player => { count, media_types }
    //                     $players = $handGroup->mapWithKeys(function ($item) {
    //                         return [
    //                             $item->player_name => [
    //                                 'player_id' => $item->player_id ?? null,
    //                                 'count' => (int) $item->player_count,
    //                                 'media_types' => (int) $item->media_types,
    //                             ]
    //                         ];
    //                     });

    //                     // total_count for this hand (sum of player counts)
    //                     $total = $handGroup->sum('player_count');

    //                     return [
    //                         'players' => $players,
    //                         'total_count' => (int) $total,
    //                     ];
    //                 });

    //                 return [
    //                     'total_count' => (int) $group->sum('player_count'),
    //                     'left'  => $handGroups->get('left', ['players' => (object)[], 'total_count' => 0]),
    //                     'right' => $handGroups->get('right', ['players' => (object)[], 'total_count' => 0]),
    //                 ];
    //             }

    //             // for portrait or other camera types (no hand grouping)
    //             $players = $group->groupBy('player_name')->map(function ($items) {
    //                 return [
    //                     'player_id' => $items->first()->player_id ?? null,
    //                     'count' => (int) $items->sum('player_count'),
    //                     'media_types' => (int) $items->sum('media_types'),
    //                 ];
    //             });

    //             return [
    //                 'total_count' => (int) $group->sum('player_count'),
    //                 'players' => $players,
    //             ];
    //         });

    //         // FILTER STATS (unchanged)
    //         $rawFilterStats = DB::table('player_stats')
    //             ->select('filter', DB::raw('COUNT(*) as filter_count'))
    //             ->where('type', 'filter')
    //             ->whereNotNull('filter')
    //             ->where('filter', '!=', '')
    //             ->groupBy('filter')
    //             ->get();

    //         $filterStats = [
    //             'total_count' => (int) $rawFilterStats->sum('filter_count'),
    //             'filters' => $rawFilterStats->mapWithKeys(fn($item) => [$item->filter => (int) $item->filter_count]),
    //         ];

    //         $finalStats = [
    //             'camera' => $cameraStats,
    //             'filter' => $filterStats,
    //         ];

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Stats fetched successfully',
    //             'data' => $finalStats
    //         ], 200);
    //     } catch (\Exception $e) {
    //         Log::error('Error fetching stats: ' . $e->getMessage());
    //         return response()->json(['message' => 'Error fetching stats', 'error' => $e->getMessage()], 500);
    //     }
    // }

    // public function index(Request $request)
    // {
    //     // Fetch raw rows (no GROUP BY)
    //     $rawStats = DB::table('player_stats')
    //         ->select('camera_type', 'hand_type', 'player_name', 'player_id', 'media_id')
    //         ->where('type', 'camera')
    //         ->whereNotNull('camera_type')
    //         ->get();

    //     // Group by camera_type first
    //     $cameraStats = $rawStats->groupBy('camera_type')->map(function ($group, $cameraType) {
    //         if ($cameraType === 'selfie') {
    //             // For selfie, group by hand_type then by player
    //             $handGroups = $group->groupBy('hand_type')->map(function ($handGroup) {
    //                 // players grouped by player_id inside this hand
    //                 $players = $handGroup->groupBy('player_id')->map(function ($items) {
    //                     return [
    //                         'player_id'   => $items->first()->player_id,
    //                         'count'       => $items->count(), // number of rows (media occurrences)
    //                         'media_types' => $items->pluck('media_id')->unique()->count(), // unique media ids
    //                     ];
    //                 });

    //                 // convert players keyed by player_id to keyed by player_name (if you prefer names as keys)
    //                 $playersByName = $handGroup->groupBy('player_id')->mapWithKeys(function ($items, $playerId) {
    //                     $playerName = $items->first()->player_name ?? (string)$playerId;
    //                     return [
    //                         $playerName => [
    //                             'player_id' => $playerId,
    //                             'count' => $items->count(),
    //                             'media_types' => $items->pluck('media_id')->unique()->count(),
    //                         ]
    //                     ];
    //                 });

    //                 return [
    //                     'players' => $playersByName,
    //                     'total_count' => $handGroup->count(),
    //                 ];
    //             });

    //             return [
    //                 'total_count' => $group->count(),
    //                 'left'  => $handGroups->get('left', ['players' => (object)[], 'total_count' => 0]),
    //                 'right' => $handGroups->get('right', ['players' => (object)[], 'total_count' => 0]),
    //             ];
    //         }

    //         // For portrait and other camera types: no hand grouping — group by player_id
    //         $players = $group->groupBy('player_id')->mapWithKeys(function ($items, $playerId) {
    //             $playerName = $items->first()->player_name ?? (string)$playerId;
    //             return [
    //                 $playerName => [
    //                     'player_id' => $playerId,
    //                     'count' => $items->count(),
    //                     'media_types' => $items->pluck('media_id')->unique()->count(),
    //                 ],
    //             ];
    //         });

    //         return [
    //             'total_count' => $group->count(),
    //             'players' => $players,
    //         ];
    //     });

    //     // FILTER STATS (unchanged from yours)
    //     $rawFilterStats = DB::table('player_stats')
    //         ->select('filter', DB::raw('COUNT(*) as filter_count'))
    //         ->where('type', 'filter')
    //         ->whereNotNull('filter')
    //         ->where('filter', '!=', '')
    //         ->groupBy('filter')
    //         ->get();

    //     $filterStats = [
    //         'total_count' => (int) $rawFilterStats->sum('filter_count'),
    //         'filters' => $rawFilterStats->mapWithKeys(fn($item) => [$item->filter => (int) $item->filter_count]),
    //     ];

    //     $finalStats = [
    //         'camera' => $cameraStats,
    //         'filter' => $filterStats,
    //     ];

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Stats fetched successfully',
    //         'data' => $finalStats
    //     ], 200);

    // }

    // public function index(Request $request)
    // {
    //     // Fetch raw rows (no GROUP BY)
    //     $rawStats = DB::table('player_stats')
    //         ->select('camera_type', 'hand_type', 'player_name', 'player_id', 'media_id')
    //         ->where('type', 'camera')
    //         ->whereNotNull('camera_type')
    //         ->get();

    //     // Group by camera_type first
    //     $cameraStats = $rawStats->groupBy('camera_type')->map(function ($group, $cameraType) {
    //         if ($cameraType === 'selfie') {
    //             // For selfie, group by hand_type then by player
    //             $handGroups = $group->groupBy('hand_type')->map(function ($handGroup) {
    //                 // players grouped by player_id inside this hand
    //                 $players = $handGroup->groupBy('player_id')->map(function ($items) {
    //                     return [
    //                         'player_id'   => $items->first()->player_id,
    //                         'count'       => $items->count(), // number of rows (media occurrences)
    //                         'media_types' => $items->pluck('media_id')->unique()->count(), // unique media ids
    //                     ];
    //                 });

    //                 // convert players keyed by player_id to keyed by player_name (if you prefer names as keys)
    //                 $playersByName = $handGroup->groupBy('player_id')->mapWithKeys(function ($items, $playerId) {
    //                     $playerName = $items->first()->player_name ?? (string)$playerId;
    //                     return [
    //                         $playerName => [
    //                             'player_id' => $playerId,
    //                             'count' => $items->count(),
    //                             'media_types' => $items->pluck('media_id')->unique()->count(),
    //                         ]
    //                     ];
    //                 });

    //                 return [
    //                     'players' => $playersByName,
    //                     'total_count' => $handGroup->count(),
    //                 ];
    //             });

    //             return [
    //                 'total_count' => $group->count(),
    //                 'left'  => $handGroups->get('left', ['players' => (object)[], 'total_count' => 0]),
    //                 'right' => $handGroups->get('right', ['players' => (object)[], 'total_count' => 0]),
    //             ];
    //         }

    //         // For portrait and other camera types: no hand grouping — group by player_id
    //         $players = $group->groupBy('player_id')->mapWithKeys(function ($items, $playerId) {
    //             $playerName = $items->first()->player_name ?? (string)$playerId;
    //             return [
    //                 $playerName => [
    //                     'player_id' => $playerId,
    //                     'count' => $items->count(),
    //                     'media_types' => $items->pluck('media_id')->unique()->count(),
    //                 ],
    //             ];
    //         });

    //         return [
    //             'total_count' => $group->count(),
    //             'players' => $players,
    //         ];
    //     });

    //     // FILTER STATS (unchanged from yours)
    //     $rawFilterStats = DB::table('player_stats')
    //         ->select('filter', DB::raw('COUNT(*) as filter_count'))
    //         ->where('type', 'filter')
    //         ->whereNotNull('filter')
    //         ->where('filter', '!=', '')
    //         ->groupBy('filter')
    //         ->get();

    //     $filterStats = [
    //         'total_count' => (int) $rawFilterStats->sum('filter_count'),
    //         'filters' => $rawFilterStats->mapWithKeys(fn($item) => [$item->filter => (int) $item->filter_count]),
    //     ];

    //     $finalStats = [
    //         'camera' => $cameraStats,
    //         'filter' => $filterStats,
    //     ];

    //     // return view('analytics.index', compact('finalStats'));
    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Stats fetched successfully',
    //         'data' => $finalStats
    //     ], 200);
    // }


    public function store(Request $request)
    {
        Log::info('StatController@store called with payload: ' . json_encode($request->all()));
        $validator = Validator::make($request->all(), [
            'camera_type' => 'nullable|string',
            'hand_type' => 'nullable|string',
            'team_id' => 'nullable|integer',
            'team_name' => 'nullable|string',
            'media_id' => 'nullable|integer',
            'background_id' => 'nullable|integer',
            'ai_background' => 'nullable|string',
            'standard_background' => 'nullable|string',
            'filter_mode' => 'nullable|string',
            'filter_name' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->filter_mode == 'true') {
            $type = 'filter';
        } else {
            $type = 'camera';
        }

        try {
            $timestamp = now();
            if (isset($request->media_id) && $request->media_id && $type == 'camera') {
                $media = Media::with('players')->where('id', $request->media_id)->first();
                $players = $media ? $media->players->map(function ($player) {
                    return [
                        'id' => $player->id,
                        'name' => $player->name
                    ];
                })->toArray() : [];

                foreach ($players as $player) {
                    $data = [
                        'type' => $type,
                        'camera_type' => $request->camera_type ?? null,
                        'hand_type' => $request->hand_type ?? null,
                        'team_id' => $request->team_id ?? null,
                        'team_name' => $request->team_name ?? null,
                        'media_id' => $request->media_id ?? null,
                        'background_id' => $request->background_id ?? null,
                        'player_id' => $player['id'],
                        'player_name' => $player['name'],
                        'filter' => $request->filter_name ?? null,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];

                    $stats = PlayerStat::create($data);

                    $camera_selfie_type = $request->camera_type === 'selfie' ? $request->hand_type : $request->camera_type;
                    if ($stats) {
                        $record = PlayerMediaCount::where('player_id', $player['id'])
                            ->where('media_id', $request->media_id)->where('type', $camera_selfie_type)
                            ->first();

                        // if ($record) {
                        //     $record->increment('count');
                        // } else {
                            PlayerMediaCount::create([
                                'player_id' => $player['id'],
                                'media_id' => $request->media_id,
                                'count' => 1,
                                'type' => $camera_selfie_type, // use hand_type for selfie, else camera_type, its different from above type both are different used fro difference purposes
                                'created_at' => $timestamp,
                                'updated_at' => $timestamp,
                            ]);
                        // }
                    }
                }
            } else {
                //this section is for filter
                $data = [
                    'type' => $type,
                    'camera_type' => $request->camera_type ?? null,
                    'hand_type' => $request->hand_type ?? null,
                    'team_id' => $request->team_id ?? null,
                    'team_name' => $request->team_name ?? null,
                    'media_id' => $request->media_id ?? null,
                    'background_id' => $request->background_id ?? null,
                    'player_id' => $request->player_id ?? null,
                    'player_name' => $request->player_name ?? null,
                    'filter' => $request->filter_name ?? null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
                $stats = PlayerStat::create($data);

                // $camera_selfie_type = $request->camera_type === 'selfie' ? $request->hand_type : $request->camera_type;
                // if ($stats) {
                //     $record = PlayerMediaCount::where('player_id', $request->player_id)
                //         ->where('media_id', $request->media_id)->where('type', $camera_selfie_type)
                //         ->first();

                //     if ($record) {
                //         $record->increment('count');
                //     } else {
                //         PlayerMediaCount::create([
                //             'player_id' => $request->player_id,
                //             'media_id' => $request->media_id,
                //             'count' => 1,
                //             'type' => $camera_selfie_type, // use hand_type for selfie, else camera_type, its different from above type both are different used fro difference purposes
                //         ]);
                //     }
                // }
            }

            return response()->json(['message' => 'Stat recorded successfully'], 201);
        } catch (\Exception $e) {
            Log::error('Error recording stat: ' . $e->getMessage());
            return response()->json(['message' => 'Error recording stat', 'error' => $e->getMessage()], 500);
        }
    }

    // public function storePlayerMediaCount(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'player_id' => 'required|integer',
    //         'media_id' => 'required|integer',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Validation error',
    //             'errors' => $validator->errors()
    //         ], 422);
    //     }

    //     try {

    //         $player_id = $request->player_id;
    //         $media_id = $request->media_id;
    //         $type = $request->type ?? 'portrait';
    //         Log::info("Storing PlayerMediaCount for player_id: $player_id, media_id: $media_id, type: $type");

    //         $record = PlayerMediaCount::where('player_id', $player_id)
    //             ->where('media_id', $media_id)->where('type', $type)
    //             ->first();

    //         if ($record) {
    //             $record->increment('count');
    //             $message = 'Count incremented successfully.';
    //         } else {
    //             PlayerMediaCount::create([
    //                 'player_id' => $player_id,
    //                 'media_id' => $media_id,
    //                 'count' => 1,
    //                 'type' => $type,
    //             ]);
    //             $message = 'New record created successfully.';
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'message' => $message,
    //         ], 200);
    //     } catch (\Exception $e) {
    //         Log::error('PlayerMediaCountController@store error: ' . $e->getMessage());
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Something went wrong while saving player media count. ' . $e->getMessage(),
    //         ], 500);
    //     }
    // }

    // public function getPlayerMediaCount($player_id, $type)
    // {
    //     try {
    //         $record = PlayerMediaCount::where('player_id', $player_id)
    //             ->where('type', $type)
    //             ->get(['media_id', 'count']);

    //         if ($record->isEmpty()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Record not found.',
    //                 'data' => null
    //             ], 404);
    //         }

    //         $mediaIds = $record->pluck('media_id')->toArray();

    //         $media = Media::with('players')->whereIn('id', $mediaIds)->get();

    //         $data = [];
    //         foreach ($media as $mediaItem) {
    //             $mediaCount = $record->where('media_id', $mediaItem->id)->first();
    //             $count = $mediaCount ? $mediaCount->count : 0;

    //             $playerNames = $mediaItem->players->pluck('name')->toArray();
    //             $players = implode(', ', $playerNames);

    //             $data[] = [
    //                 'media_name' => $mediaItem->name,
    //                 'count' => $count,
    //                 'players' => $players,
    //             ];
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'data' => $data
    //         ], 200);
    //     } catch (\Exception $e) {
    //         Log::error('Error fetching player media count: ' . $e->getMessage());

    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Something went wrong.',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }

    // public function getPlayerMediaCount($player_id, $type)
    // {
    //      $record = PlayerMediaCount::where('player_id', $player_id)
    //             ->where('type', $type)
    //             ->get(['media_id', 'count']);

    //     if ($record->isEmpty()) {
    //         return response()->json([]);  
    //     }
    //     $mediaIds = $record->pluck('media_id')->toArray();

    //     $media = Media::with('players')->whereIn('id', $mediaIds)->get();

    //     $data = [];
    //     foreach ($media as $mediaItem) {
    //         $mediaCount = $record->where('media_id', $mediaItem->id)->first();
    //         $count = $mediaCount ? $mediaCount->count : 0;

    //         $playerNames = $mediaItem->players->pluck('name')->toArray();
    //         $players = implode(', ', $playerNames);

    //         $data[] = [
    //             'media_name' => $mediaItem->name,
    //             'count' => $count,
    //             'players' => $players,
    //         ];
    //     }
    //     // return response()->json($data);
    //     return response()->json([
    //             'status' => true,
    //             'data' => $data
    //         ], 200);
    // }
}
