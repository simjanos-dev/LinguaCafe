<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import DictionaryService from '@services/dictionaries/DictionaryService'

import type { FormError } from '@nuxt/ui'
import type { Dictionary } from '@lctypes/dictionaries/Dictionary'

const dictionaryService = new DictionaryService()

// modal dialog
type Props = {
    modelValue: boolean
    dictionary: null | Dictionary
}

const { modelValue, dictionary } = defineProps<Props>()
const modalOpened = computed({
    get: () => modelValue,
    set: value => emit('update:modelValue', value),
})

const emit = defineEmits(['update:modelValue', 'deleted'])

watch(modalOpened, value => {
    if (!value) {
        return
    }

    finished.value = false
    deleteErrors.value = []
})

// delete
const finished = ref<boolean>(false)
const loading = ref<boolean>(false)
const deleteErrors = ref<FormError[]>([])

const deleteDictionary = async () => {
    if (!dictionary) {
        return
    }

    deleteErrors.value = []
    loading.value = true
    const result = await dictionaryService.deleteDictionary(dictionary.id)
    loading.value = false

    if (!result.ok) {
        // backend may not send a message, e.g. on a server error in production
        deleteErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while deleting the dictionary.' }]
        return
    }

    finished.value = true
    emit('deleted')
}
</script>

<template>
    <UModal
        class="w-full max-w-lg"
        variant=""
        title="Delete dictionary"
        v-model:open="modalOpened"
        :close="!loading"
        :dismissible="false"
    >
        <template #body>
            <div v-if="finished" class="flex flex-wrap justify-center">
                <div class="w-full flex justify-center mb-4">
                    The dictionary has been deleted successfully.
                </div>
                <UIcon name="i-lucide-circle-check" class="size-12 text-success" />
            </div>

            <template v-else>
                <div class="wrap-anywhere">
                    Do you want to delete the dictionary <b>{{ dictionary?.name }}</b> ({{
                        dictionary?.database_table_name
                    }})?
                </div>

                <FormResponseErrorAlert
                    class="mt-4"
                    title="Deletion failed"
                    :error-messages="deleteErrors"
                />
            </template>
        </template>

        <template #footer>
            <div class="w-full flex justify-end">
                <UButton
                    class="justify-center font-normal mr-2"
                    :label="finished ? 'Close' : 'Cancel'"
                    type="button"
                    variant="outline"
                    color="neutral"
                    :disabled="loading"
                    @click="modalOpened = false"
                />

                <UButton
                    v-if="!finished"
                    class="justify-center font-normal"
                    label="Delete"
                    type="button"
                    color="error"
                    loading-icon="i-lucide-loader-circle"
                    :loading="loading"
                    @click="deleteDictionary"
                />
            </div>
        </template>
    </UModal>
</template>
