<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\PlayerMediaCount;
use App\Models\User;
use App\Utils\Constants;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\StatsExport;
use Carbon\Carbon;

class AdminsController extends Controller
{
    /**
     * Show the application admins.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        $current_user = Auth::user();
        if ($request->ajax()) {
            $data = User::select('id','name','email')
                ->where('role', Constants::ROLE_ADMIN)
                ->get();
            return Datatables::of($data)->addIndexColumn()
                ->addColumn('action', function($row) use ($current_user){
                    if($current_user->id !== $row['id']){
                        $btn = '<a href="'.route('users.destroy', ["user" => $row['id']]).'" onclick="return ConfirmForDeleteUser()" class="btn btn-sm theme-color  delete-data"><i class="fa fa-trash"></i></a>';
                        return $btn;
                    }
                    return null;                   
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('user.admins');
    }
    
    public function store(Request $request){
       $request->validate([
            'email'=>'required|email|unique:users',
            'password' => 'required|confirmed|min:6'
        ]);
        
        $admin_name = $request->input(Constants::USER_NAME);
        $admin_email = $request->input(Constants::USER_EMAIL);
        $admin_password = $request->input(Constants::USER_PASSWORD); 
        $admin_role = Constants::ROLE_ADMIN; 

        // Admin store 
        try{
            User::create([
                'name'=>$admin_name,
                'email'=> $admin_email,
                'password'=>bcrypt($admin_password),
                'role'=> $admin_role 
            ]);

        }catch(Exception $e){
            return redirect()->back()->with('error',$e->getMessage());
        }

        return redirect()->back()->with('success','Admin saved successfully!'); 
    }

    // public function Analytics(Request $request)
    // {
    //         DB::statement("SET sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");
    //        $rawCameraStats = DB::table('player_stats')
    //             ->select(
    //                 'camera_type',
    //                 'hand_type',
    //                 'player_name',
    //                 'player_id',
    //                 'media_id', // ✅ add this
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
    //                                 'player_id' => $item->player_id ?? null, // 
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

    //             $players = $group->groupBy('player_name')->map(function ($items) {
    //                 $uniqueMediaIds = $items->pluck('media_id')->unique()->count();

    //                 return [
    //                     'player_id' => $items->first()->player_id ?? null,
    //                     'count' => (int) $items->sum('player_count'),
    //                     'media_types' => (int) $uniqueMediaIds,
    //                 ];
    //             });

    //             // $players = $group->groupBy('player_name')->map(function ($items) {
    //             //     return [
    //             //         'player_id' => $items->first()->player_id ?? null,
    //             //         'count' => (int) $items->sum('player_count'),
    //             //         'media_types' => (int) $items->sum('media_types'),
    //             //     ];
    //             // });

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
    //     return view('analytics.index', compact('finalStats'));
    // }

    public function Analytics(Request $request)
    {
        $cameraQuery = DB::table('player_stats')
            ->select('camera_type', 'hand_type', 'player_name', 'player_id', 'media_id')
            ->where('type', 'camera')
            ->whereNotNull('camera_type');

        $filterQuery = DB::table('player_stats')
            ->select('filter', DB::raw('COUNT(*) as filter_count'))
            ->where('type', 'filter')
            ->whereNotNull('filter')
            ->where('filter', '!=', '');

        if ($request->filled('dateRange')) {
            [$startRaw, $endRaw] = explode('to', $request->dateRange);
            $start = Carbon::parse(trim($startRaw))->startOfDay();
            $end   = Carbon::parse(trim($endRaw))->endOfDay();
            // apply date range
            $cameraQuery->whereBetween('created_at', [$start, $end]);
            $filterQuery->whereBetween('created_at', [$start, $end]);
        }

        $rawStats = $cameraQuery->get();

        // Fetch raw rows (no GROUP BY)
        // $rawStats = DB::table('player_stats')
        //     ->select('camera_type', 'hand_type', 'player_name', 'player_id', 'media_id')
        //     ->where('type', 'camera')
        //     ->whereNotNull('camera_type')
        //     ->get();

        // Group by camera_type first
        $cameraStats = $rawStats->groupBy('camera_type')->map(function ($group, $cameraType) {
            if ($cameraType === 'selfie') {
                // For selfie, group by hand_type then by player
                $handGroups = $group->groupBy('hand_type')->map(function ($handGroup) {
                    // players grouped by player_id inside this hand
                    $players = $handGroup->groupBy('player_id')->map(function ($items) {
                        return [
                            'player_id'   => $items->first()->player_id,
                            'count'       => $items->count(), // number of rows (media occurrences)
                            'media_types' => $items->pluck('media_id')->unique()->count(), // unique media ids
                        ];
                    });

                    // convert players keyed by player_id to keyed by player_name (if you prefer names as keys)
                    $playersByName = $handGroup->groupBy('player_id')->mapWithKeys(function ($items, $playerId) {
                        $playerName = $items->first()->player_name ?? (string)$playerId;
                        return [
                            $playerName => [
                                'player_id' => $playerId,
                                'count' => $items->count(),
                                'media_types' => $items->pluck('media_id')->unique()->count(),
                            ]
                        ];
                    });

                    return [
                        'players' => $playersByName,
                        'total_count' => $handGroup->count(),
                    ];
                });

                return [
                    'total_count' => $group->count(),
                    'left'  => $handGroups->get('left', ['players' => (object)[], 'total_count' => 0]),
                    'right' => $handGroups->get('right', ['players' => (object)[], 'total_count' => 0]),
                ];
            }

            // For portrait and other camera types: no hand grouping — group by player_id
            $players = $group->groupBy('player_id')->mapWithKeys(function ($items, $playerId) {
                $playerName = $items->first()->player_name ?? (string)$playerId;
                return [
                    $playerName => [
                        'player_id' => $playerId,
                        'count' => $items->count(),
                        'media_types' => $items->pluck('media_id')->unique()->count(),
                    ],
                ];
            });

            return [
                'total_count' => $group->count(),
                'players' => $players,
            ];
        });

        // FILTER STATS (unchanged from yours)
        // $rawFilterStats = DB::table('player_stats')
        //     ->select('filter', DB::raw('COUNT(*) as filter_count'))
        //     ->where('type', 'filter')
        //     ->whereNotNull('filter')
        //     ->where('filter', '!=', '')
        //     ->groupBy('filter')
        //     ->get();

        $rawFilterStats = $filterQuery->groupBy('filter')->get();

        $filterStats = [
            'total_count' => (int) $rawFilterStats->sum('filter_count'),
            'filters' => $rawFilterStats->mapWithKeys(fn($item) => [$item->filter => (int) $item->filter_count]),
        ];

        $finalStats = [
            'camera' => $cameraStats,
            'filter' => $filterStats,
        ];

        return view('analytics.index', compact('finalStats'));
    }

    public function combinationData($player_id, $type, Request $request)
    {
        // return $request->all();
        $query = PlayerMediaCount::where('player_id', $player_id)
            ->where('type', $type);

        // DATE RANGE FILTER
        if ($request->filled('dateRange')) {
            [$startRaw, $endRaw] = explode('to', $request->dateRange);

            try {
                $startDate = Carbon::parse(trim($startRaw))->startOfDay();
                $endDate   = Carbon::parse(trim($endRaw))->endOfDay();

                $query->whereBetween('created_at', [$startDate, $endDate]);
            } catch (\Exception $e) {
                return response()->json([
                    'error' => 'Invalid dateRange format. Use: YYYY-MM-DDtoYYYY-MM-DD'
                ], 422);
            }
        }

        $record = $query->get(['media_id', 'count']);

        // $record = PlayerMediaCount::where('player_id', $player_id)
        //         ->where('type', $type)
        //         ->get(['media_id', 'count']);

        if ($record->isEmpty()) {
            return response()->json([]);  
        }
        $mediaIds = $record->pluck('media_id')->toArray();

        $media = Media::with('players')->whereIn('id', $mediaIds)->get();

        $data = [];
        foreach ($media as $mediaItem) {
            $mediaCount = $record->where('media_id', $mediaItem->id)->count();
            // $count = $mediaCount ? $mediaCount->count : 0;
            $count = $mediaCount ?? 0;

            $playerNames = $mediaItem->players->pluck('name')->toArray();
            $players = implode(', ', $playerNames);

            $data[] = [
                'media_name' => $mediaItem->name,
                'count' => $count,
                'players' => $players,
            ];
        }
        return response()->json($data);
    }

    private function buildAnalyticsData($request)
    {
        Log::info("Full request data: " . json_encode($request->all()));
        $cameraQuery = DB::table('player_stats')
            ->select('camera_type', 'hand_type', 'player_name', 'player_id', 'media_id')
            ->where('type', 'camera')
            ->whereNotNull('camera_type');

        $filterQuery = DB::table('player_stats')
            ->select('filter', DB::raw('COUNT(*) as filter_count'))
            ->where('type', 'filter')
            ->whereNotNull('filter')
            ->where('filter', '!=', '');

        if ($request->filled('dateRange')) {
            [$startRaw, $endRaw] = explode('to', $request->dateRange);
            $start = Carbon::parse(trim($startRaw))->startOfDay();
            $end   = Carbon::parse(trim($endRaw))->endOfDay();
            // apply date range
            $cameraQuery->whereBetween('created_at', [$start, $end]);
            $filterQuery->whereBetween('created_at', [$start, $end]);
        }

        $rawStats = $cameraQuery->get();

        // CAMERA STATS
        // $rawStats = DB::table('player_stats')
        //     ->select('camera_type', 'hand_type', 'player_name', 'player_id', 'media_id')
        //     ->where('type', 'camera')
        //     ->whereNotNull('camera_type')
        //     ->get();

        $cameraStats = $rawStats->groupBy('camera_type')->map(function ($group, $cameraType) {
            if ($cameraType === 'selfie') {
                $handGroups = $group->groupBy('hand_type')->map(function ($handGroup) {
                    $playersByName = $handGroup->groupBy('player_id')->mapWithKeys(function ($items, $playerId) {
                        $playerName = $items->first()->player_name ?? (string)$playerId;
                        return [
                            $playerName => [
                                'player_id' => $playerId,
                                'count' => $items->count(),
                                'media_types' => $items->pluck('media_id')->unique()->count(),
                            ],
                        ];
                    });

                    return [
                        'players' => $playersByName,
                        'total_count' => $handGroup->count(),
                    ];
                });

                return [
                    'total_count' => $group->count(),
                    'left'  => $handGroups->get('left', ['players' => (object)[], 'total_count' => 0]),
                    'right' => $handGroups->get('right', ['players' => (object)[], 'total_count' => 0]),
                ];
            }

            $players = $group->groupBy('player_id')->mapWithKeys(function ($items, $playerId) {
                $playerName = $items->first()->player_name ?? (string)$playerId;
                return [
                    $playerName => [
                        'player_id' => $playerId,
                        'count' => $items->count(),
                        'media_types' => $items->pluck('media_id')->unique()->count(),
                    ],
                ];
            });

            return [
                'total_count' => $group->count(),
                'players' => $players,
            ];
        });

        // FILTER STATS
        // $rawFilterStats = DB::table('player_stats')
        //     ->select('filter', DB::raw('COUNT(*) as filter_count'))
        //     ->where('type', 'filter')
        //     ->whereNotNull('filter')
        //     ->where('filter', '!=', '')
        //     ->groupBy('filter')
        //     ->get();
        $rawFilterStats = $filterQuery->groupBy('filter')->get();

        $filterStats = [
            'total_count' => (int) $rawFilterStats->sum('filter_count'),
            'filters' => $rawFilterStats->mapWithKeys(fn($item) => [$item->filter => (int) $item->filter_count]),
        ];

        // Final combined data
        return [
            'camera' => $cameraStats,
            'filter' => $filterStats,
        ];
    }

    public function export(Request $request)
    {
        $finalStats = $this->buildAnalyticsData($request);
        $data = $finalStats;
        $name = date('Y-m-d_H-i-s').'_stats_export.xlsx';
        return Excel::download(new StatsExport($data), $name);
    }
}