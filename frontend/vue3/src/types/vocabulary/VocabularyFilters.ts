import type { Stage } from '@lctypes/InteractiveText/Stage'

export type VocabularyFilters = {
    text: null | string
    book: null | number
    chapter: null | number
    stage: null | Stage
    definitions: null | true
    type: null | 'words' | 'phrases'
    orderBy: null | 'words' | '-words' | 'reading' | '-reading' | 'stage' | '-stage'
}
