<?php

namespace App\Services;

use App\Models\Media;
use App\Models\PlayerMediaCount;
use App\Models\PlayerStat;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StatService
{
    public function store(array $payload): array
    {
        $validator = Validator::make($payload, [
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
            'player_id' => 'nullable|integer',
            'player_name' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            Log::warning('Stat validation failed.', [
                'errors' => $validator->errors(),
                'payload' => $payload,
            ]);
            throw new ValidationException($validator);
            // return [
            //     'status' => false,
            //     'message' => 'Validation error',
            //     'errors' => $validator->errors(),
            //     'code' => 422,
            // ];
        }

        $validated = $validator->validated();
        $type = ($payload['filter_mode'] ?? null) == 'true' ? 'filter' : 'camera';
        $timestamp = now();

        if (!empty($validated['media_id']) && $type === 'camera') {
            $media = Media::with('players')->where('id', $validated['media_id'])->first();
            $players = $media ? $media->players->map(function ($player) {
                return [
                    'id' => $player->id,
                    'name' => $player->name,
                    'meta_position' => $player->pivot->position ?? null,
                ];
            })->toArray() : [];

            $cameraType = $validated['camera_type'] ?? $media?->camera_type ?? null;
            $handType = $validated['hand_type'] ?? $media?->hand_type ?? null;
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

                $stats = PlayerStat::create([
                    'type' => $type,
                    'camera_type' => $validated['camera_type'] ?? null,
                    'hand_type' => $validated['hand_type'] ?? null,
                    'team_id' => $validated['team_id'] ?? null,
                    'team_name' => $validated['team_name'] ?? null,
                    'media_id' => $validated['media_id'] ?? null,
                    'background_id' => $validated['background_id'] ?? null,
                    'player_id' => $player['id'],
                    'player_name' => $player['name'],
                    'position' => $position,
                    'filter' => $validated['filter_name'] ?? null,
                    'is_kiosk_mode' => (bool) ($validated['is_kiosk_mode'] ?? false),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);

                $cameraSelfieType = ($validated['camera_type'] ?? null) === 'selfie'
                    ? ($validated['hand_type'] ?? null)
                    : ($validated['camera_type'] ?? null);

                if ($stats) {
                    PlayerMediaCount::create([
                        'player_id' => $player['id'],
                        'media_id' => $validated['media_id'],
                        'count' => 1,
                        'type' => $cameraSelfieType,
                        'position' => $position,
                        'is_kiosk_mode' => (bool) ($validated['is_kiosk_mode'] ?? false),
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                }
            }

            return [
                'status' => true,
                'message' => 'Stat recorded successfully',
                'code' => 201,
            ];
        }

        PlayerStat::create([
            'type' => $type,
            'camera_type' => $validated['camera_type'] ?? null,
            'hand_type' => $validated['hand_type'] ?? null,
            'team_id' => $validated['team_id'] ?? null,
            'team_name' => $validated['team_name'] ?? null,
            'media_id' => $validated['media_id'] ?? null,
            'background_id' => $validated['background_id'] ?? null,
            'player_id' => $validated['player_id'] ?? null,
            'player_name' => $validated['player_name'] ?? null,
            'position' => $validated['position'] ?? null,
            'filter' => $validated['filter_name'] ?? null,
            'is_kiosk_mode' => (bool) ($validated['is_kiosk_mode'] ?? false),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        return [
            'status' => true,
            'message' => 'Stat recorded successfully',
            'code' => 201,
        ];
    }
}
