<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import SocietyForm from '@/components/societies/SocietyForm.vue';
import { create, index } from '@/routes/admin/societies';
import type { Option } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Societies', href: index() },
            { title: 'New society', href: create() },
        ],
    },
});

defineProps<{
    categories: Option[];
}>();
</script>

<template>
    <Head title="New society" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="New society"
            description="A pious society, choir, council, committee or ministry of the parish."
        />
        <SocietyForm :options="{ categories }" />
    </div>
</template>
