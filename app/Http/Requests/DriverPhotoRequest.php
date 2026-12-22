<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPhoto;
use Illuminate\Foundation\Http\FormRequest;

class DriverPhotoRequest extends FormRequest
{
    use ValidatesPhoto;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['photo' => ['required', ...$this->photoRules()]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->photoMessages();
    }
}
