<script setup lang="ts">
import LanguageService from '@services/languages/LanguageService'
import { h, onMounted, ref, useTemplateRef } from 'vue'
import { getPaginationRowModel } from '@tanstack/vue-table'
import TableSortHeader from '@components/custom/tables/TableSortHeader.vue'
import { toUpperCase } from '@src/helpers/StringHelper'

import type { Language } from '@lctypes/Language'
import type { TableColumn } from '@nuxt/ui'
import type { PaginationState, SortingState } from '@tanstack/vue-table'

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
        header: ({ column }) => h(TableSortHeader, { column, label: 'Name' }),
        sortingFn: 'alphanumeric',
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

const table = useTemplateRef('table')
const sorting = ref<SortingState>([])

// pagination
const pagination = ref<PaginationState>({ pageIndex: 0, pageSize: 10 })
const paginationOptions = {
    getPaginationRowModel: getPaginationRowModel(),
    autoResetPageIndex: false,
}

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
                ref="table"
                v-model:global-filter="search"
                v-model:sorting="sorting"
                v-model:pagination="pagination"
                :data="languages ?? []"
                :columns="columns"
                class="mt-4"
                sticky
                :loading="loading"
                :pagination-options="paginationOptions"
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

            <TablePagination class="mt-4" :table="table?.tableApi" />
        </div>
    </div>
</template>
