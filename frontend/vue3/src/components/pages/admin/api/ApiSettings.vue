<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import * as zod from 'zod'
import DeeplService from '@services/dictionaries/DeeplService'
import GlobalSettingsService from '@services/settings/GlobalSettingsService'

import type { FormError, FormSubmitEvent } from '@nuxt/ui'
import type { ApiSettings } from '@lctypes/settings/ApiSettings'
import type { DeeplUsage } from '@lctypes/dictionaries/DeeplUsage'

const defaultDeeplApiKey = '00000000-aaaa-aaaa-aaaa-000aaaa000aa:00'

const deeplService = new DeeplService()
const globalSettingsService = new GlobalSettingsService()

// form
const requiredText = zod.string('Field cannot be empty').min(1, 'Field cannot be empty')

const formSchema = zod.object({
    deeplHost: requiredText,
    deeplApiKey: requiredText,
    libreTranslateHost: requiredText,
    ankiConnectHost: requiredText,
    ankiAutoAddCards: zod.boolean(),
    ankiUpdateCards: zod.boolean(),
    ankiShowNotifications: zod.boolean(),
    jellyfinEnabled: zod.boolean(),
    jellyfinHost: requiredText,
    jellyfinApiKey: requiredText,
})

type Schema = zod.output<typeof formSchema>

const formState = ref<null | ApiSettings>(null)
const loadErrors = ref<FormError[]>([])

const loadSettings = async () => {
    const result = await globalSettingsService.getSettings<ApiSettings>(formSchema.keyof().options)

    if (!result.ok || !result.data) {
        loadErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while loading API settings.' }]
        return
    }

    formState.value = result.data
    loadDeeplUsage(result.data.deeplApiKey)
}

// deepl usage
const usageLoading = ref<boolean>(false)
const usageFailed = ref<boolean>(false)
const deeplUsage = ref<null | DeeplUsage>(null)

const characterUsage = computed(() => {
    const used = deeplUsage.value?.limits?.character_count ?? 0
    const limit = deeplUsage.value?.limits?.character_limit

    return limit == null ? null : { used, limit }
})

const loadDeeplUsage = async (apiKey: string) => {
    usageLoading.value = true
    const result = await deeplService.getDeeplUsage()
    usageLoading.value = false

    deeplUsage.value = result.data ?? null
    usageFailed.value = !characterUsage.value && apiKey !== defaultDeeplApiKey
}

// save
const saving = ref<boolean>(false)
const saved = ref<boolean>(false)
let savedTimeout: undefined | ReturnType<typeof setTimeout>
const saveErrors = ref<FormError[]>([])

const saveSettings = async (event: FormSubmitEvent<Schema>) => {
    clearTimeout(savedTimeout)
    saved.value = false
    saveErrors.value = []
    saving.value = true
    const result = await globalSettingsService.updateSettings(event.data)
    saving.value = false

    if (!result.ok) {
        saveErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while saving API settings.' }]
        return
    }

    saved.value = true
    savedTimeout = setTimeout(() => (saved.value = false), 2000)
    loadDeeplUsage(event.data.deeplApiKey)
}

onMounted(() => {
    loadSettings()
})
</script>

