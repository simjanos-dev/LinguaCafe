<script setup lang="ts">
import { computed, h, onMounted, ref, watch } from 'vue'
import ContentSpacer from '@components/custom/ContentSpacer.vue'
import PageSectionTitle from '@components/custom/PageSectionTitle.vue'
import BackendTablePagination from '@components/custom/tables/BackendTablePagination.vue'
import TableSortHeader from '@components/custom/tables/TableSortHeader.vue'
import VocabularyService from '@services/vocabulary/VocabularyService'
import { stageToText } from '@src/helpers/StageHelper'
import Store from '@store/Store'

import type { TableColumn } from '@nuxt/ui'
import type { SortingState } from '@tanstack/vue-table'
import type { Stage } from '@lctypes/InteractiveText/Stage'
import type { VocabularySearchItem } from '@lctypes/vocabulary/VocabularySearchItem'

const vocabularyService = new VocabularyService()
const toastService = useToast()

// filters
const searchTerm = ref<string>('')
const text = ref<null | string>(null)
const book = ref<null | number>(null)
const chapter = ref<null | number>(null)
const stage = ref<null | Stage>(null)
const translation = ref<null | 'not empty'>(null)
const phrases = ref<null | 'only words' | 'only phrases'>(null)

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

// pagination
const page = ref<number>(1)
const itemsPerPage = ref<number>(25)
const wordCount = ref<number>(0)

// table
const loading = ref<boolean>(false)
const words = ref<VocabularySearchItem[]>([])

const wordText = (item: VocabularySearchItem): string => {
    if (item.type === 'word') {
        return item.word
    }

    const wordSeparator = Store.language?.wordsSeparatedBySpaces ? ' ' : ''

    return JSON.parse(item.word).join(wordSeparator)
}

const columns: TableColumn<VocabularySearchItem>[] = [
    {
        accessorKey: 'word',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Word' }),
        cell: ({ row }) => wordText(row.original),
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

let lastRequestId = 0

const loadVocabulary = async () => {
    const requestId = ++lastRequestId

    loading.value = true
    const response = await vocabularyService.getVocabulary(
        text.value,
        book.value,
        chapter.value,
        stage.value,
        translation.value,
        phrases.value,
        orderBy.value,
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

const applySearch = () => {
    text.value = searchTerm.value || null
}

const goToFirstPage = () => {
    page.value = 1
}

const filters = [text, book, chapter, stage, translation, phrases, orderBy]

watch([...filters, itemsPerPage], goToFirstPage)
watch([...filters, itemsPerPage, page], loadVocabulary)

onMounted(() => {
    loadVocabulary()
})
</script>

<template>
    <ContentSpacer class="h-dvh min-h-96">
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
                            />
                        </UFieldGroup>
                    </form>
                </div>
            </div>

            <!-- Table -->
            <div class="w-full min-h-0 flex flex-col bg-elevated/50 rounded-lg p-4">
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
                    <template #options-cell>
                        <UButton
                            icon="i-lucide-pen"
                            size="md"
                            color="primary"
                            variant="ghost"
                            aria-label="Edit"
                            :disabled="loading"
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
