<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use Illuminate\Validation\Rule;

class ListUsersRequest extends ListRequest
{
    protected $redirectRoute = 'users.index';

    protected function filters(): array
    {
        return [
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ];
    }
}
