<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { Pencil, Pin, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AttachmentList from '@/components/announcements/AttachmentList.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    announcementPriorityTone,
    announcementStatusTone,
} from '@/lib/announcements';
import { formatDayDate } from '@/lib/format';
import { destroy, edit, index, show } from '@/routes/admin/announcements';
import { show as attachmentShow } from '@/routes/admin/announcements/attachments';
import type { AnnouncementAttachment, AnnouncementRow } from '@/types';

const props = defineProps<{
    announcement: AnnouncementRow;
    attachments: AnnouncementAttachment[];
    reads: { seen: number; total: number };
    can: { update: boolean; delete: boolean };
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Announcements', href: index() },
        { title: props.announcement.title, href: show(props.announcement.id) },
    ],
});

const confirming = ref(false);

const seenPercent = computed(() =>
    props.reads.total
        ? Math.round((props.reads.seen / props.reads.total) * 100)
        : 0,
);

const emailState = computed(() => {
    const { emailMembers, emailedOn, status } = props.announcement;

    if (emailedOn) {
        return `Sent ${formatDayDate(emailedOn)}`;
    }

    if (!emailMembers) {
        return 'Not emailed';
    }

    return status === 'published'
        ? 'Going out shortly'
        : status === 'expired'
          ? 'Not sent before it expired'
          : 'When it is published';
});

const details = computed(() => [
    { label: 'For', value: props.announcement.audienceLabel },
    {
        label:
            props.announcement.status === 'scheduled'
                ? 'Goes out'
                : 'Published',
        value: props.announcement.publishOn
            ? `${formatDayDate(props.announcement.publishOn)}, ${props.announcement.publishTime}`
            : 'Not yet',
    },
    {
        label: 'Last day shown',
        value: props.announcement.lastDay
            ? formatDayDate(props.announcement.lastDay)
            : 'No end date',
    },
    { label: 'Email', value: emailState.value },
    { label: 'Written by', value: props.announcement.author ?? '—' },
]);

const attachmentUrl = (attachment: AnnouncementAttachment) =>
    attachmentShow.url({
        announcement: props.announcement.id,
        attachment: attachment.uuid,
    });
</script>

<template>
    <Head :title="announcement.title" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader :title="announcement.title">
            <template #actions>
                <Button v-if="can.update" variant="outline" as-child>
                    <Link :href="edit(announcement.id)">
                        <Pencil class="size-4" /> Edit
                    </Link>
                </Button>
                <Button
                    v-if="can.delete"
                    variant="ghost"
                    @click="confirming = true"
                >
                    <Trash2 class="size-4" /> Remove
                </Button>
            </template>
        </PageHeader>

        <div class="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
            <article
                class="flex flex-col gap-5 rounded-xl border bg-card p-5 md:p-6"
            >
                <div class="flex flex-wrap gap-1.5">
                    <StatusBadge
                        :tone="announcementStatusTone[announcement.status]"
                        >{{ announcement.statusLabel }}</StatusBadge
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
                <p class="leading-relaxed break-words whitespace-pre-line">
                    {{ announcement.body }}
                </p>
                <AttachmentList
                    v-if="attachments.length"
                    :attachments="attachments"
                    :url-for="attachmentUrl"
                />
            </article>

            <aside class="flex flex-col gap-4">
                <section class="rounded-xl border bg-card p-5">
                    <h2 class="text-sm text-muted-foreground">Seen by</h2>
                    <p class="mt-1 text-2xl font-semibold tabular-nums">
                        {{ reads.seen }}
                        <span
                            class="text-base font-normal text-muted-foreground"
                            >of {{ reads.total }}</span
                        >
                    </p>
                    <div
                        class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            class="h-full rounded-full bg-primary"
                            :style="{ width: `${seenPercent}%` }"
                        />
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground">
                        Members it is for who have a portal account and opened
                        it there.
                    </p>
                </section>
                <dl class="divide-y rounded-xl border bg-card px-5 text-sm">
                    <div
                        v-for="detail in details"
                        :key="detail.label"
                        class="flex justify-between gap-4 py-3"
                    >
                        <dt class="text-muted-foreground">
                            {{ detail.label }}
                        </dt>
                        <dd class="text-right">{{ detail.value }}</dd>
                    </div>
                </dl>
            </aside>
        </div>

        <ConfirmDialog
            v-model:open="confirming"
            title="Remove this announcement?"
            description="Members no longer see it. Emails already sent cannot be taken back."
            confirm-label="Remove announcement"
            destructive
            @confirm="router.delete(destroy(announcement.id).url)"
        />
    </div>
</template>
