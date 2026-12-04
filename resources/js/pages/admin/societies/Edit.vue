<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import PageHeader from '@/components/app/PageHeader.vue';
import SocietyForm from '@/components/societies/SocietyForm.vue';
import { edit, index, show } from '@/routes/admin/societies';
import type { Option, SocietyFields } from '@/types';

const props = defineProps<{
    society: SocietyFields;
    categories: Option[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Societies', href: index() },
        { title: props.society.name, href: show(props.society.id) },
        { title: 'Edit', href: edit(props.society.id) },
    ],
});
</script>

<template>
    <Head :title="`Edit ${society.name}`" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="`Edit ${society.name}`"
            description="Change the society's details. Members and offices are kept on its page."
        />
        <SocietyForm :society="society" :options="{ categories }" />
    </div>
</template>
