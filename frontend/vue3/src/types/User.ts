import type { Language } from '@lctypes/Language'

export type User = {
    id: number
    uuid: string
    name: string
    email: string
    is_admin: boolean
    password_changed: boolean
    selected_language: Language
    created_at: string
}
