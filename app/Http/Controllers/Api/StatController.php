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

    public function store(Request $request)
    {
        // Log::info('StatController@store called with payload: ' . json_encode($request->all()));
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
            'position' => 'nullable|integer',
            'is_kiosk_mode' => 'nullable|boolean',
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
                        'name' => $player->name,
                        'meta_position' => $player->pivot->position ?? null,
                    ];
                })->toArray() : [];

                $cameraType = $request->camera_type ?? $media?->camera_type ?? null;
                $handType = $request->hand_type ?? $media?->hand_type ?? null;
                $positionOverride = null;
                if ($cameraType === 'selfie' && $handType) {
                    $positionOverride = $handType === 'left' ? 6 : ($handType === 'right' ? 5 : null);
                }

                foreach ($players as $player) {
                    $metaPosition = $player['meta_position'] ?? null;
                    $position = $positionOverride;
                    if ($position === null && $metaPosition !== null) {
                        $position = $metaPosition + 1;
                    }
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
                        'position' => $position,
                        'filter' => $request->filter_name ?? null,
                        'is_kiosk_mode' => (bool) ($request->is_kiosk_mode ?? false),
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];

                    $stats = PlayerStat::create($data);

                    $camera_selfie_type = $request->camera_type === 'selfie' ? $request->hand_type : $request->camera_type;
                    if ($stats) {
                        // $record = PlayerMediaCount::where('player_id', $player['id'])
                        //     ->where('media_id', $request->media_id)->where('type', $camera_selfie_type)
                        //     ->first();
                            PlayerMediaCount::create([
                                'player_id' => $player['id'],
                                'media_id' => $request->media_id,
                                'count' => 1,
                                'type' => $camera_selfie_type, // use hand_type for selfie, else camera_type, its different from above type both are different used fro difference purposes
                                'position' => $position,
                                'is_kiosk_mode' => (bool) ($request->is_kiosk_mode ?? false),
                                'created_at' => $timestamp,
                                'updated_at' => $timestamp,
                            ]);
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
                    'position' => $request->position ?? null,
                    'filter' => $request->filter_name ?? null,
                    'is_kiosk_mode' => (bool) ($request->is_kiosk_mode ?? false),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
                $stats = PlayerStat::create($data);
            }

            return response()->json(['message' => 'Stat recorded successfully'], 201);
        } catch (\Exception $e) {
            Log::error('Error recording stat: ' . $e->getMessage());
            return response()->json(['message' => 'Error recording stat', 'error' => $e->getMessage()], 500);
        }
    }
}
