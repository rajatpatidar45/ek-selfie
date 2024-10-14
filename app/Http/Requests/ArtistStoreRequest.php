<?php

namespace App\Http\Requests;

use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;

class ArtistStoreRequest extends FormRequest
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
            'thumbnail' => 'file|mimes:png,jpg,jped,webp,gif',
            'is_active' => 'boolean',
            'team_id' => 'nullable|exists:teams,id',
            'background_thumbnail' => 'file|mimes:png,jpg,jped,webp,gif',
            'tshirt_thumbnail' => 'file|mimes:png,jpg,jped,webp,gif',
        ];
    }
}
