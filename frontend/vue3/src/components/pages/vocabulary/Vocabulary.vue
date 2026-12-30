<script setup lang="ts">
import { computed, h, onMounted, ref, watch } from 'vue'
import ContentSpacer from '@components/custom/ContentSpacer.vue'
import PageSectionTitle from '@components/custom/PageSectionTitle.vue'
import BackendTablePagination from '@components/custom/tables/BackendTablePagination.vue'
import TableSortHeader from '@components/custom/tables/TableSortHeader.vue'
import EditVocabularyPopup from '@components/popups/vocabulary/EditVocabularyPopup.vue'
import ExportVocabularyPopup from '@components/popups/vocabulary/ExportVocabularyPopup.vue'
import VocabularyService from '@services/vocabulary/VocabularyService'
import { stageToText } from '@src/helpers/StageHelper'
import { vocabularyItemToText } from '@src/helpers/VocabularyHelper'
import Store from '@store/Store'

import type { TableColumn } from '@nuxt/ui'
import type { SortingState } from '@tanstack/vue-table'
import type { Stage } from '@lctypes/InteractiveText/Stage'
import type { VocabularyFilters } from '@lctypes/vocabulary/VocabularyFilters'
import type { VocabularySearchBook } from '@lctypes/vocabulary/VocabularySearchBook'
import type { VocabularySearchItem } from '@lctypes/vocabulary/VocabularySearchItem'

const vocabularyService = new VocabularyService()
const toastService = useToast()

// filters
const searchTerm = ref<string>('')
const text = ref<null | string>(null)
const book = ref<null | number>(null)
const chapter = ref<null | number>(null)
const stage = ref<null | Stage>(null)
const definitions = ref<null | true>(null)
const type = ref<null | 'words' | 'phrases'>(null)

// filter options
const books = ref<VocabularySearchBook[]>([])

const stages: Stage[] = [2, 1, 0, -1, -2, -3, -4, -5, -6, -7]
const stageItems = [
    { label: 'Any', value: null },
    ...stages.map(value => ({ label: stageToText(value), value })),
]

const bookItems = computed(() => [
    { label: 'Any', value: null },
    ...books.value.map(({ id, name }) => ({ label: name, value: id })),
])

const chapterItems = computed(() => {
    const chapters = books.value.find(({ id }) => id === book.value)?.chapters ?? []

    return [
        { label: 'Any', value: null },
        ...chapters.map(({ id, name }) => ({ label: name, value: id })),
    ]
})

const definitionsItems = [
    { label: 'Any', value: null },
    { label: 'Has definitions', value: true as const },
]

const typeItems = [
    { label: 'All', value: null },
    { label: 'Words', value: 'words' as const },
    { label: 'Phrases', value: 'phrases' as const },
]

const activeFilters = computed(() => {
    const dropdownFilters = [
        { name: 'Type', selected: type, items: typeItems },
        { name: 'Level', selected: stage, items: stageItems },
        { name: 'Book', selected: book, items: bookItems.value },
        { name: 'Chapter', selected: chapter, items: chapterItems.value },
        { name: 'Definitions', selected: definitions, items: definitionsItems },
    ]

    const filterLabels = dropdownFilters.map(({ name, selected, items }) => {
        const selectedItem = items.find(({ value }) => value === selected.value)

        return {
            label: name + ': ' + selectedItem?.label,
            selected,
        }
    })

    return filterLabels.filter(({ selected }) => selected.value !== null)
})

// sorting
const sorting = ref<SortingState>([])
const orderBy = computed(() => {
    const sort = sorting.value[0]

    if (!sort) {
        return null
    }

    if (sort.id === 'reading' && Store.language?.hasReading) {
        return sort.desc ? '-reading' : 'reading'
    }

    if (sort.id === 'stage') {
        return sort.desc ? '-stage' : 'stage'
    }

    if (sort.id === 'word') {
        return sort.desc ? '-words' : 'words'
    }

    return null
})

const filters = computed<VocabularyFilters>(() => ({
    text: text.value,
    book: book.value,
    chapter: chapter.value,
    stage: stage.value,
    definitions: definitions.value,
    type: type.value,
    orderBy: orderBy.value,
}))

// pagination
const page = ref<number>(1)
const itemsPerPage = ref<number>(25)
const wordCount = ref<number>(0)

// table
const loading = ref<boolean>(false)
const words = ref<VocabularySearchItem[]>([])

const columns: TableColumn<VocabularySearchItem>[] = [
    {
        accessorKey: 'word',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Word' }),
        cell: ({ row }) => vocabularyItemToText(row.original),
        meta: {
            class: {
                td: 'whitespace-normal break-words',
            },
        },
    },
    {
        accessorKey: 'reading',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Reading' }),
        meta: {
            class: {
                td: 'whitespace-normal break-words',
            },
        },
    },
    {
        accessorKey: 'stage',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Level' }),
        cell: ({ row }) => stageToText(row.original.stage),
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'translation',
        header: 'Definitions',
        meta: {
            class: {
                td: 'whitespace-normal break-words',
            },
        },
    },
    {
        id: 'options',
        header: 'Options',
        meta: {
            class: {
                th: 'w-24 text-center',
                td: 'text-center',
            },
        },
    },
]

const columnVisibility = computed(() => ({
    reading: Store.language?.hasReading ?? false,
}))

