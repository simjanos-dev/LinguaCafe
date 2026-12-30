<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import FormResponseErrorAlert from '@components/custom/FormResponseErrorAlert.vue'
import VocabularyService from '@services/vocabulary/VocabularyService'
import { stageToText } from '@src/helpers/StageHelper'
import { vocabularyItemToText } from '@src/helpers/VocabularyHelper'
import Store from '@store/Store'

import type { FormError, TableColumn } from '@nuxt/ui'
import type { VocabularyFilters } from '@lctypes/vocabulary/VocabularyFilters'
import type { VocabularySearchItem } from '@lctypes/vocabulary/VocabularySearchItem'

const vocabularyService = new VocabularyService()

// modal dialog
type Props = {
    modelValue: boolean
    filters: VocabularyFilters
    words: VocabularySearchItem[]
}

const { modelValue, filters, words } = defineProps<Props>()
const modalOpened = computed({
    get: () => modelValue,
    set: value => emit('update:modelValue', value),
})

const emit = defineEmits(['update:modelValue'])

// fields
const selectedFields = ref<string[]>([])

const fields = computed(() => {
    const hasReading = Store.language?.hasReading ?? false

    return [
        { label: 'Lemma', value: 'lemma', visible: true },
        { label: 'Word', value: 'word', visible: true },
        { label: 'Lemma reading', value: 'lemma_reading', visible: hasReading },
        { label: 'Reading', value: 'reading', visible: hasReading },
        { label: 'Definitions', value: 'translation', visible: true },
        { label: 'Level', value: 'stage', visible: true },
        { label: 'Added to SRS', value: 'added_to_srs', visible: true },
        { label: 'Read count', value: 'read_count', visible: true },
        { label: 'Lookup count', value: 'lookup_count', visible: true },
    ].filter(({ visible }) => visible)
})

const fieldsToExport = computed(() => {
    return fields.value.filter(field => selectedFields.value.includes(field.value))
})

const allFieldsSelected = computed({
    get: () => {
        return fieldsToExport.value.length === fields.value.length
    },
    set: selected => {
        if (!selected) {
            selectedFields.value = []
            return
        }

        selectedFields.value = fields.value.map(field => field.value)
    },
})

// sample
const sampleWords = computed(() =>
    words.slice(0, 10).map(item => ({
        ...item,
        word: vocabularyItemToText(item),
        stage: stageToText(item.stage),
    }))
)

type SampleWord = (typeof sampleWords.value)[number]

const sampleColumns = computed<TableColumn<SampleWord>[]>(() => {
    return fieldsToExport.value.map(field => ({
        accessorKey: field.value,
        header: field.label,
    }))
})

// export
const loading = ref<boolean>(false)
const errors = ref<FormError[]>([])

const downloadCsv = (csv: string) => {
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }))
    const link = document.createElement('a')

    link.href = url
    link.download = 'vocabulary.csv'
    link.click()
    URL.revokeObjectURL(url)
}

const exportVocabulary = async () => {
    errors.value = []
    loading.value = true

    const response = await vocabularyService.exportVocabulary(
        filters,
        fieldsToExport.value.map(({ label, value }) => ({
            export: true,
            headerName: label,
            searchObjectProperty: value,
        }))
    )

    loading.value = false

    if (!response.ok || !response.data) {
        errors.value = response.errorMessages?.length
            ? response.errorMessages
            : [{ message: 'An error has occurred while exporting.' }]

        return
    }

    downloadCsv(response.data)
    modalOpened.value = false
}

watch(
    () => modelValue,
    value => {
        if (value) {
            selectedFields.value = []
            errors.value = []
        }
    }
)
</script>

<template>
    <UModal
        v-model:open="modalOpened"
        class="w-full max-w-4xl"
        title="Export vocabulary"
        :dismissible="!loading"
        :close="!loading"
    >
        <template #body>
            <div class="sm:px-4 sm:pb-4">
                <UCheckboxGroup
                    v-model="selectedFields"
                    legend="Select fields to export"
                    :items="fields"
                    :disabled="loading"
                    :ui="{ fieldset: 'grid grid-cols-2 sm:grid-cols-3 gap-2', legend: 'mb-2' }"
                />

                <template v-if="fieldsToExport.length">
                    <div class="text-sm font-medium mt-8 mb-2">Sample preview</div>
                    <UTable
                        sticky
                        class="max-h-64 bg-elevated/50 rounded-lg"
                        :data="sampleWords"
                        :columns="sampleColumns"
                        :ui="{ th: 'px-3 py-2', td: 'max-w-64 truncate px-3 py-1.5' }"
                    />
                </template>

                <FormResponseErrorAlert
                    class="mt-4"
                    title="Export failed"
                    :error-messages="errors"
                />
            </div>
        </template>

        <template #footer>
            <div class="w-full flex items-center justify-end">
                <UCheckbox
                    v-model="allFieldsSelected"
                    class="mr-auto"
                    label="Select all"
                    :disabled="loading"
                />

                <UButton
                    class="justify-center font-normal mr-2"
                    label="Cancel"
                    type="button"
                    variant="link"
                    color="neutral"
                    :disabled="loading"
                    @click="modalOpened = false"
                />

                <UButton
                    class="justify-center font-normal"
                    label="Export"
                    type="button"
                    loading-icon="i-lucide-loader-circle"
                    :loading="loading"
                    :disabled="!fieldsToExport.length"
                    @click="exportVocabulary"
                />
            </div>
        </template>
    </UModal>
</template>
