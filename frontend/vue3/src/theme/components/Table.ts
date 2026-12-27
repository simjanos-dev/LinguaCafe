export default {
    slots: {
        separator: 'z-0',
    },
    variants: {
        sticky: {
            true: {
                root: [
                    'isolate',
                    '[&::-webkit-scrollbar]:size-2 [&::-webkit-scrollbar-corner]:bg-transparent [&::-webkit-scrollbar-track]:mt-12',
                    '[&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-(--ui-border-accented)',
                ],
                thead: 'bg-[color-mix(in_srgb,var(--ui-bg-elevated)_50%,var(--ui-bg))] backdrop-blur-none',
            },
        },
    },
}
