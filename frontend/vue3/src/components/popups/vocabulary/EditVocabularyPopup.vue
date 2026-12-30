<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import FormResponseErrorAlert from '@components/custom/FormResponseErrorAlert.vue'
import VocabularyService from '@services/vocabulary/VocabularyService'
import { stageToText } from '@src/helpers/StageHelper'
import { vocabularyItemToText } from '@src/helpers/VocabularyHelper'
import Store from '@store/Store'

import type { FormError } from '@nuxt/ui'
import type { Stage } from '@lctypes/InteractiveText/Stage'
import type {
    VocabularyItem,
    VocabularyItemUpdatePayload,
} from '@lctypes/vocabulary/VocabularyItem'
import type { VocabularySearchItem } from '@lctypes/vocabulary/VocabularySearchItem'

const vocabularyService = new VocabularyService()

// modal dialog
type Props = {
    modelValue: boolean
    item: null | VocabularySearchItem
}

const { modelValue, item } = defineProps<Props>()
const modalOpened = computed({
    get: () => modelValue,
    set: value => emit('update:modelValue', value),
})

const emit = defineEmits(['update:modelValue', 'updated'])

// item
const loading = ref<boolean>(false)
const saving = ref<boolean>(false)
const finished = ref<boolean>(false)
const errors = ref<FormError[]>([])
const details = ref<null | VocabularyItem>(null)

const isWord = computed(() => item?.type === 'word')
const typeLabel = computed(() => (isWord.value ? 'Word' : 'Phrase'))
const hasReading = computed(() => Store.language?.hasReading ?? false)

const infoTiles = computed(() => {
    const addedToSrs = details.value?.added_to_srs
    const nextReview = details.value?.next_review

    return [
        { label: 'Added', value: addedToSrs ?? '-', icon: 'i-lucide-calendar-plus' },
        {
            label: 'Next review',
            value: nextReview ?? (addedToSrs ? 'Finished' : '-'),
            icon: 'i-lucide-timer',
        },
        { label: 'Lookups', value: details.value?.lookup_count, icon: 'i-lucide-search' },
    ]
})

const loadItem = async () => {
    if (!item) {
        return
    }

    details.value = null
    errors.value = []
    saving.value = false
    finished.value = false
    loading.value = true

    const response = await vocabularyService.getItem(item.type, item.id)

    loading.value = false

    if (!response.ok || !response.data) {
        errors.value = [{ message: 'An error has occurred while loading the data.' }]
        return
    }

    details.value = response.data
    formState.stage = response.data.stage
    formState.reading = response.data.reading
    formState.translation = response.data.translation
    formState.lemma = response.data.lemma
    formState.lemma_reading = response.data.lemma_reading
}

// form
const formState = reactive<VocabularyItemUpdatePayload>({})

const wordStages: Stage[] = [2, 1, 0, -1, -2, -3, -4, -5, -6, -7]
const phraseStages: Stage[] = [0, -1, -2, -3, -4, -5, -6, -7]
const stageItems = computed(() => {
    let stages = phraseStages

    if (isWord.value) {
        stages = wordStages
    }

    return stages.map(value => ({ label: stageToText(value), value }))
})

const updateItem = async () => {
    if (!item || !details.value) {
        return
    }

    errors.value = []
    saving.value = true

    // sending the stage always reschedules the next review
    const stage = formState.stage === details.value.stage ? undefined : formState.stage
    const response = await vocabularyService.updateItem(item.type, item.id, {
        ...formState,
        stage,
    })

    if (response.ok) {
        emit('updated')
    }

    saving.value = false

    if (!response.ok) {
        errors.value = response.errorMessages?.length
            ? response.errorMessages
            : [{ message: 'An error has occurred while saving.' }]

        return
    }

    finished.value = true
}

watch(
    () => modelValue,
    value => {
        if (value) {
            loadItem()
        }
    }
)
</script>

