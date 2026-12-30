import type { Stage } from '@lctypes/InteractiveText/Stage'

// Search result row: EncounteredWord or Phrase merged for vocab search result
export type VocabularySearchItem = {
    id: number
    type: 'word' | 'phrase'
    lemma: null | string
    word: string
    lemma_reading: null | string
    reading: null | string
    stage: Stage
    translation: null | string
    added_to_srs: null | string
    read_count: number
    lookup_count: number
}
