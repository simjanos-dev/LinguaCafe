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
