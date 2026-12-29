import type { Stage } from '@lctypes/InteractiveText/Stage'

// Search result row: EncounteredWord or Phrase merged for vocab search result
export type VocabularySearchItem = {
    id: number
    type: 'word' | 'phrase'
    word: string
    reading: null | string
    stage: Stage
    translation: null | string
}
