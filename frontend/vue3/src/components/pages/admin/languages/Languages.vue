<script setup lang="ts">
import LanguageService from '@services/languages/LanguageService'
import { computed, onMounted, ref, watch } from 'vue'
import { toUpperCase } from '@src/helpers/StringHelper'

import type { Language } from '@lctypes/Language'
import type { TableColumn } from '@nuxt/ui'

const languageService = new LanguageService()

// install popup
const uninstallLanguagesPopup = ref<boolean>(false)
const installLanguagePopup = ref<boolean>(false)
const selectedLanguage = ref<null | Language>(null)

// table
const search = ref<string>('')
const loading = ref<boolean>(false)
const languages = ref<null | Language[]>(null)
const installedLanguages = ref<null | Language[]>(null)

const columns: TableColumn<Language>[] = [
    {
        accessorKey: 'flag',
        header: 'Flag',
        meta: {
            class: {
                th: 'w-px text-center',
            },
        },
    },
    {
        accessorKey: 'name',
        header: 'Name',
        cell: ({ row }) => toUpperCase(row.getValue('name'), true),
        meta: {
            class: {
                th: 'text-center',
            },
        },
    },
    {
        id: 'actions',
        header: 'Install',
        meta: {
            class: {
                th: 'w-px text-center',
            },
        },
    },
]

// pagination
const itemsPerPage = ref<number>(10)
const page = ref<number>(1)

const filteredLanguages = computed(() => {
    const term = search.value.trim().toLowerCase()

    return (languages.value ?? []).filter(language => language.name.toLowerCase().includes(term))
})

const paginatedLanguages = computed(() => {
    const start = (page.value - 1) * itemsPerPage.value

    return filteredLanguages.value.slice(start, start + itemsPerPage.value)
})

watch(search, () => {
    page.value = 1
})

const loadLanguages = async () => {
    loading.value = true
    let response = await languageService.getInstallRequiredLanguages()
    loading.value = false

    if (response.ok && response.data) {
        languages.value = response.data
    }
}

const loadInstalledLanguages = async () => {
    loading.value = true
    let response = await languageService.getInstalledLanguages()
    loading.value = false

    if (response.ok && response.data) {
        installedLanguages.value = response.data
    }
}

const openInstallLanguagePopup = (language: Language) => {
    installLanguagePopup.value = true
    selectedLanguage.value = language
}

const languageInstalled = (language: Language) => {
    if (!installedLanguages.value) {
        return false
    }

    return installedLanguages.value.some(item => item.name === language.name)
}

const reloadLanguages = () => {
    loadLanguages()
    loadInstalledLanguages()
}

onMounted(() => {
    reloadLanguages()
})
</script>

<template>
    <div class="h-full min-h-96 pt-4" data-fill-height>
        <UninstallEveryLanguagePopup
            v-model="uninstallLanguagesPopup"
            @uninstalled="reloadLanguages"
        />

        <InstallLanguagePopup
            v-if="selectedLanguage"
            v-model="installLanguagePopup"
            :language="selectedLanguage"
            @installed="reloadLanguages"
        />

        <div class="w-full max-h-full flex flex-col bg-elevated/50 rounded-lg p-4">
            <div class="w-full flex justify-end">
                <UButton
                    class="ml-1"
                    size="md"
                    color="primary"
                    icon="i-lucide-trash-2"
                    :disabled="loading"
                    @click="uninstallLanguagesPopup = true"
                    >Uninstall all</UButton
                >
            </div>
            <div class="w-full">
                <UInput
                    v-model="search"
                    class="w-full my-4"
                    variant="subtle"
                    placeholder="Search..."
                    icon="i-lucide-search"
                />
            </div>
            <UTable
                :data="paginatedLanguages"
                :columns="columns"
                class="mt-4"
                sticky
                :loading="loading"
            >
                <template #flag-cell="{ row }">
                    <Flag :language="row.original" />
                </template>

                <template #actions-cell="{ row }">
                    <div class="w-full h-8 flex items-center justify-center">
                        <UButton
                            v-if="!languageInstalled(row.original)"
                            class="ml-1"
                            :icon="'i-lucide-hard-drive-download'"
                            size="md"
                            color="primary"
                            :disabled="loading"
                            @click="openInstallLanguagePopup(row.original)"
                            >Install</UButton
                        >

                        <UIcon v-else name="i-lucide-circle-check" class="text-success size-6" />
                    </div>
                </template>
            </UTable>

            <TablePagination
                v-model:page="page"
                v-model:items-per-page="itemsPerPage"
                class="mt-4"
                :total="filteredLanguages.length"
            />
        </div>
    </div>
</template>
