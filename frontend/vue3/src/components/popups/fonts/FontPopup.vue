<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted, useTemplateRef } from 'vue'
import * as zod from 'zod'
import FontTypeService from '@services/fonts/FontTypeService'
import LanguageService from '@services/languages/LanguageService'
import { toUpperCase } from '@src/helpers/StringHelper'

import type { FormError, FormSubmitEvent } from '@nuxt/ui'
import type { FontType } from '@lctypes/fonts/FontType'

const fontTypeService = new FontTypeService()
const languageService = new LanguageService()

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

const emit = defineEmits(['update:modelValue', 'saved'])

const isUpload = computed(() => font === null)
const isDefaultFont = computed(() => Boolean(font?.default))

// languages
const languages = ref<string[]>([])

const loadLanguages = async () => {
    const result = await languageService.getLanguages()
    if (result.ok && result.data) {
        languages.value = result.data
            .filter(language => language.linguacafeSupport)
            .map(language => toUpperCase(language.name, true))
    }
}

onMounted(() => {
    loadLanguages()
})

// form
const fontFileSchema = zod
    .instanceof(File, { message: 'Font file is required' })
    .refine(file => file.name.length <= 128, 'File name can only contain up to 128 characters')
    .refine(
        file => /\.(otf|ttf|woff|woff2)$/i.test(file.name),
        'Must be a font file (.otf, .ttf, .woff, .woff2)'
    )

const formSchema = computed(() =>
    zod.object({
        fontFile: isUpload.value ? fontFileSchema : zod.undefined(),
        name: zod
            .string('Font name is required')
            .min(2, 'Font name must be at least 2 characters')
            .max(128, 'Font name can only contain up to 128 characters'),
        languages: zod.array(zod.string()).min(1, 'Select at least one language'),
    })
)

type Schema = zod.output<typeof formSchema.value>

const form = useTemplateRef('form')
const formState = reactive<{ fontFile?: File; name?: string; languages: string[] }>({
    fontFile: undefined,
    name: undefined,
    languages: [],
})

const allLanguagesSelected = computed({
    get: () => languages.value.every(language => formState.languages.includes(language)),
    set: selected => {
        formState.languages = selected ? [...languages.value] : []
        form.value?.validate({ name: 'languages', silent: true })
    },
})

// reset form values on opening dialog
watch(modalOpened, value => {
    if (!value) {
        return
    }

    formState.fontFile = undefined
    formState.name = font?.name
    formState.languages = font ? JSON.parse(font.languages) : []
    finished.value = false
    saveErrors.value = []
})

// save
const finished = ref<boolean>(false)
const loading = ref<boolean>(false)
const saveErrors = ref<FormError[]>([])

const uploadFont = async (event: FormSubmitEvent<Schema>) => {
    if (!event.data.fontFile) {
        return
    }

    saveErrors.value = []
    loading.value = true
    const result = await fontTypeService.uploadFontType(
        event.data.fontFile,
        event.data.name,
        event.data.languages
    )
    loading.value = false

    if (!result.ok) {
        saveErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while uploading the font.' }]
        return
    }

    finished.value = true
    emit('saved')
}

const updateFont = async (event: FormSubmitEvent<Schema>) => {
    if (!font) {
        return
    }

    saveErrors.value = []
    loading.value = true
    const result = await fontTypeService.updateFontType(
        font.id,
        event.data.name,
        event.data.languages
    )
    loading.value = false

    if (!result.ok) {
        saveErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while updating the font.' }]
        return
    }

    finished.value = true
    emit('saved')
}
</script>

<template>
    <UModal
        class="w-full max-w-2xl"
        :title="isUpload ? 'Upload font' : 'Edit font'"
        v-model:open="modalOpened"
        :close="!loading"
        :dismissible="false"
    >
        <template #body>
            <div v-if="finished" class="flex flex-wrap justify-center">
                <div class="w-full flex justify-center mb-4">
                    The font has been {{ isUpload ? 'uploaded' : 'updated' }} successfully.
                </div>
                <UIcon name="i-lucide-circle-check" class="size-12 text-success" />
            </div>

            <UForm
                v-else
                id="font-form"
                ref="form"
                autocomplete="off"
                :schema="formSchema"
                :state="formState"
                :validate-on="['change', 'input']"
                :disabled="loading || isDefaultFont"
                @submit="isUpload ? uploadFont($event) : updateFont($event)"
            >
                <div class="flex flex-col gap-6">
                    <UFormField v-if="isUpload" label="Font file" name="fontFile" required>
                        <UFileUpload
                            v-model="formState.fontFile"
                            class="w-full min-h-32"
                            layout="list"
                            accept=".otf,.ttf,.woff,.woff2"
                            icon="i-lucide-file-type"
                            label="Drop your font file here or click to browse"
                            description=".otf, .ttf, .woff, .woff2"
                        />
                    </UFormField>

                    <UFormField label="Font name" name="name" required>
                        <UInput
                            v-model="formState.name"
                            class="w-full"
                            size="lg"
                            variant="subtle"
                            maxlength="128"
                        />
                    </UFormField>

                    <UFormField
                        label="Languages"
                        name="languages"
                        required
                        :ui="{ container: 'mt-4' }"
                    >
                        <UCheckboxGroup
                            v-model="formState.languages"
                            :items="languages"
                            :ui="{ fieldset: 'grid grid-cols-2 sm:grid-cols-3 gap-2' }"
                        />
                    </UFormField>
                </div>

                <FormResponseErrorAlert
                    class="mt-4"
                    :title="isUpload ? 'Upload failed' : 'Update failed'"
                    :error-messages="saveErrors"
                />
            </UForm>
        </template>

        <template #footer>
            <div class="w-full flex items-center justify-end">
                <UCheckbox
                    v-if="!finished"
                    v-model="allLanguagesSelected"
                    class="mr-auto"
                    label="Select all"
                    :disabled="loading || isDefaultFont"
                />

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
                    :label="isUpload ? 'Upload' : 'Save'"
                    type="submit"
                    form="font-form"
                    color="primary"
                    loading-icon="i-lucide-loader-circle"
                    :loading="loading"
                    :disabled="isDefaultFont"
                />
            </div>
        </template>
    </UModal>
</template>
