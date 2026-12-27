<script setup lang="ts">
import type { TabsItem } from '@nuxt/ui'

const tabs = [
    {
        label: 'Users',
        icon: 'i-lucide-users',
        slot: 'users',
    },
    {
        label: 'Languages',
        icon: 'i-lucide-languages',
        slot: 'languages',
    },
    {
        label: 'Dictionaries',
        icon: 'i-lucide-book-a',
        slot: 'dictionaries',
    },
    {
        label: 'Fonts',
        icon: 'i-lucide-type-outline',
        slot: 'fonts',
    },
    {
        label: 'Api',
        icon: 'i-lucide-waypoints',
        slot: 'api',
    },
    {
        label: 'Reviews',
        icon: 'i-lucide-rotate-cw-fading-clock',
        slot: 'reviews',
    },
    {
        label: 'Backup',
        icon: 'i-lucide-database-backup',
        slot: 'backup',
    },
] satisfies TabsItem[]
</script>

<template>
    <ContentSpacer class="w-full flex flex-col has-data-fill-height:h-dvh">
        <UTabs class="flex-1 min-h-0" :items="tabs" size="lg" :ui="{ content: 'flex-1 min-h-0' }">
            <template #users>
                <Users />
            </template>

            <template #languages>
                <Languages />
            </template>

            <template #dictionaries>
                <Dictionaries />
            </template>

            <template #fonts>
                <Fonts />
            </template>
        </UTabs>
    </ContentSpacer>
</template>