<template>
    <div class="pt-4">
        <FormResponseErrorAlert title="Loading failed" :error-messages="loadErrors" />

        <div v-if="!formState && !loadErrors.length" class="flex flex-col gap-4">
            <USkeleton v-for="index in 4" :key="index" class="h-40 w-full rounded-lg" />
        </div>

        <UForm
            v-if="formState"
            autocomplete="off"
            :schema="formSchema"
            :state="formState"
            :validate-on="['change', 'input']"
            :disabled="saving"
            @submit="saveSettings"
        >
            <!-- DeepL -->
            <PageSectionTitle title="DeepL" />
            <div class="flex flex-col gap-6 bg-elevated/50 rounded-lg p-4 mt-4 mb-8">
                <div v-if="usageLoading || deeplUsage" class="text-sm">
                    <div class="font-medium mb-1">DeepL Cache</div>
                    <USkeleton v-if="usageLoading" class="h-5 w-40" />
                    <div v-else-if="deeplUsage" class="text-muted">
                        {{ deeplUsage.cachedDeeplTranslations.toLocaleString() }} cached
                        translations
                    </div>
                </div>

                <UFormField label="DeepL host" name="deeplHost" required>
                    <UInput
                        v-model="formState.deeplHost"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                    />
                </UFormField>

                <UFormField label="DeepL API key" name="deeplApiKey" required>
                    <UInput
                        v-model="formState.deeplApiKey"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                    />
                </UFormField>

                <div v-if="usageLoading" class="flex flex-col gap-2">
                    <USkeleton class="h-5 w-48" />
                    <USkeleton class="h-5 w-full" />
                </div>

                <template v-else>
                    <div v-if="characterUsage" class="text-sm">
                        <div class="flex flex-wrap justify-between gap-x-4 mb-1">
                            <div class="font-medium">Character usage</div>
                            <div>
                                {{ characterUsage.used.toLocaleString() }} /
                                {{ characterUsage.limit.toLocaleString() }}
                            </div>
                        </div>
                        <UProgress
                            :model-value="Math.min(characterUsage.used, characterUsage.limit)"
                            :max="characterUsage.limit"
                            size="lg"
                        />
                        <div class="text-muted mt-1">
                            {{ (characterUsage.limit - characterUsage.used).toLocaleString() }}
                            characters left
                        </div>
                    </div>

                    <UAlert
                        v-if="usageFailed"
                        color="error"
                        icon="i-lucide-alert-triangle"
                        title="DeepL API call failed"
                        description="Please make sure that your API key is valid and DeepL services are online."
                    />
                </template>
            </div>

            <!-- LibreTranslate -->
            <PageSectionTitle title="LibreTranslate" />
            <div class="flex flex-col gap-6 bg-elevated/50 rounded-lg p-4 mt-4 mb-8">
                <UFormField label="LibreTranslate host" name="libreTranslateHost" required>
                    <UInput
                        v-model="formState.libreTranslateHost"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                    />
                </UFormField>
            </div>

            <!-- Anki -->
            <PageSectionTitle title="Anki" />
            <div class="flex flex-col gap-6 bg-elevated/50 rounded-lg p-4 mt-4 mb-8">
                <UFormField label="Anki-connect host" name="ankiConnectHost" required>
                    <UInput
                        v-model="formState.ankiConnectHost"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                    />
                </UFormField>

                <UFormField name="ankiAutoAddCards">
                    <USwitch
                        v-model="formState.ankiAutoAddCards"
                        label="Auto add cards while reading"
                        description="Your words and phrases will be sent to Anki automatically when you highlight them (set their level to 1-7)."
                    />
                </UFormField>

                <UFormField name="ankiUpdateCards">
                    <USwitch
                        v-model="formState.ankiUpdateCards"
                        label="Update existing cards"
                        description="If you send a word to Anki, and it already exists, then the translation, reading and example sentence fields will be updated."
                    />
                </UFormField>

                <UFormField name="ankiShowNotifications">
                    <USwitch
                        v-model="formState.ankiShowNotifications"
                        label="Show notifications"
                        description="There will be a notification displayed on the screen when a word or phrase is sent to Anki with a success or error message."
                    />
                </UFormField>
            </div>

            <!-- Jellyfin -->
            <PageSectionTitle title="Jellyfin" />
            <div class="flex flex-col gap-6 bg-elevated/50 rounded-lg p-4 mt-4">
                <UFormField name="jellyfinEnabled">
                    <USwitch
                        v-model="formState.jellyfinEnabled"
                        label="Enable Jellyfin"
                        description="You may want to disable Jellyfin if hosting LinguaCafe for multiple users."
                    />
                </UFormField>

                <UFormField label="Jellyfin host address" name="jellyfinHost" required>
                    <UInput
                        v-model="formState.jellyfinHost"
                        class="w-full"
                        size="lg"
                        variant="subtle"
                    />
                </UFormField>

                <UFormField label="Jellyfin API key" name="jellyfinApiKey" required>
                    <UInput
                        v-model="formState.jellyfinApiKey"
                        class="w-full"
                        size="lg"
                        variant="subtle"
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
                    :disabled="usageLoading || saved"
                />
            </div>
        </UForm>
    </div>
</template>
