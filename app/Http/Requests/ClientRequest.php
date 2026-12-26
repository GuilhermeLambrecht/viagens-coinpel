<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesClient;
use Illuminate\Foundation\Http\FormRequest;

class ClientRequest extends FormRequest
{
    use ValidatesClient;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->clientRules($this->route('client'));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->clientMessages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->clientAttributes();
    }
}