const loadBooks = async () => {
    const response = await vocabularyService.getBooks()

    if (!response.ok || !response.data) {
        toastService.add({
            title: 'Error',
            description: 'An error has occurred while loading the books.',
            icon: 'i-lucide-triangle-alert',
            color: 'error',
            duration: 10000,
        })

        return
    }

    books.value = response.data
}

let lastRequestId = 0

const loadVocabulary = async () => {
    const requestId = ++lastRequestId

    loading.value = true
    const response = await vocabularyService.getVocabulary(
        filters.value,
        page.value,
        itemsPerPage.value
    )

    if (requestId !== lastRequestId) {
        return
    }

    loading.value = false

    if (!response.ok || !response.data) {
        toastService.add({
            title: 'Error',
            description: 'An error has occurred while loading the vocabulary.',
            icon: 'i-lucide-triangle-alert',
            color: 'error',
            duration: 10000,
        })

        return
    }

    words.value = response.data.words
    wordCount.value = response.data.wordCount
}

// edit popup
const editPopup = ref<boolean>(false)
const editedItem = ref<null | VocabularySearchItem>(null)

const openEditPopup = (item: VocabularySearchItem) => {
    editedItem.value = item
    editPopup.value = true
}

// export popup
const exportPopup = ref<boolean>(false)

const applySearch = () => {
    text.value = searchTerm.value || null
}

const goToFirstPage = () => {
    page.value = 1
}

const resetChapter = () => {
    chapter.value = null
}

watch(book, resetChapter)
watch([filters, itemsPerPage], goToFirstPage)
watch([filters, itemsPerPage, page], loadVocabulary)

onMounted(() => {
    loadBooks()
    loadVocabulary()
})
</script>

<template>
    <ContentSpacer class="h-dvh min-h-96">
        <EditVocabularyPopup v-model="editPopup" :item="editedItem" @updated="loadVocabulary" />
        <ExportVocabularyPopup v-model="exportPopup" :filters="filters" :words="words" />

        <div class="w-full h-full flex flex-col gap-4">
            <!-- Header -->
            <div>
                <PageSectionTitle title="Vocabulary" />
                <div class="w-full bg-elevated/50 rounded-lg p-4 mt-4">
                    <form @submit.prevent="applySearch">
                        <UFieldGroup
                            class="w-full rounded-full outline-primary/25 has-[input:focus-visible]:outline-3"
                        >
                            <UInput
                                v-model="searchTerm"
                                class="w-full"
                                variant="subtle"
                                placeholder="Search..."
                                aria-label="Search"
                                :ui="{ base: 'focus-visible:outline-0' }"
                            />
                            <UButton
                                type="submit"
                                icon="i-lucide-search"
                                color="primary"
                                label="Search"
                                :disabled="loading"
                            />
                        </UFieldGroup>
                    </form>

                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2 mt-4">
                        <USelect
                            v-model="type"
                            class="w-full sm:w-36"
                            variant="subtle"
                            :items="typeItems"
                            :disabled="loading"
                        >
                            Type
                        </USelect>
                        <USelect
                            v-model="stage"
                            class="w-full sm:w-36"
                            variant="subtle"
                            :items="stageItems"
                            :disabled="loading"
                        >
                            Level
                        </USelect>
                        <USelect
                            v-if="books.length"
                            v-model="book"
                            class="w-full sm:w-36"
                            variant="subtle"
                            :items="bookItems"
                            :disabled="loading"
                        >
                            Book
                        </USelect>
                        <USelect
                            v-if="book !== null"
                            v-model="chapter"
                            class="w-full sm:w-36"
                            variant="subtle"
                            :items="chapterItems"
                            :disabled="loading"
                        >
                            Chapter
                        </USelect>
                        <USelect
                            v-model="definitions"
                            class="w-full sm:w-36"
                            variant="subtle"
                            :items="definitionsItems"
                            :disabled="loading"
                        >
                            Definitions
                        </USelect>
                        <UButton
                            class="justify-center font-normal sm:ml-auto"
                            icon="i-lucide-file-down"
                            label="Export"
                            :disabled="loading || !wordCount"
                            @click="exportPopup = true"
                        />
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="w-full min-h-0 flex flex-col bg-elevated/50 rounded-lg p-4">
                <div v-if="activeFilters.length" class="flex flex-wrap items-center gap-2 mb-2">
                    <UBadge
                        v-for="filter in activeFilters"
                        :key="filter.label"
                        as="button"
                        type="button"
                        class="max-w-full"
                        size="lg"
                        variant="clickable"
                        trailing-icon="i-lucide-x"
                        :label="filter.label"
                        :aria-label="'Remove filter ' + filter.label"
                        :disabled="loading"
                        @click="filter.selected.value = null"
                    />
                </div>

                <UTable
                    v-model:sorting="sorting"
                    sticky
                    :data="words"
                    :columns="columns"
                    :column-visibility="columnVisibility"
                    :sorting-options="{ manualSorting: true }"
                    :loading="loading"
                    :ui="{ base: 'table-fixed w-full min-w-xl' }"
                >
                    <template #options-cell="{ row }">
                        <UButton
                            icon="i-lucide-pen"
                            size="md"
                            color="primary"
                            variant="ghost"
                            aria-label="Edit"
                            :disabled="loading"
                            @click="openEditPopup(row.original)"
                        />
                    </template>
                </UTable>

                <!-- Pagination -->
                <BackendTablePagination
                    v-model:page="page"
                    v-model:items-per-page="itemsPerPage"
                    class="mt-4"
                    :total="wordCount"
                    :loading="loading"
                />
            </div>
        </div>
    </ContentSpacer>
</template>
