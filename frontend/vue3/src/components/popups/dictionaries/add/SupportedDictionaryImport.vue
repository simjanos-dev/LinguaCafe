<script setup lang="ts">
// import { ref, computed } from 'vue'
// import { DictionaryType } from '@lctypes/dictionaries/Dictionary'

// import type { RadioGroupItem } from '@nuxt/ui'

// const selectedDictionary = computed({
//     get: () => modelValue,
//     set: value => emit('update:modelValue', value),
// })
const emit = defineEmits(['prevStep', 'close'])
</script>

<template>
    <!-- multi-root on purpose: body and footer must be direct children of the modal content (divide-y) -->
    <div class="flex-1 p-4 sm:p-6">
        <UFileUpload class="w-96 min-h-48" />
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
