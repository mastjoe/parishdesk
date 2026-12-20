<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import AttachmentList from '@/components/announcements/AttachmentList.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { announcementPriorityTone } from '@/lib/announcements';
import { formatDayDate } from '@/lib/format';
import { index } from '@/routes/portal/announcements';
import { show as attachmentShow } from '@/routes/portal/announcements/attachments';
import type { AnnouncementAttachment, MemberAnnouncement } from '@/types';

const props = defineProps<{
    announcement: MemberAnnouncement;
    attachments: AnnouncementAttachment[];
}>();

const attachmentUrl = (attachment: AnnouncementAttachment) =>
    attachmentShow.url({
        announcement: props.announcement.id,
        attachment: attachment.uuid,
    });
</script>

<template>
    <Head :title="announcement.title" />

    <div class="flex flex-col gap-4">
        <Link
            :href="index()"
            class="inline-flex items-center gap-1 self-start text-sm text-muted-foreground hover:text-foreground"
        >
            <ChevronLeft class="size-4" /> All announcements
        </Link>

        <article
            class="flex flex-col gap-5 rounded-2xl border bg-card p-5 md:p-8"
        >
            <header class="flex flex-col items-start gap-2">
                <StatusBadge
                    v-if="announcement.priority !== 'normal'"
                    :tone="announcementPriorityTone[announcement.priority]"
                    >{{ announcement.priorityLabel }}</StatusBadge
                >
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ announcement.title }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ formatDayDate(announcement.publishOn) }} ·
                    {{ announcement.audienceLabel }}
                </p>
            </header>
            <p class="leading-relaxed break-words whitespace-pre-line">
                {{ announcement.body }}
            </p>
            <AttachmentList
                v-if="attachments.length"
                :attachments="attachments"
                :url-for="attachmentUrl"
            />
        </article>
    </div>
</template>
