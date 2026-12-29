<script setup lang="ts">
import { computed, watch } from 'vue'

const props = defineProps<{
    total: number
    loading: boolean
}>()

const page = defineModel<number>('page', { required: true })
const itemsPerPage = defineModel<number>('itemsPerPage', { required: true })

const ensureValidPage = () => {
    const lastPage = Math.max(1, Math.ceil(props.total / itemsPerPage.value))

    if (page.value > lastPage) {
        page.value = lastPage
    }
}

watch(() => props.total, ensureValidPage)

const rangeText = computed(() => {
    const previousItems = (page.value - 1) * itemsPerPage.value
    const firstItem = Math.min(previousItems + 1, props.total)
    const lastItem = Math.min(previousItems + itemsPerPage.value, props.total)

    return `${firstItem}-${lastItem} of ${props.total}`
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
                :disabled="loading"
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
                :disabled="loading"
                :ui="{ list: 'gap-3', first: 'hidden', item: 'hidden', last: 'hidden' }"
            />
        </div>
    </div>
</template>
