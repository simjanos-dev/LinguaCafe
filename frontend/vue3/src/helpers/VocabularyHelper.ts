import Store from '@store/Store'

import type { VocabularySearchItem } from '@lctypes/vocabulary/VocabularySearchItem'

export function vocabularyItemToText(item: VocabularySearchItem): string {
    if (item.type === 'word') {
        return item.word
    }

    const wordSeparator = Store.language?.wordsSeparatedBySpaces ? ' ' : ''

    return JSON.parse(item.word).join(wordSeparator)
}
