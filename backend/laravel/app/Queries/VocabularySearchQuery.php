<?php

namespace App\Queries;

use App\Helpers\Language\LanguageConfig;
use App\Models\Chapter;
use App\Models\EncounteredWord;
use App\Models\Phrase;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class VocabularySearchQuery
{
    // TODO: rewrite using proper eloquent functions
    public function retrieve(
        User $user,
        LanguageConfig $language,
        ?string $text,
        ?int $bookId,
        ?int $chapterId,
        ?int $stage,
        ?string $phrases,
        ?string $orderBy,
        ?string $translation
    ): Builder
    {
        $wordsToSkip = config('linguacafe.words_to_skip');

        // get words and phrases
        // from filtered chapters
        $filteredChapters = Chapter::where('user_id', $user->id)->where('language', $language->name);
        $filteredWords = [];
        $filteredPhraseIds = [];
        if (!is_null($bookId)) {
            $filteredChapters = $filteredChapters->where('book_id', $bookId);
        }

        if (!is_null($chapterId)) {
            $filteredChapters = $filteredChapters->where('id', $chapterId);
        }

        $filteredChapters = $filteredChapters->get();

        if (!is_null($bookId)) {
            foreach ($filteredChapters as $filteredChapter) {
                $chapter = Chapter::where('user_id', $user->id)
                    ->where('id', $filteredChapter->id)
                    ->first();

                // add filtered phrase ids
                $filteredChapterWords = $chapter->getProcessedText();

                foreach ($filteredChapterWords as $filteredChapterWord) {
                    $filteredChapterWord->phrase_ids = $filteredChapterWord->phrase_ids;
                    foreach ($filteredChapterWord->phrase_ids as $phraseId) {
                        if (!in_array($phraseId, $filteredPhraseIds, true)) {
                            array_push($filteredPhraseIds, $phraseId);
                        }
                    }
                }

                // add filtered words
                $filteredChapterUniqueWords = json_decode($filteredChapter->unique_words);
                foreach ($filteredChapterUniqueWords as $filteredChapterUniqueWord) {
                    if (!in_array($filteredChapterUniqueWord, $filteredWords, true)) {
                        array_push($filteredWords, $filteredChapterUniqueWord);
                    }
                }
            }
        }

        // search for words and apply filters
        $wordSearch = EncounteredWord::select('id', 'lemma', 'word', 'word AS words_searchable', 'reading', 'lemma_reading', 'stage', 'translation', 'read_count', 'lookup_count', 'added_to_srs', DB::raw("'word' AS type"))->where('user_id', $user->id)
            ->where('language', $language->name)
            ->whereNotIn('word', $wordsToSkip);

        if (!is_null($text)) {
            $wordSearch = $wordSearch->where(function ($query) use ($text) {
                $query->orWhere('word', 'like', '%' . $text . '%')
                    ->orWhere('reading', 'like', '%' . $text . '%');
            });
        }

        if (!is_null($bookId)) {
            $wordSearch->whereIn('word', $filteredWords);
        }

        if (!is_null($stage)) {
            $wordSearch = $wordSearch->where('stage', $stage);
        }

        if ($translation == 'not empty') {
            $wordSearch = $wordSearch->where('translation', '<>', '');
        }

        // search for phrases and apply filters
        $phraseSearch = Phrase::select('id', DB::raw("'' AS lemma"), 'words as word', 'words_searchable', 'reading', DB::raw("'' AS lemma_reading"), 'stage', 'translation', DB::raw('-1 AS read_count'), DB::raw('-1 AS lookup_count'), 'added_to_srs', DB::raw("'phrase' AS type"))
            ->where('user_id', $user->id)
            ->where('language', $language->name);

        if (!is_null($text)) {
            $phraseSearch = $phraseSearch->where(function ($query) use ($text) {
                $query->orWhere('words_searchable', 'like', '%' . $text . '%')
                    ->orWhere('reading', 'like', '%' . $text . '%');
            });
        }

        if (!is_null($bookId)) {
            $phraseSearch->whereIn('id', $filteredPhraseIds);
        }

        if (!is_null($stage)) {
            $phraseSearch = $phraseSearch->where('stage', $stage);
        }

        if ($translation == 'not empty') {
            $phraseSearch = $phraseSearch->where('translation', '<>', '');
        }

        if ($phrases == 'only words') {
            $search = $wordSearch;
        } elseif ($phrases == 'only phrases') {
            $search = $phraseSearch;
        } else {
            $search = $wordSearch->union($phraseSearch);
        }

        if ($orderBy == 'words') {
            $search = $search->orderBy('words_searchable');
        }

        if ($orderBy == '-words') {
            $search = $search->orderBy('words_searchable', 'desc');
        }

        if ($orderBy == 'reading' && $language->hasReading) {
            $search = $search->orderBy('reading');
        }

        if ($orderBy == '-reading' && $language->hasReading) {
            $search = $search->orderBy('reading', 'desc');
        }

        if ($orderBy == 'stage') {
            $search = $search->orderBy('stage');
        }

        if ($orderBy == '-stage') {
            $search = $search->orderBy('stage', 'desc');
        }

        $search = $search->orderBy('id')->orderBy('type');

        return $search;
    }
}
