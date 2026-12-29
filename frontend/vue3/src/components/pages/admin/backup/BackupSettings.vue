<script setup lang="ts">
import { ref } from 'vue'
import BackupService from '@services/backups/BackupService'

import type { FormError } from '@nuxt/ui'

const backupService = new BackupService()

const creating = ref<boolean>(false)
const created = ref<boolean>(false)
const createErrors = ref<FormError[]>([])

const createBackup = async () => {
    created.value = false
    createErrors.value = []
    creating.value = true
    const result = await backupService.createBackup()
    creating.value = false

    if (!result.ok) {
        createErrors.value = result.errorMessages?.length
            ? result.errorMessages
            : [{ message: 'An error has occurred while exporting your database.' }]
        return
    }

    created.value = true
}
</script>

<template>
    <div class="pt-4">
        <PageSectionTitle title="Create backup" />
        <div class="flex flex-col gap-4 bg-elevated/50 rounded-lg p-4 mt-4">
            <p class="text-sm">You can create a .sql backup of your database here.</p>

            <div aria-live="polite">
                <UAlert
                    v-if="created"
                    color="success"
                    icon="i-lucide-check"
                    title="Backup created"
                    description='Your backup can be found inside the "/storage/backup" directory.'
                />
                <FormResponseErrorAlert title="Backup failed" :error-messages="createErrors" />
            </div>

            <div class="flex justify-end">
                <UButton
                    label="Create backup"
                    icon="i-lucide-database-backup"
                    loading-icon="i-lucide-loader-circle"
                    :loading="creating"
                    @click="createBackup()"
                />
            </div>
        </div>
    </div>
</template>
