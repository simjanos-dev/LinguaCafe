<script setup lang="ts" generic="T">
import { computed, watch } from 'vue'

import type { Table } from '@tanstack/vue-table'

const props = defineProps<{
    table: undefined | Table<T>
}>()

const search = computed(() => props.table?.getState().globalFilter)
const sorting = computed(() => props.table?.getState().sorting)
const total = computed(() => props.table?.getFilteredRowModel().rows.length ?? 0)

const page = computed({
    get: () => (props.table?.getState().pagination.pageIndex ?? 0) + 1,
    set: value => props.table?.setPageIndex(value - 1),
})

const itemsPerPage = computed({
    get: () => props.table?.getState().pagination.pageSize ?? 10,
    set: value => props.table?.setPagination({ pageIndex: 0, pageSize: value }),
})

const ensureValidPage = () => {
    const lastPage = Math.max(1, Math.ceil(total.value / itemsPerPage.value))

    if (page.value > lastPage) {
        page.value = lastPage
    }
}

const goToFirstPage = () => {
    page.value = 1
}

watch(total, ensureValidPage)
watch([search, sorting], goToFirstPage)

const rangeText = computed(() => {
    const previousItems = (page.value - 1) * itemsPerPage.value
    const firstItem = Math.min(previousItems + 1, total.value)
    const lastItem = Math.min(previousItems + itemsPerPage.value, total.value)

    return `${firstItem}-${lastItem} of ${total.value}`
})
</script>

<template>
    <div class="w-full flex flex-wrap items-center justify-between gap-4">
        <label class="flex items-center gap-2 text-sm">
            Rows per page
            <USelect
                v-model="itemsPerPage"
                class="w-20"
                variant="subtle"
                aria-label="Rows per page"
                :items="[10, 20, 25, 50, 100]"
            />
        </label>

        <div class="flex items-center gap-4">
            <span class="text-sm">{{ rangeText }}</span>

            <UPagination
                v-model:page="page"
                color="primary"
                variant="subtle"
                :items-per-page="itemsPerPage"
                :total="total"
                :ui="{ list: 'gap-3', first: 'hidden', item: 'hidden', last: 'hidden' }"
            />
        </div>
    </div>
</template>
