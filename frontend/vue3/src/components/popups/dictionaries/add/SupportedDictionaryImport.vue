<script setup lang="ts">
import { ref, watch } from 'vue'
import ImportDictionaryService from '@services/dictionaries/ImportDictionaryService'

import type { SupportedDictionaryFile } from '@lctypes/dictionaries/SupportedDictionaryFile'

const emit = defineEmits(['prevStep', 'close'])
const importDictionaryService = new ImportDictionaryService()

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
</script>

<template>
    <div class="flex-1 p-4 sm:p-6">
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
    </div>

    <div class="flex justify-end p-4 sm:px-6">
        <UButton
            class="justify-center font-normal mr-2"
            label="Cancel"
            type="button"
            variant="link"
            color="neutral"
            @click="emit('close')"
        />

        <UButton
            class="justify-center font-normal mr-2"
            label="Back"
            type="button"
            color="primary"
            @click="emit('prevStep')"
        />
    </div>
</template>
