<?php

namespace App\Http\Requests\Vocabulary;

use Illuminate\Foundation\Http\FormRequest;

class SearchVocabularyRequest extends FormRequest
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
            'type' => [
                'nullable',
                'string',
            ],
            'orderBy' => [
                'nullable',
                'string',
            ],
            'definitions' => [
                'nullable',
                'boolean',
            ],
            'page' => [
                'required',
                'integer',
                'min:1',
            ],
            'itemsPerPage' => [
                'required',
                'integer',
                'min:1',
            ],
        ];
    }
}
