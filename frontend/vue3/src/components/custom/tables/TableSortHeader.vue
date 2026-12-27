<script setup lang="ts">
import { computed } from 'vue'

import type { Column } from '@tanstack/vue-table'

const props = defineProps<{
    column: Column<any>
    label: string
}>()

const sorted = computed(() => props.column.getIsSorted())

const icon = computed(() => {
    if (!sorted.value) {
        return undefined
    }

    return sorted.value === 'asc' ? 'i-lucide-arrow-up' : 'i-lucide-arrow-down'
})

const ariaLabel = computed(() => {
    if (sorted.value === 'desc') {
        return `Clear sorting by ${props.label}`
    }

    return `Sort by ${props.label} ${sorted.value === 'asc' ? 'descending' : 'ascending'}`
})

const changeSorting = () => {
    if (sorted.value === 'desc') {
        props.column.clearSorting()
    } else {
        props.column.toggleSorting(sorted.value === 'asc')
    }
}
</script>

<template>
    <UButton
        class="-mx-2.5"
        color="neutral"
        variant="ghost"
        :label="label"
        :trailing-icon="icon"
        :aria-label="ariaLabel"
        @click="changeSorting"
    />
</template>
