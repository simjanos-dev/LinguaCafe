<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted } from 'vue'
import * as zod from 'zod'
import LanguageService from '@services/languages/LanguageService'
import ImportDictionaryService from '@services/dictionaries/ImportDictionaryService'
import store from '@store/Store'

import type { SelectItem, FormError, FormSubmitEvent } from '@nuxt/ui'
import type { Language } from '@lctypes/Language'

const emit = defineEmits(['prevStep', 'close', 'imported', 'importing'])
const languageService = new LanguageService()
const importDictionaryService = new ImportDictionaryService()

// languages
const languages = ref<Language[]>([])

const languageItem = (language: Language): SelectItem => ({
    label: language.name.charAt(0).toUpperCase() + language.name.slice(1),
    value: language.name,
    avatar: { src: `/images/flags/${language.name}.png` },
})

const sourceLanguageItems = computed(() =>
    languages.value.filter(language => language.linguacafeSupport).map(languageItem)
)
const targetLanguageItems = computed(() => languages.value.map(languageItem))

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
const formSchema = zod.object({
    sourceLanguage: zod.string('Source language is required'),
    targetLanguage: zod.string('Target language is required'),
    name: zod
        .string('Dictionary name is required')
        .min(1, 'Dictionary name is required')
        .max(16, 'Dictionary name can only contain up to 16 characters')
        .refine(value => !value.toLowerCase().includes('deepl'), 'Cannot contain the word "deepl"')
        .refine(value => value.toLowerCase() !== 'jmdict', 'Cannot be named jmdict'),
    databaseName: zod
        .string('Database table name is required')
        .regex(/^[a-z0-9_]+$/, 'Can only contain lowercase letters, numbers and underscore')
        .max(28, 'Database table name can only contain up to 28 characters'),
    color: zod.string(),
    skipHeader: zod.boolean(),
    delimiter: zod
        .string('Delimiter is required')
        .length(1, 'Delimiter must be a single character')
        .refine(value => value !== ';', '";" is used to separate multiple translations'),
    file: zod.instanceof(File, { message: 'Dictionary file is required' }),
})

type Schema = zod.output<typeof formSchema>

const formState = reactive<Partial<Schema>>({
    sourceLanguage: store.language?.linguacafeSupport ? store.language.name : undefined,
    targetLanguage: 'english',
    name: undefined,
    databaseName: undefined,
    color: '#B59686',
    skipHeader: false,
    delimiter: '|',
    file: undefined,
})

// database table name: dict_<source language code>_<name>
const databasePrefix = computed(() => {
    const code = languages.value.find(
        language => language.name === formState.sourceLanguage
    )?.databaseDictionaryTableName

    return `dict_${code ?? ''}_`
})

watch(
    () => formState.name,
    name => {
        formState.databaseName = (name ?? '')
            .toLowerCase()
            .replace(/ /g, '_')
            .replace(/[^a-z0-9_]/g, '')
            .replace(/^_+|_+$/g, '')
    }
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

    importErrors.value = [
        { message: 'The import has failed. Please make sure the file has the correct format.' },
    ]
}

const importDictionary = async (event: FormSubmitEvent<Schema>) => {
    importErrors.value = []
    importing.value = true

    const result = await importDictionaryService.importCustomDictionary({
        ...event.data,
        databaseName: databasePrefix.value + event.data.databaseName,
    })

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
                The dictionary has been imported successfully.
            </div>
            <UIcon name="i-lucide-circle-check" class="size-12 text-success" />
        </div>

        <UForm
            v-else
            id="custom-dictionary-import-form"
            autocomplete="off"
            :schema="formSchema"
            :state="formState"
            :validate-on="['change', 'input']"
            :disabled="importing"
            @submit="importDictionary"
        >
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <UFormField label="Source language" name="sourceLanguage" required>
                    <USelect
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

                <UFormField label="Target language" name="targetLanguage" required>
                    <USelect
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
                        maxlength="16"
                    />
                </UFormField>

                <UFormField
                    label="Database table name"
                    name="databaseName"
                    hint="a-z, 0-9, _"
                    required
                >
                    <UInput
                        v-model="formState.databaseName"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                        maxlength="28"
                        :ui="{ base: 'ps-(--prefix-width)' }"
                        :style="{ '--prefix-width': `${databasePrefix.length + 2}ch` }"
                    >
                        <template #leading>
                            <span class="text-muted">{{ databasePrefix }}</span>
                        </template>
                    </UInput>
                </UFormField>

                <UFormField label="Delimiter character" name="delimiter" required>
                    <UInput
                        v-model="formState.delimiter"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                        maxlength="1"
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

            <UFormField class="mt-4" name="skipHeader">
                <USwitch v-model="formState.skipHeader" label="Skip first line (header)" />
            </UFormField>

            <UFormField class="mt-4" label="Dictionary file" name="file" required>
                <UFileUpload
                    v-model="formState.file"
                    class="w-full min-h-32"
                    layout="list"
                    accept=".csv"
                    icon="i-lucide-file-spreadsheet"
                    label="Drop your .csv file here or click to browse"
                />
            </UFormField>

            <UCollapsible class="mt-4">
                <UButton
                    label="File format information"
                    color="neutral"
                    variant="ghost"
                    trailing-icon="i-lucide-chevron-down"
                    :ui="{
                        trailingIcon: 'group-data-[state=open]:rotate-180 transition-transform',
                    }"
                    class="group"
                />

                <template #content>
                    <UAlert class="mt-2" color="neutral" variant="subtle" icon="i-lucide-info">
                        <template #description>
                            The .csv file has to have 2 columns: the first containing a word, the
                            second containing its translations. Multiple translations of a word can
                            be separated with a semicolon ";" character. Example:
                            <div class="mt-2 font-mono">
                                <div>Word|Translation</div>
                                <div>å gjøre|to do;to make</div>
                                <div>å bygge|to build;to construct</div>
                                <div>å elske|to love</div>
                            </div>
                        </template>
                    </UAlert>
                </template>
            </UCollapsible>

            <FormResponseErrorAlert
                class="mt-4"
                title="Import failed"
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
                label="Import"
                type="submit"
                form="custom-dictionary-import-form"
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
