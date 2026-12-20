<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import EventForm from '@/components/events/EventForm.vue';
import { create, index } from '@/routes/admin/events';
import type { EventFormOptions } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Events', href: index() },
            { title: 'New event', href: create() },
        ],
    },
});

defineProps<EventFormOptions & { date: string | null }>();
</script>

<template>
    <Head title="New event" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="New event"
            description="Add something happening in the parish to the calendar. Times are in the parish time zone."
        />
        <EventForm
            :visibilities="visibilities"
            :repeats="repeats"
            :date="date"
        />
    </div>
</template>
