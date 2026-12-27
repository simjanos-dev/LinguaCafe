<script setup lang="ts">
import FontTypeService from '@services/fonts/FontTypeService'
import { h, onMounted, ref, useTemplateRef } from 'vue'
import { getPaginationRowModel } from '@tanstack/vue-table'
import TableSortHeader from '@components/custom/tables/TableSortHeader.vue'

import type { TableColumn } from '@nuxt/ui'
import type { PaginationState, SortingState } from '@tanstack/vue-table'
import type { FontType } from '@lctypes/fonts/FontType'

const fontTypeService = new FontTypeService()

// table
const search = ref<string>('')
const loading = ref<boolean>(false)
const fonts = ref<null | FontType[]>(null)

const columns: TableColumn<FontType>[] = [
    {
        accessorKey: 'name',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Name' }),
        sortingFn: 'alphanumeric',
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

const table = useTemplateRef('table')
const sorting = ref<SortingState>([])

// pagination
const pagination = ref<PaginationState>({ pageIndex: 0, pageSize: 10 })
const paginationOptions = {
    getPaginationRowModel: getPaginationRowModel(),
    autoResetPageIndex: false,
}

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
                ref="table"
                v-model:global-filter="search"
                v-model:sorting="sorting"
                v-model:pagination="pagination"
                class="mt-4"
                sticky
                :data="fonts ?? []"
                :columns="columns"
                :loading="loading"
                :pagination-options="paginationOptions"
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

            <TablePagination class="mt-4" :table="table?.tableApi" />
        </div>
    </div>
</template>
