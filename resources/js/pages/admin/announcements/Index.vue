<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Mail, Megaphone, Pin, Plus } from '@lucide/vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { announcementPriorityTone } from '@/lib/announcements';
import { formatDayDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/admin/announcements';
import type { AnnouncementRow, AnnouncementStatus, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Announcements', href: index() }],
    },
});

defineProps<{
    status: AnnouncementStatus;
    counts: Record<AnnouncementStatus, number>;
    announcements: Paginated<AnnouncementRow>;
    can: { manage: boolean };
}>();

const tabs: { key: AnnouncementStatus; label: string; empty: string }[] = [
    {
        key: 'published',
        label: 'Published',
        empty: 'Announcements members can read now show up here.',
    },
    {
        key: 'scheduled',
        label: 'Scheduled',
        empty: 'Announcements set to go out later show up here.',
    },
    {
        key: 'draft',
        label: 'Drafts',
        empty: 'Announcements you have not finished show up here.',
    },
    {
        key: 'expired',
        label: 'Expired',
        empty: 'Announcements past their last day show up here.',
    },
];

const timing = (announcement: AnnouncementRow) => {
    const day = formatDayDate(announcement.publishOn);

    switch (announcement.status) {
        case 'draft':
            return 'Not published';
        case 'scheduled':
            return `Goes out ${day}, ${announcement.publishTime}`;
        case 'expired':
            return `Shown until ${formatDayDate(announcement.lastDay)}`;
        default:
            return `Published ${day}`;
    }
};
</script>

<template>
    <Head title="Announcements" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Announcements"
            description="News from the parish office to all members, a society or a community."
        >
            <template v-if="can.manage" #actions>
                <Button as-child>
                    <Link :href="create()">
                        <Plus class="size-4" /> New announcement
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <nav class="flex gap-1 overflow-x-auto border-b" aria-label="Status">
            <Link
                v-for="tab in tabs"
                :key="tab.key"
                :href="index({ query: { status: tab.key } })"
                :aria-current="tab.key === status ? 'page' : undefined"
                :class="
                    cn(
                        '-mb-px flex items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap',
                        tab.key === status
                            ? 'border-primary text-foreground'
                            : 'border-transparent text-muted-foreground hover:text-foreground',
                    )
                "
            >
                {{ tab.label }}
                <span class="text-xs text-muted-foreground tabular-nums">{{
                    counts[tab.key]
                }}</span>
            </Link>
        </nav>

        <EmptyState
            v-if="announcements.data.length === 0"
            :icon="Megaphone"
            title="Nothing here"
            :description="tabs.find((tab) => tab.key === status)?.empty"
        />
        <template v-else>
            <ul class="divide-y rounded-xl border bg-card">
                <li
                    v-for="announcement in announcements.data"
                    :key="announcement.id"
                >
                    <Link
                        :href="show(announcement.id)"
                        class="flex flex-col gap-1.5 px-5 py-4 transition-colors hover:bg-muted/50"
                    >
                        <span class="flex flex-wrap items-center gap-2">
                            <Pin
                                v-if="announcement.isPinned"
                                class="size-4 text-primary"
                                aria-label="Pinned"
                            />
                            <span class="font-medium">{{
                                announcement.title
                            }}</span>
                            <StatusBadge
                                v-if="announcement.priority !== 'normal'"
                                :tone="
                                    announcementPriorityTone[
                                        announcement.priority
                                    ]
                                "
                                >{{ announcement.priorityLabel }}</StatusBadge
                            >
                        </span>
                        <span
                            class="line-clamp-1 text-sm text-muted-foreground"
                            >{{ announcement.body }}</span
                        >
                        <span
                            class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground"
                        >
                            <span>{{ timing(announcement) }}</span>
                            <span>{{ announcement.audienceLabel }}</span>
                            <span v-if="announcement.author">{{
                                announcement.author
                            }}</span>
                            <span
                                v-if="announcement.emailMembers"
                                class="flex items-center gap-1"
                            >
                                <Mail class="size-3" />
                                {{
                                    announcement.emailedOn
                                        ? 'Emailed'
                                        : 'Will be emailed'
                                }}
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>
            <Pagination :paginator="announcements" />
        </template>
    </div>
</template>
