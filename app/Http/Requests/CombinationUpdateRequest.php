<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CombinationUpdateRequest extends FormRequest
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
            'combination_name' => 'required',
            'players' => 'required|array',
            'asset' => 'nullable|file',
            'team_id' => 'nullable|exists:teams,id',
            'capture_second' => 'nullable|numeric',
            'hand_type' => 'nullable|in:left,right',
        ];
    }
}
