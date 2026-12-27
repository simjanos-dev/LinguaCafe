<script setup lang="ts">
import { ref, reactive, computed, watch } from 'vue'
import * as zod from 'zod'
import DictionaryService from '@services/dictionaries/DictionaryService'
import { DictionaryType } from '@lctypes/dictionaries/Dictionary'

import type { FormError, FormSubmitEvent } from '@nuxt/ui'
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

const emit = defineEmits(['update:modelValue', 'updated'])

// JMDict is identified by its name, it cannot be renamed
const isJmdict = computed(() => dictionary?.name === 'JMDict')
const isCustomApi = computed(() => dictionary?.type === DictionaryType.CustomApi)

// form
const formSchema = computed(() =>
    zod.object({
        api_host: isCustomApi.value
            ? zod
                  .string('API host is required')
                  .min(1, 'API host is required')
                  .max(512, 'API host can only contain up to 512 characters')
            : zod.string().optional(),
        name: zod
            .string('Dictionary name is required')
            .min(1, 'Dictionary name is required')
            .max(256, 'Dictionary name can only contain up to 256 characters')
            .refine(
                value => isJmdict.value || value.toLowerCase() !== 'jmdict',
                'Cannot be named jmdict'
            ),
        color: zod.string(),
        enabled: zod.boolean(),
    })
)

type Schema = zod.output<typeof formSchema.value>

const formState = reactive<Partial<Schema>>({
    api_host: undefined,
    name: undefined,
    color: undefined,
    enabled: undefined,
})

// reset form values on opening dialog
watch(modalOpened, value => {
    if (!value) {
        return
    }

    formState.api_host = dictionary?.api_host ?? undefined
    formState.name = dictionary?.name
    formState.color = dictionary?.color
    formState.enabled = dictionary?.enabled
    finished.value = false
    updateErrors.value = []
})

// update
const finished = ref<boolean>(false)
const loading = ref<boolean>(false)
const updateErrors = ref<FormError[]>([])

const updateDictionary = async (event: FormSubmitEvent<Schema>) => {
    if (!dictionary) {
        return
    }

    updateErrors.value = []
    loading.value = true
    const result = await dictionaryService.updateDictionary(dictionary.id, event.data)
    loading.value = false

    if (!result.ok) {
        // backend may not send a message, e.g. on a server error in production
        updateErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while updating the dictionary.' }]
        return
    }

    finished.value = true
    emit('updated')
}
</script>

<template>
    <UModal
        class="w-full max-w-lg"
        variant=""
        title="Edit dictionary"
        v-model:open="modalOpened"
        :close="!loading"
        :dismissible="false"
    >
        <template #body>
            <div v-if="finished" class="flex flex-wrap justify-center">
                <div class="w-full flex justify-center mb-4">
                    The dictionary has been updated successfully.
                </div>
                <UIcon name="i-lucide-circle-check" class="size-12 text-success" />
            </div>

            <UForm
                v-else-if="dictionary"
                id="edit-dictionary-form"
                autocomplete="off"
                :schema="formSchema"
                :state="formState"
                :validate-on="['change', 'input']"
                :disabled="loading"
                @submit="updateDictionary"
            >
                <div class="flex flex-col gap-4">
                    <UFormField v-if="isCustomApi" label="API host" name="api_host" required>
                        <UInput
                            v-model="formState.api_host"
                            class="w-full"
                            size="lg"
                            variant="subtle"
                            maxlength="512"
                        />
                    </UFormField>

                    <UFormField label="Dictionary name" name="name" required>
                        <UInput
                            v-model="formState.name"
                            class="w-full"
                            size="lg"
                            variant="subtle"
                            maxlength="256"
                            :disabled="isJmdict || loading"
                        />
                    </UFormField>

                    <!-- languages cannot be changed -->
                    <UFormField label="Source language">
                        <UInput
                            class="w-full"
                            size="lg"
                            variant="subtle"
                            disabled
                            :ui="{ base: 'capitalize' }"
                            :model-value="dictionary.source_language.name"
                            :avatar="{
                                src: `/images/flags/${dictionary.source_language.name}.png`,
                            }"
                        />
                    </UFormField>

                    <UFormField label="Target language">
                        <UInput
                            class="w-full"
                            size="lg"
                            variant="subtle"
                            disabled
                            :ui="{ base: 'capitalize' }"
                            :model-value="dictionary.target_language.name"
                            :avatar="{
                                src: `/images/flags/${dictionary.target_language.name}.png`,
                            }"
                        />
                    </UFormField>

                    <UFormField label="Display color" name="color">
                        <UPopover>
                            <UButton
                                class="w-16 h-10 border border-default"
                                aria-label="Display color"
                                :disabled="loading"
                                :style="{ backgroundColor: formState.color }"
                            />

                            <template #content>
                                <UColorPicker v-model="formState.color" class="p-2" />
                            </template>
                        </UPopover>
                    </UFormField>

                    <UFormField name="enabled">
                        <USwitch v-model="formState.enabled" label="Enabled" />
                    </UFormField>
                </div>

                <FormResponseErrorAlert
                    class="mt-4"
                    title="Update failed"
                    :error-messages="updateErrors"
                />
            </UForm>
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
                    label="Save"
                    type="submit"
                    form="edit-dictionary-form"
                    color="primary"
                    loading-icon="i-lucide-loader-circle"
                    :loading="loading"
                />
            </div>
        </template>
    </UModal>
</template>
