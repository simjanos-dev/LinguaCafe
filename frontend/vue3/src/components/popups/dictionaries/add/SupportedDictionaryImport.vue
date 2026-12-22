<script setup lang="ts">
import { ref, watch } from 'vue'
import ImportDictionaryService from '@services/dictionaries/ImportDictionaryService'

import type { StepperItem } from '@nuxt/ui'
import type { SupportedDictionaryFile } from '@lctypes/dictionaries/SupportedDictionaryFile'

const emit = defineEmits(['prevStep', 'close', 'imported', 'importing'])
const importDictionaryService = new ImportDictionaryService()

// steps
const step = ref<'upload' | 'overview' | 'import'>('upload')
const stepperItems: StepperItem[] = [
    { value: 'upload', title: 'Upload dictionary file', icon: 'i-lucide-upload' },
    { value: 'overview', title: 'Overview', icon: 'i-lucide-list' },
    { value: 'import', title: 'Import', icon: 'i-lucide-database' },
]

const back = () => {
    if (step.value === 'upload') {
        emit('prevStep')
        return
    }

    step.value = 'upload'
    dictionaryFile.value = null
}

// step 1: upload and validate dictionary file
const dictionaryFile = ref<null | File>(null)
const dictionary = ref<null | SupportedDictionaryFile>(null)
const validating = ref(false)
const invalidFile = ref(false)

watch(dictionaryFile, async file => {
    dictionary.value = null
    invalidFile.value = false

    if (!file) {
        return
    }

    validating.value = true
    const result = await importDictionaryService.validateSupportedDictionaryFile(file)
    validating.value = false

    // file changed while validating
    if (file !== dictionaryFile.value) {
        return
    }

    if (!result.ok || !result.data) {
        invalidFile.value = true
        return
    }

    dictionary.value = result.data
})

// step 3: import
const importing = ref(false)
const importResult = ref<null | 'success' | 'error'>(null)
// null: unknown record count, progress bar is indeterminate
const importPercentage = ref<null | number>(null)

// parent disables the close button while importing
watch(importing, value => emit('importing', value))

const startImport = async () => {
    if (!dictionary.value) {
        return
    }

    const expectedRecordCount = dictionary.value.expectedRecordCount
    step.value = 'import'
    importPercentage.value = expectedRecordCount ? 0 : null
    importing.value = true

    const result = await importDictionaryService.importSupportedDictionary(
        dictionary.value,
        importedRecords => {
            // expectedRecordCount is 0 if unknown, and can be lower than the real count
            importPercentage.value = expectedRecordCount
                ? Math.min(100, Math.floor((importedRecords / expectedRecordCount) * 100))
                : null
        }
    )

    importing.value = false
    importResult.value = result.ok ? 'success' : 'error'
    if (result.ok) {
        emit('imported')
    }
}
</script>

<template>
    <div class="flex-1 p-4 sm:p-6">
        <!-- disabled: steps change only through the footer buttons -->
        <UStepper class="mb-8" :items="stepperItems" :model-value="step" disabled />

        <template v-if="step === 'upload'">
            <UFileUpload
                v-model="dictionaryFile"
                class="w-full min-h-48"
                layout="list"
                icon="i-lucide-file"
                label="Drop your dictionary file here or click to browse"
                description="Supported dictionary files are listed in the user manual."
                :disabled="validating"
            />

            <UProgress v-if="validating" class="mt-4" />

            <UAlert
                v-if="invalidFile"
                class="mt-4"
                color="error"
                icon="i-lucide-alert-triangle"
                title="Unsupported file"
                description="The selected file is not a supported dictionary file. Please upload a file from the sources listed in the user manual."
            />
        </template>

        <!-- step 2: overview -->
        <template v-if="step === 'overview' && dictionary">
            <p class="mb-4">Importing a large dictionary can take several minutes.</p>

            <table class="w-full text-sm border border-default">
                <tbody>
                    <tr>
                        <td class="px-4 py-3 border border-default text-muted">Dictionary name</td>
                        <td class="px-4 py-3 border border-default">{{ dictionary.name }}</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 border border-default text-muted">
                            Database table name
                        </td>
                        <td class="px-4 py-3 border border-default">
                            {{ dictionary.databaseName }}
                        </td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 border border-default text-muted">Records</td>
                        <td class="px-4 py-3 border border-default">
                            {{ dictionary.expectedRecordCount.toLocaleString() }}
                        </td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 border border-default text-muted">Source language</td>
                        <td class="px-4 py-3 border border-default">
                            <img
                                :src="`/images/flags/${dictionary.sourceLanguage}.png`"
                                class="w-10 h-[26px] rounded-xs object-fill"
                            />
                        </td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 border border-default text-muted">Target language</td>
                        <td class="px-4 py-3 border border-default">
                            <img
                                :src="`/images/flags/${dictionary.targetLanguage}.png`"
                                class="w-10 h-[26px] rounded-xs object-fill"
                            />
                        </td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 border border-default text-muted">Color</td>
                        <td class="px-4 py-3 border border-default">
                            <div
                                class="w-12 h-[26px] rounded-xs border border-default"
                                :style="{ backgroundColor: dictionary.color }"
                            />
                        </td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 border border-default text-muted">Filename</td>
                        <td class="px-4 py-3 border border-default break-all">
                            {{ dictionary.fileName }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </template>

        <!-- step 3: import -->
        <template v-if="step === 'import'">
            <template v-if="importing">
                <div v-if="importPercentage !== null" class="mb-2 text-center font-semibold">
                    {{ importPercentage }}%
                </div>
                <UProgress v-model="importPercentage" size="2xl" />
                <p class="mt-4">The dictionary is being imported. This might take a while...</p>
            </template>

            <div v-if="importResult === 'success'" class="flex flex-wrap justify-center">
                <div class="w-full flex justify-center mb-4">
                    {{ dictionary?.name }} has been imported successfully.
                </div>
                <UIcon name="i-lucide-circle-check" class="size-12 text-success" />
            </div>

            <UAlert
                v-if="importResult === 'error'"
                color="error"
                icon="i-lucide-alert-triangle"
                title="Import failed"
            >
                <template #description>
                    Please make sure your dictionary file is the correct one. If the problem still
                    persists, please create a
                    <a
                        class="underline"
                        href="https://github.com/simjanos-dev/LinguaCafe"
                        target="_blank"
                        >GitHub</a
                    >
                    issue.
                </template>
            </UAlert>
        </template>
    </div>

    <div class="flex justify-end p-4 sm:px-6">
        <UButton
            v-if="step !== 'import'"
            class="justify-center font-normal mr-2"
            label="Back"
            type="button"
            variant="outline"
            color="neutral"
            @click="back"
        />

        <UButton
            v-if="step === 'upload'"
            class="justify-center font-normal mr-2"
            label="Next"
            type="button"
            color="primary"
            :disabled="!dictionary"
            @click="step = 'overview'"
        />

        <UButton
            v-if="step === 'overview'"
            class="justify-center font-normal mr-2"
            label="Import"
            type="button"
            color="primary"
            @click="startImport"
        />

        <UButton
            v-if="step === 'import'"
            class="justify-center font-normal mr-2"
            label="Close"
            type="button"
            color="primary"
            :disabled="importing"
            @click="emit('close')"
        />
    </div>
</template>
