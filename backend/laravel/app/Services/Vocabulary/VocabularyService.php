<?php

namespace App\Services\Vocabulary;

use App\DataTransferObjects\Vocabulary\VocabularySearchResultData;
use App\Enums\ChapterProcessingStatusEnum;
use App\Helpers\Language\LanguageConfig;
use App\Models\Book;
use App\Models\User;
use App\Queries\VocabularySearchQuery;
use Illuminate\Support\Collection;

class VocabularyService
{
    public function getBooks(User $user, LanguageConfig $language): Collection
    {
        return Book::query()
            ->select(['id', 'name'])
            ->where('user_id', $user->id)
            ->where('language', $language->name)
            ->with('chapters', function ($query) {
                $query->select(['id', 'name', 'book_id']);
                $query->where('processing_status', ChapterProcessingStatusEnum::PROCESSED->value);
            })
            ->get();
    }

    public function searchVocabulary(
        User $user,
        LanguageConfig $language,
        ?string $text,
        ?int $bookId,
        ?int $chapterId,
        ?int $stage,
        ?string $phrases,
        ?string $orderBy,
        ?string $translation,
        int $page,
        int $itemsPerPage
    ): VocabularySearchResultData {
        $search = (new VocabularySearchQuery())->retrieve(
            $user,
            $language,
            $text,
            $bookId,
            $chapterId,
            $stage,
            $phrases,
            $orderBy,
            $translation
        );

        $wordCount = $search->count();
        $pageCount = ceil($wordCount / $itemsPerPage);
        $words = $search->skip(($page - 1) * $itemsPerPage)->take($itemsPerPage)->get();

        return new VocabularySearchResultData(
            wordCount: $wordCount,
            words: $words,
            pageCount: $pageCount,
            currentPage: $page,
            languageSpaces: $language->hasSpaces(),
        );
    }
}
