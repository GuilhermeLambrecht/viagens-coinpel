<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class FirstAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->must_change_password;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'password' => ['bail', 'required', 'string', Password::defaults(), 'confirmed', $this->differentFromProvisional(...)],
        ];
    }

    private function differentFromProvisional(string $attribute, string $value, Closure $fail): void
    {
        if (Hash::check($value, $this->user()->password)) {
            $fail('A nova senha deve ser diferente da senha provisória.');
        }
    }
}
