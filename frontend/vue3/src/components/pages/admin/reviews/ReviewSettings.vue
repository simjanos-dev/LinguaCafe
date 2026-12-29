<script setup lang="ts">
import { onMounted, ref } from 'vue'
import GlobalSettingsService from '@services/settings/GlobalSettingsService'

import type { FormError } from '@nuxt/ui'
import type { ReviewSettings } from '@lctypes/settings/ReviewSettings'

const learnedLevel = '-7'
const maxInterval = 3650

const globalSettingsService = new GlobalSettingsService()

// form
const formState = ref<null | Record<string, string>>(null)
const loadErrors = ref<FormError[]>([])

const loadSettings = async () => {
    const result = await globalSettingsService.getSettings<ReviewSettings>(['reviewIntervals'])

    if (!result.ok || !result.data) {
        loadErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while loading review settings.' }]
        return
    }

    formState.value = Object.fromEntries(
        Object.entries(result.data.reviewIntervals).map(([level, days]) => [level, days.join(',')])
    )
}

const normalizeIntervals = (level: string) => {
    if (!formState.value) {
        return
    }

    const intervals = (formState.value[level] ?? '').split(',')
    const normalizedIntervals = intervals.map(interval => {
        const days = parseInt(interval) || 1
        const positiveDays = Math.max(days, 1)

        return Math.min(positiveDays, maxInterval)
    })

    formState.value[level] = normalizedIntervals.join(',')
}

// save
const saving = ref<boolean>(false)
const saved = ref<boolean>(false)
const saveErrors = ref<FormError[]>([])

const saveSettings = async () => {
    if (!formState.value) {
        return
    }

    const reviewIntervals = Object.fromEntries(
        Object.entries(formState.value).map(([level, days]) => [level, days.split(',').map(Number)])
    )

    saveErrors.value = []
    saving.value = true
    const result = await globalSettingsService.updateSettings({ reviewIntervals })
    saving.value = false

    if (!result.ok) {
        saveErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while saving review settings.' }]
        return
    }

    saved.value = true
    setTimeout(() => (saved.value = false), 2000)
}

onMounted(() => {
    loadSettings()
})
</script>

<template>
    <div class="pt-4">
        <FormResponseErrorAlert title="Loading failed" :error-messages="loadErrors" />

        <USkeleton v-if="!formState && !loadErrors.length" class="h-96 w-full rounded-lg" />

        <UForm
            v-if="formState"
            autocomplete="off"
            :state="formState"
            :disabled="saving"
            @submit="saveSettings"
        >
            <PageSectionTitle title="Spaced repetition system" />
            <UAlert class="mt-4" color="neutral" variant="subtle" icon="i-lucide-info">
                <template #description>
                    <p>
                        Numbers represent how many days later words will be reviewed again after a
                        review or a manual level change.
                    </p>
                    <p class="mt-2">
                        You can set multiple numbers for a single level by typing in numbers
                        delimited by a comma. In this case the next review date will be selected
                        based on which day has the least amount of reviews scheduled at the time of
                        the level change.
                    </p>
                </template>
            </UAlert>

            <div class="flex flex-col gap-4 bg-elevated/50 rounded-lg p-4 mt-4">
                <UFormField
                    v-for="(_, level) in formState"
                    :key="level"
                    :label="`Level ${level.slice(1)}`"
                    :name="level"
                    orientation="horizontal"
                    :ui="{ wrapper: 'w-16 shrink-0', container: 'flex-1' }"
                >
                    <UInput
                        v-model="formState[level]"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                        :disabled="level === learnedLevel"
                        @change="normalizeIntervals(level)"
                    />
                </UFormField>
            </div>

            <FormResponseErrorAlert
                class="mt-4"
                title="Saving failed"
                :error-messages="saveErrors"
            />

            <div class="flex justify-end mt-4" aria-live="polite">
                <UButton
                    class="justify-center font-normal min-w-32"
                    :class="{ 'disabled:opacity-100': saved }"
                    :label="saved ? 'Saved' : 'Save settings'"
                    :icon="saved ? 'i-lucide-check' : undefined"
                    type="submit"
                    :color="saved ? 'success' : 'primary'"
                    loading-icon="i-lucide-loader-circle"
                    :loading="saving"
                    :disabled="saved"
                />
            </div>
        </UForm>
    </div>
</template>
