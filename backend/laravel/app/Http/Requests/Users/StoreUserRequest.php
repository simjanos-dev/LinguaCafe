<?php

namespace App\Http\Requests\Users;

use App\Rules\PasswordByteLimit;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                'min:4',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
            ],
            'isAdmin' => [
                'required',
                'boolean',
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                'min:8',
                new PasswordByteLimit(),
            ],
            // TODO: password_confirmation -> passwordConfirmation
            'password_confirmation' => [
                'required',
                'string',
            ],
        ];
    }
}
