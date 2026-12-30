export function formatNumber(amount) {
    const formatter = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'HUF',
        minimumFractionDigits: 0,
    })

    return formatter.format(amount).replace('HUF', '').trim()
}

export function validatePassword(value, { allowLegacy = false } = {}) {
    const length = Array.from(value).length
    if (length < 8) {
        return 'Password must be at least 8 characters.'
    }

    // Only login may accept passwords created under the old 32-character limit.
    if (new TextEncoder().encode(value).length > 72 && !(allowLegacy && length <= 32)) {
        return 'Password must be at most 72 bytes. Some characters use more than one byte.'
    }

    return true
}
