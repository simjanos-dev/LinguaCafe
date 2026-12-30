import * as zod from 'zod'

const password = zod
    .string('Password is required')
    .refine(value => Array.from(value).length >= 8, 'Password must be at least 8 characters.')

const fitsByteLimit = (value: string) => new TextEncoder().encode(value).length <= 72
const tooLong = 'Password must be at most 72 bytes. Some characters use more than one byte.'

export const newPasswordSchema = password.refine(fitsByteLimit, tooLong)

// Existing passwords were limited to 32 characters regardless of byte length.
export const loginPasswordSchema = password.refine(
    value => fitsByteLimit(value) || Array.from(value).length <= 32,
    tooLong
)
