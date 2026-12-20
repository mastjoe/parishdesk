<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Megaphone } from '@lucide/vue';
import AnnouncementCard from '@/components/announcements/AnnouncementCard.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import Pagination from '@/components/app/Pagination.vue';
import type { MemberAnnouncement, Paginated } from '@/types';

defineProps<{
    announcements: Paginated<MemberAnnouncement>;
}>();
</script>

<template>
    <Head title="Announcements" />

    <div class="flex flex-col gap-6">
        <section
            class="relative overflow-hidden rounded-2xl bg-primary p-6 text-primary-foreground"
        >
            <div
                class="pointer-events-none absolute -top-12 -right-12 size-44 rounded-full bg-primary-foreground/10"
            />
            <Megaphone class="size-6 opacity-80" />
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                Announcements
            </h1>
            <p class="mt-1 text-sm opacity-80">
                News from the parish, your societies and your community.
            </p>
        </section>

        <template v-if="announcements.data.length">
            <div class="flex flex-col gap-3">
                <AnnouncementCard
                    v-for="announcement in announcements.data"
                    :key="announcement.id"
                    :announcement="announcement"
                />
            </div>
            <Pagination
                v-if="announcements.last_page > 1"
                :paginator="announcements"
            />
        </template>
        <EmptyState
            v-else
            :icon="Megaphone"
            title="No announcements yet"
            description="Parish announcements show up here as soon as they are published."
            class="bg-card"
        />
    </div>
</template>
