// Same rule as App\Modules\Blocktext\Support\FreeformStringKeys (PHP) and FreeformHtmlValidator::stringKeys (pagebuilder).
export function extractKeys(html) {
    const keys = []
    const pattern = /\{\{\s*s:([A-Za-z0-9_.\-]+)\s*\}\}/g
    let match
    while ((match = pattern.exec(html || '')) !== null) {
        if (!keys.includes(match[1])) {
            keys.push(match[1])
        }
    }
    return keys
}

export function isLong(value) {
    return typeof value === 'string' && (value.length > 80 || value.includes('\n'))
}
