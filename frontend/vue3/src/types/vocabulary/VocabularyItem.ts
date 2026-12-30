import type { Stage } from '@lctypes/InteractiveText/Stage'

// EncounteredWord or Phrase, only words have lemma
export type VocabularyItem = {
    id: number
    stage: Stage
    reading: string
    translation: string
    lemma?: string
    lemma_reading?: string
    lookup_count: number
    added_to_srs: null | string
    next_review: null | string
}

export type VocabularyItemUpdatePayload = {
    stage?: Stage
    reading?: string
    translation?: string
    lemma?: string
    lemma_reading?: string
}
