<?php

namespace App\Http\Requests\Vocabulary;

use Illuminate\Foundation\Http\FormRequest;

class ExportVocabularyRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'text' => [
                'nullable',
                'string',
            ],
            'book' => [
                'nullable',
                'numeric',
            ],
            'chapter' => [
                'nullable',
                'numeric',
            ],
            'stage' => [
                'nullable',
                'numeric',
            ],
            'phrases' => [
                'nullable',
                'string',
            ],
            'orderBy' => [
                'nullable',
                'string',
            ],
            'translation' => [
                'nullable',
                'string',
            ],
            'fields' => [
                'required',
                'array',
            ],
        ];
    }
}
