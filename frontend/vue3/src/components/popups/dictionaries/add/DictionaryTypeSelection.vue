<script setup lang="ts">
import { ref, computed } from 'vue'
import { DictionaryType } from '@lctypes/dictionaries/Dictionary'

import type { RadioGroupItem } from '@nuxt/ui'

type Props = {
    modelValue: null | string
}

const { modelValue = null } = defineProps<Props>()
const selectedDictionary = computed({
    get: () => modelValue,
    set: value => emit('update:modelValue', value),
})
const emit = defineEmits(['update:modelValue', 'close', 'nextStep'])

// dictionary options
const dictionaries = ref<RadioGroupItem[]>([
    {
        value: DictionaryType.Supported,
        label: 'Supported dictionary file',
        description:
            'Specific dictionary files supported by LinguaCafe. These files can be found in the user manual.',
    },
    {
        value: DictionaryType.Custom,
        label: 'Custom .csv dictionary file',
        description:
            'Files created by users to be imported into LinguaCafe. Specifications for .csv import files can be found in the user manual.',
    },
    {
        value: DictionaryType.DeepL,
        label: 'DeepL dictionary',
        description: 'DeepL API as a dictionary, requires an API key.',
    },
    {
        value: DictionaryType.MyMemory,
        label: 'MyMemory dictionary',
        description: 'MyMemory API as a dictionary, requires an API key.',
    },
    {
        value: DictionaryType.LibreTranslate,
        label: 'LibreTranslate dictionary',
        description: 'A selfhosted dictionary API service.',
    },
    {
        value: DictionaryType.CustomApi,
        label: 'Custom API dictionary',
        description:
            'This allows users to serve LinguaCafe translations through an API using software they develop.',
    },
])
</script>

<template>
    <!-- multi-root on purpose: body and footer must be direct children of the modal content (divide-y) -->
    <div class="flex-1 p-4 sm:p-6">
        <URadioGroup
            v-model="selectedDictionary"
            color="primary"
            variant="card"
            default-value="pro"
            value-key="value"
            :items="dictionaries"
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
            label="Next"
            type="button"
            color="primary"
            :disabled="!selectedDictionary"
            @click="emit('nextStep')"
        />
    </div>
</template>
