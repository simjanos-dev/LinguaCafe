<script setup lang="ts">
import DictionaryService from '@services/dictionaries/DictionaryService'
import { h, onMounted, ref, useTemplateRef } from 'vue'
import { getPaginationRowModel } from '@tanstack/vue-table'
import TableSortHeader from '@components/custom/tables/TableSortHeader.vue'

import type { TableColumn } from '@nuxt/ui'
import type { PaginationState, SortingState } from '@tanstack/vue-table'
import type { Dictionary } from '@lctypes/dictionaries/Dictionary'
import AddDictionaryPopup from '@components/popups/dictionaries/add/AddDictionaryPopup.vue'
import DeleteDictionaryPopup from '@components/popups/dictionaries/DeleteDictionaryPopup.vue'
import EditDictionaryPopup from '@components/popups/dictionaries/EditDictionaryPopup.vue'

const dictionaryService = new DictionaryService()
const toastService = useToast()

// add dictionary popup
const dictionaryPopup = ref<boolean>(false)

// edit dictionary popup
const editPopup = ref<boolean>(false)
const dictionaryToEdit = ref<null | Dictionary>(null)

const openEditPopup = (dictionary: Dictionary) => {
    dictionaryToEdit.value = dictionary
    editPopup.value = true
}

// delete dictionary popup
const deletePopup = ref<boolean>(false)
const dictionaryToDelete = ref<null | Dictionary>(null)

const openDeletePopup = (dictionary: Dictionary) => {
    dictionaryToDelete.value = dictionary
    deletePopup.value = true
}

// table
const search = ref<string>('')
const loading = ref<boolean>(false)
const dictionaries = ref<null | Dictionary[]>(null)

const deletable = (dictionary: Dictionary) => {
    return dictionary.name !== 'JMDict'
}

// enabled state
const enabledStateLoading = ref<boolean>(false)
const highlightedRowId = ref<null | number>(null)

const toggleEnabled = async (dictionary: Dictionary, event: boolean) => {
    let dictionaryIndex = dictionaries.value?.findIndex(item => item.id === dictionary.id)

    if (dictionaryIndex === undefined || dictionaryIndex === -1) {
        return
    }

    if (!dictionaries?.value || !dictionaries?.value[dictionaryIndex]) {
        return
    }

    dictionaries.value[dictionaryIndex].enabled = event

    enabledStateLoading.value = true

    let updateResponse = await dictionaryService.updateDictionary(dictionary.id, {
        enabled: event,
    })

    enabledStateLoading.value = false

    if (updateResponse.ok) {
        highlightRow(dictionaries.value[dictionaryIndex].id)
    } else {
        dictionaries.value[dictionaryIndex].enabled = !event
        toastService.add({
            title: 'Error',
            description: 'An error has occurred while toggling the dictionary.',
            icon: 'i-lucide-triangle-alert',
            color: 'error',
            duration: 10000,
        })
    }
}

// table highlight
let highlightTimer: ReturnType<typeof setTimeout> | undefined
function highlightRow(id: number) {
    highlightedRowId.value = id

    if (highlightTimer) {
        clearTimeout(highlightTimer)
    }

    highlightTimer = setTimeout(() => {
        highlightedRowId.value = null
    }, 1000)
}

const columns: TableColumn<Dictionary>[] = [
    {
        accessorKey: 'color',
        enableGlobalFilter: false,
        header: 'Color',
        meta: {
            class: {
                th: 'w-px text-center',
            },
        },
    },
    {
        accessorKey: 'name',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Name' }),
        sortingFn: 'alphanumeric',
        cell: ({ row }) => row.getValue('name'),
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'records',
        enableGlobalFilter: false,
        header: ({ column }) => h(TableSortHeader, { column, label: 'Records' }),
        sortingFn: 'alphanumeric',
        cell: ({ row }) => row.getValue('records'),
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'database_table_name',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Database' }),
        sortingFn: 'alphanumeric',
        cell: ({ row }) => row.getValue('database_table_name'),
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'source_language',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Source' }),
        sortingFn: (a, b) =>
            a.original.source_language.name.localeCompare(b.original.source_language.name),
        cell: ({ row }) => row.getValue('source_language'),
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'target_language',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Target' }),
        sortingFn: (a, b) =>
            a.original.target_language.name.localeCompare(b.original.target_language.name),
        cell: ({ row }) => row.getValue('target_language'),
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'enabled',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Enabled' }),
        cell: ({ row }) => row.getValue('enabled'),
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'actions',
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

const loadDictionaries = async () => {
    loading.value = true
    let response = await dictionaryService.getAdminDictionaries()
    loading.value = false

    if (response.ok && response.data) {
        dictionaries.value = response.data
    }
}

onMounted(() => {
    loadDictionaries()
})
</script>

<template>
    <div class="h-full min-h-96 pt-4" data-fill-height>
        <AddDictionaryPopup v-model="dictionaryPopup" @imported="loadDictionaries" />

        <EditDictionaryPopup
            v-model="editPopup"
            :dictionary="dictionaryToEdit"
            @updated="loadDictionaries"
        />
        <DeleteDictionaryPopup
            v-model="deletePopup"
            :dictionary="dictionaryToDelete"
            @deleted="loadDictionaries"
        />

        <div class="w-full max-h-full flex flex-col bg-elevated/50 rounded-lg p-4">
            <div class="w-full flex justify-end">
                <UButton
                    class="ml-1"
                    size="md"
                    color="primary"
                    icon="i-lucide-file-plus-corner"
                    :disabled="loading"
                    @click="dictionaryPopup = true"
                    >Add dictionary</UButton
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
                :data="dictionaries ?? []"
                :columns="columns"
                :loading="loading"
                :pagination-options="paginationOptions"
            >
                <template #color-cell="{ row }">
                    <div
                        class="size-5 mx-auto rounded-full border border-default"
                        :style="{ backgroundColor: row.original.color }"
                    />
                </template>

                <template #source_language-cell="{ row }">
                    <div class="w-full mx-auto">
                        <Flag :language="row.original.source_language" class="mx-auto" />
                    </div>
                </template>

                <template #target_language-cell="{ row }">
                    <div class="w-full mx-auto">
                        <Flag :language="row.original.target_language" class="mx-auto" />
                    </div>
                </template>

                <template #enabled-cell="{ row }">
                    <div class="w-full flex justify-center">
                        <USwitch
                            v-if="row.original.id !== highlightedRowId"
                            :model-value="row.original.enabled"
                            @update:model-value="toggleEnabled(row.original, $event)"
                            :disabled="enabledStateLoading || highlightedRowId !== null"
                            :loading="enabledStateLoading"
                            class="mx-auto"
                        />

                        <UIcon
                            v-if="row.original.id === highlightedRowId"
                            name="i-lucide-circle-check"
                            class="size-5 text-success"
                        />
                    </div>
                </template>

                <template #actions-cell="{ row }">
                    <UButton
                        aria-label="Edit dictionary"
                        icon="i-lucide-pen"
                        size="md"
                        color="primary"
                        variant="ghost"
                        :disabled="loading"
                        @click="openEditPopup(row.original)"
                    />

                    <UButton
                        v-if="deletable(row.original)"
                        class="ml-1"
                        aria-label="Delete dictionary"
                        icon="i-lucide-trash-2"
                        size="md"
                        color="error"
                        variant="ghost"
                        :disabled="loading"
                        @click="openDeletePopup(row.original)"
                    />
                </template>
            </UTable>

            <TablePagination class="mt-4" :table="table?.tableApi" />
        </div>
    </div>
</template>
