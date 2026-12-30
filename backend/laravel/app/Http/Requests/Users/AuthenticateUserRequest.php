<?php

namespace App\Http\Requests\Users;

use App\Rules\PasswordByteLimit;
use Illuminate\Foundation\Http\FormRequest;

class AuthenticateUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'email' => [
                'required',
                'email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                new PasswordByteLimit(allowLegacy: true),
            ],
        ];
    }
}
