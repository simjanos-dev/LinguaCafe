<?php

namespace App\Http\Requests\Users;

use App\Rules\PasswordByteLimit;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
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
     * @return array
     */
    public function rules()
    {
        return [
            'password' => [
                'required',
                'string',
                'confirmed',
                'min:8',
                new PasswordByteLimit(),
            ],
            'password_confirmation' => [
                'required',
                'string',
            ],
        ];
    }
}
