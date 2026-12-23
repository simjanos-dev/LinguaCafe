<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted } from 'vue'
import * as zod from 'zod'
import LanguageService from '@services/languages/LanguageService'
import ImportDictionaryService from '@services/dictionaries/ImportDictionaryService'
import store from '@store/Store'
import { DictionaryType } from '@lctypes/dictionaries/Dictionary'

import type { SelectItem, FormError, FormSubmitEvent } from '@nuxt/ui'
import type { Language } from '@lctypes/Language'

type ApiDictionaryType =
    | DictionaryType.DeepL
    | DictionaryType.MyMemory
    | DictionaryType.LibreTranslate
    | DictionaryType.CustomApi

type Props = {
    type: ApiDictionaryType
}

const { type } = defineProps<Props>()
const emit = defineEmits(['prevStep', 'close', 'imported', 'importing'])
const languageService = new LanguageService()
const importDictionaryService = new ImportDictionaryService()

// settings of each api dictionary type
const typeSettings = {
    [DictionaryType.DeepL]: {
        namePrefix: 'DeepL',
        color: '#97BAE0',
        isSourceLanguage: (language: Language) => language.linguacafeSupport,
        isTargetLanguage: (language: Language) => language.deeplCode !== null,
    },
    [DictionaryType.MyMemory]: {
        namePrefix: 'MyMemory',
        color: '#0055B7',
        isSourceLanguage: (language: Language) => language.myMemoryCode !== null,
        isTargetLanguage: (language: Language) => language.myMemoryCode !== null,
    },
    [DictionaryType.LibreTranslate]: {
        namePrefix: 'LibreTranslate',
        color: '#72A98F',
        isSourceLanguage: (language: Language) => language.libreTranslateCode !== null,
        isTargetLanguage: (language: Language) => language.libreTranslateCode !== null,
    },
    [DictionaryType.CustomApi]: {
        namePrefix: null,
        color: '#A3A3A3',
        isSourceLanguage: () => true,
        isTargetLanguage: () => true,
    },
}[type]

// languages
const languages = ref<Language[]>([])

const languageItem = (language: Language): SelectItem => ({
    label: language.name.charAt(0).toUpperCase() + language.name.slice(1),
    value: language.name,
    avatar: { src: `/images/flags/${language.name}.png` },
})

const sourceLanguageItems = computed(() =>
    languages.value.filter(typeSettings.isSourceLanguage).map(languageItem)
)
const targetLanguageItems = computed(() =>
    languages.value.filter(typeSettings.isTargetLanguage).map(languageItem)
)

const loadLanguages = async () => {
    const result = await languageService.getLanguages()
    if (result.ok && result.data) {
        languages.value = result.data
    }
}

onMounted(() => {
    loadLanguages()
})

// form
const formSchema = zod
    .object({
        apiHost:
            type === DictionaryType.CustomApi
                ? zod.string('API host is required').min(1, 'API host is required')
                : zod.string().optional(),
        sourceLanguage: zod.string('Source language is required'),
        targetLanguage: zod.string('Target language is required'),
        name: zod
            .string('Dictionary name is required')
            .min(1, 'Dictionary name is required')
            .max(256, 'Dictionary name can only contain up to 256 characters')
            .refine(
                value => type === DictionaryType.DeepL || !value.toLowerCase().includes('deepl'),
                'Cannot contain the word "deepl"'
            )
            .refine(value => value.toLowerCase() !== 'jmdict', 'Cannot be named jmdict'),
        color: zod.string(),
    })
    .refine(data => data.sourceLanguage !== data.targetLanguage, {
        message: 'The source and target language cannot be the same',
        path: ['targetLanguage'],
    })

type Schema = zod.output<typeof formSchema>

const formState = reactive<Partial<Schema>>({
    apiHost: type === DictionaryType.CustomApi ? 'http://host.docker.internal:1234' : undefined,
    sourceLanguage: store.language?.name,
    targetLanguage: 'english',
    name: type === DictionaryType.CustomApi ? 'Custom API name' : undefined,
    color: typeSettings.color,
})

