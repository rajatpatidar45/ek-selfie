<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MediaStoreRequest extends FormRequest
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
            // 'overlay_image' => 'required|file|mimes:png,jpg,jpeg,gif',
            'overlay_image' => 'file|mimes:png,jpg,jpeg,gif',
            // 'asset' => 'required|file',
            // 'asset.*.mp4' => 'required',
            // 'asset.*.webm' => 'required',
            // 'asset_ios' => 'required|file',
            // 'team_id' => 'nullable|exists:teams,id',
            'capture_second' => 'required|numeric',
            'camera_type' => 'nullable|in:portrait,selfie',
            'is_active' => 'boolean',
            'hand_type' => "required_if:camera_type,==,selfie"
        ];
    }
}
