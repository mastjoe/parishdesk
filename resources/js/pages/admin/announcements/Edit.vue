<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import AnnouncementForm from '@/components/announcements/AnnouncementForm.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { edit, index, show } from '@/routes/admin/announcements';
import type { AnnouncementFormOptions, EditableAnnouncement } from '@/types';

const props = defineProps<
    AnnouncementFormOptions & { announcement: EditableAnnouncement }
>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Announcements', href: index() },
        { title: props.announcement.title, href: show(props.announcement.id) },
        { title: 'Edit', href: edit(props.announcement.id) },
    ],
});
</script>

<template>
    <Head :title="`Edit ${announcement.title}`" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Edit announcement"
            description="Members see the changes as soon as you save."
        />
        <AnnouncementForm
            :announcement="announcement"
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