// name: <prefix> <source code> - <target code>, e.g. DeepL ES - EN
watch(
    () => [formState.sourceLanguage, formState.targetLanguage],
    ([sourceLanguage, targetLanguage]) => {
        if (!typeSettings.namePrefix || !sourceLanguage || !targetLanguage) {
            return
        }

        formState.name = `${typeSettings.namePrefix} ${sourceLanguage.slice(0, 2).toUpperCase()} - ${targetLanguage.slice(0, 2).toUpperCase()}`
    },
    { immediate: true }
)

// import
const importing = ref(false)
const finished = ref(false)
const importErrors = ref<FormError[]>([])

// parent disables the close button while importing
watch(importing, value => emit('importing', value))

// backend may not send a message, e.g. on a server error in production
const setImportErrors = (errorMessages?: null | FormError[]) => {
    if (errorMessages?.length) {
        importErrors.value = errorMessages
        return
    }

    importErrors.value = [{ message: 'An error has occurred while creating the dictionary.' }]
}

const importDictionary = async (event: FormSubmitEvent<Schema>) => {
    importErrors.value = []
    importing.value = true

    const result = await importDictionaryService.storeApiDictionary({ ...event.data, type })

    importing.value = false

    if (!result.ok) {
        setImportErrors(result.errorMessages)
        return
    }

    finished.value = true
    emit('imported')
}
</script>

<template>
    <div class="flex-1 p-4 sm:p-6">
        <div v-if="finished" class="flex flex-wrap justify-center">
            <div class="w-full flex justify-center mb-4">
                The dictionary has been created successfully.
            </div>
            <UIcon name="i-lucide-circle-check" class="size-12 text-success" />
        </div>

        <UForm
            v-else
            id="api-dictionary-import-form"
            autocomplete="off"
            :schema="formSchema"
            :state="formState"
            :validate-on="['change', 'input']"
            :disabled="importing"
            @submit="importDictionary"
        >
            <div class="flex flex-col gap-4">
                <UFormField
                    v-if="type === DictionaryType.CustomApi"
                    label="API host"
                    name="apiHost"
                    required
                >
                    <UInput v-model="formState.apiHost" class="w-full" size="lg" variant="subtle" />
                </UFormField>

                <UFormField
                    label="Source language"
                    name="sourceLanguage"
                    help="The language that you are learning."
                    required
                >
                    <USelectMenu
                        value-key="value"
                        v-model="formState.sourceLanguage"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                        :items="sourceLanguageItems"
                        :avatar="
                            formState.sourceLanguage
                                ? { src: `/images/flags/${formState.sourceLanguage}.png` }
                                : undefined
                        "
                    />
                </UFormField>

                <UFormField
                    label="Target language"
                    name="targetLanguage"
                    help="The language that the dictionary translates to."
                    required
                >
                    <USelectMenu
                        value-key="value"
                        v-model="formState.targetLanguage"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                        :items="targetLanguageItems"
                        :avatar="
                            formState.targetLanguage
                                ? { src: `/images/flags/${formState.targetLanguage}.png` }
                                : undefined
                        "
                    />
                </UFormField>

                <UFormField label="Dictionary name" name="name" required>
                    <UInput
                        v-model="formState.name"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                        maxlength="256"
                    />
                </UFormField>

                <UFormField label="Display color" name="color">
                    <UPopover>
                        <UButton
                            class="w-16 h-10 border border-default"
                            aria-label="Display color"
                            :disabled="importing"
                            :style="{ backgroundColor: formState.color }"
                        />

                        <template #content>
                            <UColorPicker v-model="formState.color" class="p-2" />
                        </template>
                    </UPopover>
                </UFormField>
            </div>

            <FormResponseErrorAlert
                class="mt-4"
                title="Creation failed"
                :error-messages="importErrors"
            />
        </UForm>
    </div>

    <div class="flex justify-end p-4 sm:px-6">
        <template v-if="!finished">
            <UButton
                class="justify-center font-normal mr-2"
                label="Back"
                type="button"
                variant="outline"
                color="neutral"
                :disabled="importing"
                @click="emit('prevStep')"
            />

            <UButton
                class="justify-center font-normal mr-2"
                label="Create"
                type="submit"
                form="api-dictionary-import-form"
                color="primary"
                loading-icon="i-lucide-loader-circle"
                :loading="importing"
            />
        </template>

        <UButton
            v-else
            class="justify-center font-normal mr-2"
            label="Close"
            type="button"
            color="primary"
            @click="emit('close')"
        />
    </div>
</template>
