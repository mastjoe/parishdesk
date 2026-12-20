<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AnnouncementForm from '@/components/announcements/AnnouncementForm.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { create, index } from '@/routes/admin/announcements';
import type { AnnouncementFormOptions } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Announcements', href: index() },
            { title: 'New announcement', href: create() },
        ],
    },
});

defineProps<AnnouncementFormOptions>();
</script>

<template>
    <Head title="New announcement" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="New announcement"
            description="Members it is meant for read it in the portal."
        />
        <AnnouncementForm
            :options="{
                audiences,
                priorities,
                societies,
                communities,
                maxAttachments,
            }"
        />
    </div>
</template>
