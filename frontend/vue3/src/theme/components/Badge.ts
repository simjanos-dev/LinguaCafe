export default {
    variants: {
        variant: {
            clickable: {
                base: [
                    'group cursor-pointer bg-elevated text-default ring ring-inset ring-accented transition-colors',
                    'hover:bg-accented active:bg-accented',
                    'disabled:cursor-not-allowed disabled:opacity-75 disabled:bg-elevated',
                    'outline-inverted/25 focus-visible:outline-3 focus-visible:ring-inverted',
                ],
                trailingIcon: '*:transition-all group-hover:*:stroke-3',
            },
        },
    },
    // sizes would override these in the variant
    compoundVariants: [
        {
            variant: 'clickable',
            class: {
                base: 'rounded-full px-3',
            },
        },
    ],
}
