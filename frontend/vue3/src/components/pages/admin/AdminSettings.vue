<script setup lang="ts">
import { ref } from 'vue'

import type { TabsItem } from '@nuxt/ui'

const tabs = [
    {
        label: 'Users',
        icon: 'i-lucide-users',
        value: 'users',
    },
    {
        label: 'Languages',
        icon: 'i-lucide-languages',
        value: 'languages',
    },
    {
        label: 'Dictionaries',
        icon: 'i-lucide-book-a',
        value: 'dictionaries',
    },
    {
        label: 'Fonts',
        icon: 'i-lucide-type-outline',
        value: 'fonts',
    },
    {
        label: 'Api',
        icon: 'i-lucide-waypoints',
        value: 'api',
    },
    {
        label: 'Reviews',
        icon: 'i-lucide-rotate-cw-fading-clock',
        value: 'reviews',
    },
    {
        label: 'Backup',
        icon: 'i-lucide-database-backup',
        value: 'backup',
    },
] satisfies TabsItem[]

const activeTab = ref<string>('users')
</script>

<template>
    <ContentSpacer class="w-full flex flex-col has-data-fill-height:h-dvh">
        <UTabs v-model="activeTab" :items="tabs" :content="false" size="lg" />

        <div class="flex-1 min-h-0 mt-2">
            <Users v-if="activeTab === 'users'" />
            <Languages v-else-if="activeTab === 'languages'" />
            <Dictionaries v-else-if="activeTab === 'dictionaries'" />
            <Fonts v-else-if="activeTab === 'fonts'" />
            <ApiSettings v-else-if="activeTab === 'api'" />
            <ReviewSettings v-else-if="activeTab === 'reviews'" />
            <BackupSettings v-else-if="activeTab === 'backup'" />
        </div>
    </ContentSpacer>
</template>
