<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Paperclip, Pin } from '@lucide/vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { announcementPriorityTone } from '@/lib/announcements';
import { formatDayDate } from '@/lib/format';
import { show } from '@/routes/portal/announcements';
import type { MemberAnnouncement } from '@/types';

defineProps<{
    announcement: MemberAnnouncement;
}>();
</script>

<template>
    <Link
        :href="show(announcement.id)"
        class="group flex flex-col gap-2 rounded-2xl border bg-card p-5 transition-shadow hover:shadow-md"
    >
        <div class="flex flex-wrap items-center gap-1.5">
            <StatusBadge v-if="!announcement.isRead" tone="primary"
                >New</StatusBadge
            >
            <StatusBadge
                v-if="announcement.priority !== 'normal'"
                :tone="announcementPriorityTone[announcement.priority]"
                >{{ announcement.priorityLabel }}</StatusBadge
            >
            <StatusBadge v-if="announcement.isPinned">
                <Pin class="size-3" /> Pinned
            </StatusBadge>
        </div>
        <p
            class="group-hover:underline"
            :class="announcement.isRead ? 'font-medium' : 'font-semibold'"
        >
            {{ announcement.title }}
        </p>
        <p class="line-clamp-2 text-sm text-muted-foreground">
            {{ announcement.body }}
        </p>
        <p
            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
        >
            <span>{{ formatDayDate(announcement.publishOn) }}</span>
            <span>{{ announcement.audienceLabel }}</span>
            <span
                v-if="announcement.attachmentsCount"
                class="flex items-center gap-1"
            >
                <Paperclip class="size-3" />
                {{ announcement.attachmentsCount }}
                {{ announcement.attachmentsCount === 1 ? 'file' : 'files' }}
            </span>
        </p>
    </Link>
</template>
