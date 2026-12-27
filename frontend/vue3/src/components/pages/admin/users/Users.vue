<script setup lang="ts">
import UserService from '@services/users/UserService'
import { computed, onMounted, ref, watch } from 'vue'
import moment from 'moment'

import type { User } from '@lctypes/User'
import type { TableColumn } from '@nuxt/ui'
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
        header: 'Name',
        cell: ({ row }) => row.getValue('name'),
        meta: {
            class: {
                th: 'text-center',
            },
        },
    },
    {
        accessorKey: 'email',
        header: 'E-mail',
        cell: ({ row }) => row.getValue('email'),
        meta: {
            class: {
                th: 'text-center',
            },
        },
    },
    {
        accessorKey: 'is_admin',
        header: 'Admin',
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        accessorKey: 'created_at',
        header: 'Created at',
        cell: ({ row }) => {
            return moment(row.getValue('created_at')).format('YYYY-MM-DD HH:mm:ss')
        },
        meta: {
            class: {
                th: 'text-center',
                td: 'text-center',
            },
        },
    },
    {
        id: 'actions',
        header: 'Actions',
        meta: {
            class: {
                th: 'w-px',
            },
        },
    },
]

// pagination
const itemsPerPage = ref<number>(10)
const page = ref<number>(1)

const filteredUsers = computed(() => {
    const term = search.value.trim().toLowerCase()

    return (users.value ?? []).filter(user =>
        [user.name, user.email, user.created_at].some(value =>
            String(value).toLowerCase().includes(term)
        )
    )
})

const paginatedUsers = computed(() => {
    const start = (page.value - 1) * itemsPerPage.value

    return filteredUsers.value.slice(start, start + itemsPerPage.value)
})

watch(search, () => {
    page.value = 1
})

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
                :data="paginatedUsers"
                :columns="columns"
                class="mt-4"
                sticky
                :loading="loading"
            >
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

                <!-- Admin -->
                <template #is_admin-cell="{ row }">
                    <div class="w-full mx-auto flex justify-center">
                        <UIcon
                            v-if="row.original.is_admin"
                            name="i-lucide-shield-check"
                            class="size-6 text-amber-500"
                        />
                    </div>
                </template>
            </UTable>

            <TablePagination
                v-model:page="page"
                v-model:items-per-page="itemsPerPage"
                class="mt-4"
                :total="filteredUsers.length"
            />
        </div>
    </div>
</template>
