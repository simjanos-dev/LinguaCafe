<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import FontTypeService from '@services/fonts/FontTypeService'

import type { FormError } from '@nuxt/ui'
import type { FontType } from '@lctypes/fonts/FontType'

const fontTypeService = new FontTypeService()

// modal dialog
type Props = {
    modelValue: boolean
    font: null | FontType
}

const { modelValue, font } = defineProps<Props>()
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

const deleteFont = async () => {
    if (!font) {
        return
    }

    deleteErrors.value = []
    loading.value = true
    const result = await fontTypeService.deleteFontType(font.id)
    loading.value = false

    if (!result.ok) {
        deleteErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while deleting the font.' }]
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
        title="Delete font"
        v-model:open="modalOpened"
        :close="!loading"
        :dismissible="false"
    >
        <template #body>
            <div v-if="finished" class="flex flex-wrap justify-center">
                <div class="w-full flex justify-center mb-4">
                    The font has been deleted successfully.
                </div>
                <UIcon name="i-lucide-circle-check" class="size-12 text-success" />
            </div>

            <template v-else>
                <div class="wrap-anywhere">
                    Do you want to delete the font <b>{{ font?.name }}</b>?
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
                    variant="link"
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
                    @click="deleteFont"
                />
            </div>
        </template>
    </UModal>
</template>
