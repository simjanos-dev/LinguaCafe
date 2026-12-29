import type { VocabularySearchItem } from '@lctypes/vocabulary/VocabularySearchItem'

export type VocabularySearchResult = {
    words: VocabularySearchItem[]
    wordCount: number
}
