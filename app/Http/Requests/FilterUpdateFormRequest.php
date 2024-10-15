<?php

namespace App\Http\Requests;

use App\Rules\DeeparFile;
use Illuminate\Foundation\Http\FormRequest;

class FilterUpdateFormRequest extends FormRequest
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
            'deepar_file' => ['nullable', 'file', new DeeparFile],
            'active' => 'boolean',
            'thumbnail' => 'mimes:png,jpg,jpeg,gif',
            'background_thumbnail' => 'mimes:png,jpg,jpeg,gif'
        ];
    }
}