<template>
    <UModal
        v-model:open="modalOpened"
        class="w-full max-w-2xl"
        :title="'Edit ' + typeLabel.toLowerCase()"
        :dismissible="!loading && !saving"
        :close="!loading && !saving"
    >
        <template #body>
            <!-- Loading and saving -->
            <div v-if="loading || saving" class="flex flex-wrap justify-center">
                <div class="w-full flex justify-center mb-4">
                    {{ saving ? 'Updating...' : 'Loading...' }}
                </div>
                <UIcon name="i-lucide-loader-circle" class="size-12 animate-spin text-primary" />
            </div>

            <!-- Updated -->
            <div v-else-if="finished" class="flex flex-wrap justify-center">
                <div class="w-full flex justify-center mb-4">{{ typeLabel }} updated</div>
                <UIcon name="i-lucide-circle-check" class="size-12 text-success" />
            </div>

            <div v-else class="sm:px-4 sm:pb-4">
                <UForm
                    v-if="item && details"
                    id="edit-vocabulary-form"
                    autocomplete="off"
                    :state="formState"
                    @submit="updateItem"
                >
                    <div class="grid grid-cols-3 gap-2 mb-8">
                        <div
                            v-for="info in infoTiles"
                            :key="info.label"
                            class="flex flex-col sm:flex-row bg-elevated/50 rounded-lg overflow-hidden"
                        >
                            <div
                                class="flex shrink-0 items-center justify-center bg-primary/15 p-2 sm:px-3"
                            >
                                <UIcon :name="info.icon" class="size-7 text-primary" />
                            </div>
                            <div class="grow px-2 py-3 text-center">
                                <div class="text-sm font-semibold text-highlighted">
                                    {{ info.value }}
                                </div>
                                <div class="text-xs text-muted">{{ info.label }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <UFormField :label="typeLabel" :class="{ 'sm:col-span-2': !hasReading }">
                            <UInput
                                :model-value="vocabularyItemToText(item)"
                                size="lg"
                                variant="subtle"
                                class="w-full"
                                disabled
                            />
                        </UFormField>

                        <UFormField v-if="hasReading" label="Reading" name="reading">
                            <UInput
                                v-model="formState.reading"
                                size="lg"
                                variant="subtle"
                                class="w-full"
                                :maxlength="isWord ? 255 : undefined"
                            />
                        </UFormField>

                        <UFormField
                            v-if="isWord"
                            label="Lemma"
                            name="lemma"
                            :class="{ 'sm:col-span-2': !hasReading }"
                        >
                            <UInput
                                v-model="formState.lemma"
                                size="lg"
                                variant="subtle"
                                class="w-full"
                                maxlength="255"
                            />
                        </UFormField>

                        <UFormField
                            v-if="isWord && hasReading"
                            label="Lemma reading"
                            name="lemma_reading"
                        >
                            <UInput
                                v-model="formState.lemma_reading"
                                size="lg"
                                variant="subtle"
                                class="w-full"
                                maxlength="255"
                            />
                        </UFormField>

                        <UFormField class="sm:col-span-2" label="Definitions" name="translation">
                            <UTextarea
                                v-model="formState.translation"
                                :rows="4"
                                size="lg"
                                variant="subtle"
                                class="w-full"
                            />
                        </UFormField>

                        <UFormField class="sm:col-span-2" label="Level" name="stage">
                            <USelect
                                v-model="formState.stage"
                                size="lg"
                                variant="subtle"
                                class="w-full"
                                :items="stageItems"
                            />
                        </UFormField>
                    </div>
                </UForm>

                <FormResponseErrorAlert
                    :class="{ 'mt-4': details }"
                    title="Error"
                    :error-messages="errors"
                />
            </div>
        </template>

        <template #footer>
            <div class="w-full mt-4 flex justify-end">
                <UButton
                    class="justify-center font-normal mr-2"
                    :label="finished ? 'Close' : 'Cancel'"
                    variant="link"
                    color="neutral"
                    type="button"
                    :disabled="loading || saving"
                    @click="modalOpened = false"
                />

                <UButton
                    v-if="details && !finished"
                    class="justify-center font-normal"
                    label="Save"
                    type="submit"
                    form="edit-vocabulary-form"
                    loading-icon="i-lucide-loader-circle"
                    :loading="saving"
                />
            </div>
        </template>
    </UModal>
</template>
