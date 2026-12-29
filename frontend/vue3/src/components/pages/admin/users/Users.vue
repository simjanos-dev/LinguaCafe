<script setup lang="ts">
import UserService from '@services/users/UserService'
import { h, onMounted, ref, useTemplateRef } from 'vue'
import { getPaginationRowModel } from '@tanstack/vue-table'
import TableSortHeader from '@components/custom/tables/TableSortHeader.vue'
import moment from 'moment'

import type { User } from '@lctypes/User'
import type { TableColumn } from '@nuxt/ui'
import type { PaginationState, SortingState } from '@tanstack/vue-table'
import CreateUserPopup from '@components/popups/users/CreateUserPopup.vue'

const userService = new UserService()

const createUserPopup = ref<boolean>(false)
const editUserPopup = ref<boolean>(false)
const editedUser = ref<null | User>(null)

// table
const search = ref<string>('')
const loading = ref<boolean>(false)
const users = ref<null | User[]>(null)

const columns: TableColumn<User>[] = [
    {
        accessorKey: 'name',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Name' }),
        sortingFn: 'alphanumeric',
        meta: {
            class: {
                th: 'text-center',
                td: 'truncate',
            },
        },
    },
    {
        accessorKey: 'email',
        header: ({ column }) => h(TableSortHeader, { column, label: 'E-mail' }),
        sortingFn: 'alphanumeric',
        cell: ({ row }) => row.getValue('email'),
        meta: {
            class: {
                th: 'w-80 text-center',
                td: 'truncate',
            },
        },
    },
    {
        accessorKey: 'created_at',
        header: ({ column }) => h(TableSortHeader, { column, label: 'Created at' }),
        sortingFn: 'text',
        cell: ({ row }) => {
            return moment(row.getValue('created_at')).format('YYYY-MM-DD HH:mm:ss')
        },
        meta: {
            class: {
                th: 'w-52 text-center',
                td: 'text-center',
            },
        },
    },
    {
        id: 'actions',
        header: 'Actions',
        meta: {
            class: {
                th: 'w-24',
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

const loadUsers = async () => {
    loading.value = true
    let response = await userService.getUsers()
    loading.value = false

    if (response.ok && response.data) {
        users.value = response.data
    }
}

const openEditUserPopup = (user: User) => {
    editedUser.value = user
    editUserPopup.value = true
}

onMounted(() => {
    loadUsers()
})
</script>

<template>
    <div class="h-full min-h-96 pt-4" data-fill-height>
        <CreateUserPopup v-model="createUserPopup" @user-created="loadUsers()" />
        <EditUserPopup v-model="editUserPopup" :user="editedUser" @user-updated="loadUsers()" />

        <div class="w-full max-h-full flex flex-col bg-elevated/50 rounded-lg p-4">
            <div class="w-full flex justify-end">
                <UButton
                    class="ml-1"
                    size="md"
                    color="primary"
                    @click="createUserPopup = true"
                    icon="i-lucide-user-plus"
                    :disabled="loading"
                    >Create</UButton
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
                :data="users ?? []"
                :columns="columns"
                class="mt-4"
                sticky
                :ui="{ base: 'table-fixed w-full min-w-4xl' }"
                :loading="loading"
                :pagination-options="paginationOptions"
            >
                <template #name-cell="{ row }">
                    <div class="flex items-center gap-2">
                        <span class="truncate">{{ row.original.name }}</span>
                        <UTooltip
                            v-if="row.original.is_admin"
                            text="Admin"
                            :content="{ side: 'top' }"
                        >
                            <span class="flex shrink-0" role="img" aria-label="Admin">
                                <UIcon
                                    name="i-lucide-shield-check"
                                    class="size-5 text-amber-500"
                                />
                            </span>
                        </UTooltip>
                    </div>
                </template>

                <!-- Actions -->
                <template #actions-cell="{ row }">
                    <UButton
                        icon="i-lucide-pen"
                        size="md"
                        color="primary"
                        variant="ghost"
                        aria-label="Edit user"
                        :disabled="loading"
                        @click="openEditUserPopup(row.original)"
                    />
                </template>
            </UTable>

            <TablePagination class="mt-4" :table="table?.tableApi" />
        </div>
    </div>
</template>
