<script setup lang="ts">
import { DictionaryType } from '@lctypes/dictionaries/Dictionary'
import { computed, watch, ref } from 'vue'

// modal dialog
type Props = {
    modelValue: boolean
}

const { modelValue } = defineProps<Props>()
const modalOpened = computed({
    get: () => modelValue,
    set: value => emit('update:modelValue', value),
})

const emit = defineEmits(['update:modelValue', 'imported'])

watch(modalOpened, value => {
    if (!value) {
        return
    }

    resetForm()
})

const resetForm = () => {
    step.value = 'dictionary-selection'
    selectedDictionary.value = null
    importing.value = false
}

// steps
const step = ref<string>('dictionary-selection')

const prevStep = () => {
    step.value = 'dictionary-selection'
}

const nextStep = () => {
    if (step.value === 'dictionary-selection') {
        step.value = 'dictionary-import'
    }
}

// dictionary selection
const selectedDictionary = ref<null | string>(null)

const apiDictionaryTypes = [
    DictionaryType.DeepL,
    DictionaryType.MyMemory,
    DictionaryType.LibreTranslate,
    DictionaryType.CustomApi,
] as const

const isApiDictionaryType = (
    value: null | string
): value is (typeof apiDictionaryTypes)[number] =>
    apiDictionaryTypes.includes(value as (typeof apiDictionaryTypes)[number])

// close button is disabled while importing
const importing = ref(false)
</script>

<template>
    <UModal
        class="w-full max-w-4xl"
        variant=""
        title="Add dictionary"
        v-model:open="modalOpened"
        :dismissible="false"
    >
        <template #content>
            <div class="flex items-center gap-1.5 p-4 sm:px-6 min-h-(--ui-header-height)">
                <h2 class="text-highlighted font-semibold">Add dictionary</h2>
                <UButton
                    class="ml-auto"
                    icon="i-lucide-x"
                    color="neutral"
                    variant="ghost"
                    aria-label="Close"
                    :disabled="importing"
                    @click="modalOpened = false"
                />
            </div>

            <DictionaryTypeSelection
                v-if="step === 'dictionary-selection'"
                v-model="selectedDictionary"
                @close="modalOpened = false"
                @nextStep="nextStep"
            />

            <SupportedDictionaryImport
                v-if="
                    step === 'dictionary-import' && selectedDictionary === DictionaryType.Supported
                "
                @close="modalOpened = false"
                @prevStep="prevStep"
                @imported="emit('imported')"
                @importing="importing = $event"
            />

            <CustomDictionaryImport
                v-if="step === 'dictionary-import' && selectedDictionary === DictionaryType.Custom"
                @close="modalOpened = false"
                @prevStep="prevStep"
                @imported="emit('imported')"
                @importing="importing = $event"
            />

            <ApiDictionaryImport
                v-if="step === 'dictionary-import' && isApiDictionaryType(selectedDictionary)"
                :type="selectedDictionary"
                @close="modalOpened = false"
                @prevStep="prevStep"
                @imported="emit('imported')"
                @importing="importing = $event"
            />
        </template>
    </UModal>
</template>
