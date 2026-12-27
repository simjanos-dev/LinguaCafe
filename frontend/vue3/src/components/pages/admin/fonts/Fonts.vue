<script setup lang="ts">
import FontTypeService from '@services/fonts/FontTypeService'
import { computed, onMounted, ref, watch } from 'vue'

import type { TableColumn } from '@nuxt/ui'
import type { FontType } from '@lctypes/fonts/FontType'

const fontTypeService = new FontTypeService()

// table
const search = ref<string>('')
const loading = ref<boolean>(false)
const fonts = ref<null | FontType[]>(null)

const columns: TableColumn<FontType>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
    },
    {
        id: 'actions',
        header: 'Actions',
        meta: {
            class: {
                th: 'w-px',
            },
        },
    },
]

// pagination
const itemsPerPage = ref<number>(10)
const page = ref<number>(1)

const filteredFonts = computed(() => {
    const term = search.value.trim().toLowerCase()

    return (fonts.value ?? []).filter(font => font.name.toLowerCase().includes(term))
})

const paginatedFonts = computed(() => {
    const start = (page.value - 1) * itemsPerPage.value

    return filteredFonts.value.slice(start, start + itemsPerPage.value)
})

watch(search, () => {
    page.value = 1
})

const loadFonts = async () => {
    loading.value = true
    let response = await fontTypeService.getFontTypes()
    loading.value = false

    if (response.ok && response.data) {
        fonts.value = response.data
    }
}

onMounted(() => {
    loadFonts()
})
</script>

<template>
    <div class="h-full min-h-96 pt-4" data-fill-height>
        <div class="w-full max-h-full flex flex-col bg-elevated/50 rounded-lg p-4">
            <div class="w-full flex justify-end">
                <UButton size="md" color="primary" icon="i-lucide-upload" :disabled="loading"
                    >Upload font</UButton
                >
            </div>
            <div class="w-full">
                <UInput
                    v-model="search"
                    class="w-full my-4"
                    variant="subtle"
                    placeholder="Search..."
                    icon="i-lucide-search"
                />
            </div>
            <UTable
                class="mt-4"
                sticky
                :data="paginatedFonts"
                :columns="columns"
                :loading="loading"
            >
                <!-- Actions -->
                <template #actions-cell="{ row }">
                    <UButton
                        icon="i-lucide-pen"
                        size="md"
                        color="primary"
                        variant="ghost"
                        aria-label="Edit font"
                        :disabled="loading"
                    />

                    <UButton
                        v-if="!row.original.default"
                        class="ml-1"
                        icon="i-lucide-trash-2"
                        size="md"
                        color="error"
                        variant="ghost"
                        aria-label="Delete font"
                        :disabled="loading"
                    />
                </template>
            </UTable>

            <TablePagination
                v-model:page="page"
                v-model:items-per-page="itemsPerPage"
                class="mt-4"
                :total="filteredFonts.length"
            />
        </div>
    </div>
</template>
