<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MediaUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'name' => 'required',
            'players' => 'required|array',
            'overlay_image' => 'nullable|file|mimes:png,jpg,jpeg,gif',
            // 'asset' => 'required|array',
            // 'asset.*.mp4' => 'required',
            // 'asset.*.webm' => 'required',
            // 'asset_ios' => 'nullable|file',
            // 'team_id' => 'nullable|exists:teams,id',
            'capture_second' => 'nullable|numeric',
            'camera_type' => 'nullable|in:portrait,selfie',
            'hand_type' => "required_if:camera_type,==,selfie",
            'is_active' => 'boolean',
        ];
    }
}
