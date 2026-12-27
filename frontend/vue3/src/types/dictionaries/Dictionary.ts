import type { Language } from '@lctypes/Language'

export enum DictionaryType {
    Supported = 'supported',
    Custom = 'custom',
    DeepL = 'deepl',
    MyMemory = 'my_memory',
    LibreTranslate = 'libre_translate',
    CustomApi = 'custom_api',
}

export type Dictionary = {
    id: number
    name: string
    type: string
    source_language: Language
    target_language: Language
    database_table_name: null | string
    color: string
    enabled: boolean
    api_host: null | string
    record: null | number
    created_at: string
    updated_at: string
}
