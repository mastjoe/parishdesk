<script setup lang="ts">
import { FileText, ImageIcon } from '@lucide/vue';
import type { AnnouncementAttachment } from '@/types';

defineProps<{
    attachments: AnnouncementAttachment[];
    /** Get the address that opens a file, for staff or for members. */
    urlFor: (attachment: AnnouncementAttachment) => string;
}>();
</script>

<template>
    <ul class="grid gap-2 sm:grid-cols-2">
        <li v-for="attachment in attachments" :key="attachment.uuid">
            <a
                :href="urlFor(attachment)"
                target="_blank"
                rel="noopener"
                class="flex items-center gap-3 rounded-xl border p-3 transition-colors hover:bg-muted/50"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                >
                    <component
                        :is="attachment.isImage ? ImageIcon : FileText"
                        class="size-4"
                    />
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-medium">{{
                        attachment.name
                    }}</span>
                    <span class="text-xs text-muted-foreground">{{
                        attachment.size
                    }}</span>
                </span>
            </a>
        </li>
    </ul>
</template>
