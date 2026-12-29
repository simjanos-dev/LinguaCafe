<script setup lang="ts">
import FontTypeService from '@services/fonts/FontTypeService'
import { h, onMounted, ref, useTemplateRef } from 'vue'
import { getPaginationRowModel } from '@tanstack/vue-table'
import TableSortHeader from '@components/custom/tables/TableSortHeader.vue'

import type { TableColumn } from '@nuxt/ui'
import type { PaginationState, SortingState } from '@tanstack/vue-table'
import type { FontType } from '@lctypes/fonts/FontType'

const fontTypeService = new FontTypeService()

const fontPopup = ref<boolean>(false)
const editedFont = ref<null | FontType>(null)

const deletePopup = ref<boolean>(false)
const fontToDelete = ref<null | FontType>(null)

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

const openUploadPopup = () => {
    editedFont.value = null
    fontPopup.value = true
}

const openEditPopup = (font: FontType) => {
    editedFont.value = font
    fontPopup.value = true
}

const openDeletePopup = (font: FontType) => {
    fontToDelete.value = font
    deletePopup.value = true
}

onMounted(() => {
    loadFonts()
})
</script>

<template>
    <div class="h-full min-h-96 pt-4" data-fill-height>
        <FontPopup v-model="fontPopup" :font="editedFont" @saved="loadFonts()" />
        <DeleteFontPopup v-model="deletePopup" :font="fontToDelete" @deleted="loadFonts()" />

        <div class="w-full max-h-full flex flex-col bg-elevated/50 rounded-lg p-4">
            <div class="w-full flex justify-end">
                <UButton
                    size="md"
                    color="primary"
                    icon="i-lucide-upload"
                    :disabled="loading"
                    @click="openUploadPopup()"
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
                <template #name-cell="{ row }">
                    <div class="flex items-center gap-2">
                        {{ row.original.name }}
                        <UTooltip
                            v-if="row.original.default"
                            text="System default"
                            :content="{ side: 'top' }"
                        >
                            <span class="flex" role="img" aria-label="System default">
                                <UIcon name="i-lucide-lock-keyhole" class="size-5 text-amber-500" />
                            </span>
                        </UTooltip>
                    </div>
                </template>

                <!-- Actions -->
                <template #actions-cell="{ row }">
                    <UButton
                        :icon="row.original.default ? 'i-lucide-eye' : 'i-lucide-pen'"
                        size="md"
                        color="primary"
                        variant="ghost"
                        :aria-label="row.original.default ? 'View font' : 'Edit font'"
                        :disabled="loading"
                        @click="openEditPopup(row.original)"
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
                        @click="openDeletePopup(row.original)"
                    />
                </template>
            </UTable>

            <TablePagination class="mt-4" :table="table?.tableApi" />
        </div>
    </div>
</template>
