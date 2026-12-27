<script setup lang="ts">
import DictionaryService from '@services/dictionaries/DictionaryService'
import { onMounted, ref } from 'vue'

import type { TableColumn } from '@nuxt/ui'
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
        header: 'Color',
        enableGlobalFilter: false,
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'name',
        header: 'Name',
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
        header: 'Records',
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
        header: 'Database',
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
        header: 'Source',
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
        header: 'Target',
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
        header: 'Enabled',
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
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
]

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
    <div class="mt-4">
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

        <div class="w-full flex flex-wrap bg-elevated/50 rounded-lg p-4 my-4">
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
            <div class="w-full mt-4">
                <UTable
                    class="flex-1"
                    :data="dictionaries ?? []"
                    :columns="columns"
                    :loading="loading"
                    v-model:global-filter="search"
                >
                    <!-- Color -->
                    <template #color-cell="{ row }">
                        <div
                            class="size-5 mx-auto rounded-full border border-default"
                            :style="{ backgroundColor: row.original.color }"
                        />
                    </template>

                    <!-- Source language -->
                    <template #source_language-cell="{ row }">
                        <div class="w-full mx-auto">
                            <Flag :language="row.original.source_language" class="mx-auto" />
                        </div>
                    </template>

                    <!-- Target language -->
                    <template #target_language-cell="{ row }">
                        <div class="w-full mx-auto">
                            <Flag :language="row.original.target_language" class="mx-auto" />
                        </div>
                    </template>

                    <!-- Enabled -->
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

                    <!-- Actions -->
                    <template #actions-cell="{ row }">
                        <div class="w-full mx-auto">
                            <UButton
                                class="ml-1"
                                :icon="loading ? '' : 'i-lucide-pen'"
                                size="md"
                                color="primary"
                                variant="ghost"
                                :disabled="loading"
                                @click="openEditPopup(row.original)"
                            />

                            <UButton
                                v-if="deletable(row.original)"
                                class="ml-1"
                                :icon="loading ? '' : 'i-lucide-trash-2'"
                                size="md"
                                color="error"
                                variant="ghost"
                                :disabled="loading"
                                @click="openDeletePopup(row.original)"
                            />
                        </div>
                    </template>
                </UTable>
            </div>
        </div>
    </div>
</template>
