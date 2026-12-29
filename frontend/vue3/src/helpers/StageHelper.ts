import type { Stage } from '@lctypes/InteractiveText/Stage'

export function stageToText(stage: Stage): string {
    if (stage === 2) {
        return 'New'
    }

    if (stage === 1) {
        return 'Ignored'
    }

    if (stage === 0) {
        return 'Learned'
    }

    return String(stage * -1)
}
