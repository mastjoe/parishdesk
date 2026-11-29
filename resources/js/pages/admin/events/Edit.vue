<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import EventForm from '@/components/events/EventForm.vue';
import { edit, index } from '@/routes/admin/events';
import type { EditableEvent, EventFormOptions } from '@/types';

const props = defineProps<EventFormOptions & { event: EditableEvent }>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Events', href: index() },
        { title: props.event.title, href: edit(props.event.id) },
    ],
});
</script>

<template>
    <Head :title="`Edit ${event.title}`" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Edit event"
            description="Times are in the parish time zone."
        />
        <EventForm
            :event="event"
            :visibilities="visibilities"
            :repeats="repeats"
        />
    </div>
</template>
