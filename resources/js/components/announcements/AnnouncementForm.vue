<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { FileText, Paperclip, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import OptionSelect from '@/components/app/OptionSelect.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatDayDate } from '@/lib/format';
import { index, show, store, update } from '@/routes/admin/announcements';
import type { AnnouncementFormOptions, EditableAnnouncement } from '@/types';

const props = defineProps<{
    options: AnnouncementFormOptions;
    announcement?: EditableAnnouncement;
}>();

const form = useForm({
    title: '',
    body: '',
    audience: 'everyone',
    society_id: null as string | null,
    community_id: null as string | null,
    priority: 'normal',
    is_pinned: false,
    email_members: false,
    timing: 'now',
    publish_on: '',
    publish_time: '',
    show_until: '',
    ...props.announcement?.fields,
    attachments: [] as File[],
    removed_attachments: [] as string[],
});

const isOut = computed(
    () =>
        props.announcement?.status === 'published' ||
        props.announcement?.status === 'expired',
);

const timings = computed(() => [
    { value: 'now', label: isOut.value ? 'Already published' : 'Publish now' },
    { value: 'schedule', label: 'Publish later' },
    { value: 'draft', label: isOut.value ? 'Back to draft' : 'Save as draft' },
]);

const submitLabel = computed(() => {
    if (form.timing === 'draft') {
        return 'Save draft';
    }

    if (form.timing === 'schedule') {
        return 'Schedule';
    }

    return isOut.value ? 'Save' : 'Publish';
});

const fileInput = ref<HTMLInputElement | null>(null);
const keptAttachments = computed(() =>
    (props.announcement?.attachments ?? []).filter(
        (attachment) => !form.removed_attachments.includes(attachment.uuid),
    ),
);
const canAttach = computed(
    () =>
        keptAttachments.value.length + form.attachments.length <
        props.options.maxAttachments,
);

// Laravel reports a file's error under its position, e.g. "attachments.0".
const attachmentError = computed(
    () =>
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('attachments'),
        )?.[1],
);

const addFiles = (event: Event) => {
    const input = event.target as HTMLInputElement;

    form.attachments = [...form.attachments, ...(input.files ?? [])];
    input.value = '';
};

const submit = () => {
    const options = { preserveScroll: true };

    if (props.announcement) {
        // Files only travel in POST bodies, so the update is spoofed as PUT.
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            update(props.announcement.id).url,
            options,
        );
    } else {
        form.post(store().url, options);
    }
};
</script>

<template>
    <form
        class="grid gap-6 rounded-xl border bg-card p-5 lg:grid-cols-[1fr_20rem]"
        @submit.prevent="submit"
    >
        <div class="flex flex-col gap-4">
            <div class="grid gap-2">
                <Label for="title">Title</Label>
                <Input
                    id="title"
                    v-model="form.title"
                    maxlength="255"
                    required
                />
                <InputError :message="form.errors.title" />
            </div>
            <div class="grid gap-2">
                <Label for="body">Text</Label>
                <Textarea id="body" v-model="form.body" rows="12" required />
                <InputError :message="form.errors.body" />
            </div>

            <div class="grid gap-2">
                <Label for="attachments">Attachments (optional)</Label>
                <ul
                    v-if="keptAttachments.length || form.attachments.length"
                    class="divide-y rounded-lg border text-sm"
                >
                    <li
                        v-for="attachment in keptAttachments"
                        :key="attachment.uuid"
                        class="flex items-center gap-2 px-3 py-2"
                    >
                        <FileText
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                        <span class="min-w-0 flex-1 truncate">{{
                            attachment.name
                        }}</span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :aria-label="`Remove ${attachment.name}`"
                            @click="
                                form.removed_attachments = [
                                    ...form.removed_attachments,
                                    attachment.uuid,
                                ]
                            "
                        >
                            <X class="size-4" />
                        </Button>
                    </li>
                    <li
                        v-for="(file, position) in form.attachments"
                        :key="`new-${position}-${file.name}`"
                        class="flex items-center gap-2 px-3 py-2"
                    >
                        <FileText
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                        <span class="min-w-0 flex-1 truncate">{{
                            file.name
                        }}</span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :aria-label="`Remove ${file.name}`"
                            @click="
                                form.attachments = form.attachments.filter(
                                    (_, other) => other !== position,
                                )
                            "
                        >
                            <X class="size-4" />
                        </Button>
                    </li>
                </ul>
                <input
                    id="attachments"
                    ref="fileInput"
                    type="file"
                    multiple
                    accept="application/pdf,image/jpeg,image/png,image/webp"
                    class="hidden"
                    @change="addFiles"
                />
                <div class="flex flex-wrap items-center gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="!canAttach"
                        @click="fileInput?.click()"
                    >
                        <Paperclip class="size-4" /> Add files
                    </Button>
                    <p class="text-xs text-muted-foreground">
                        Up to {{ options.maxAttachments }} PDFs or images, 10 MB
                        each.
                    </p>
                </div>
                <InputError :message="attachmentError" />
            </div>
        </div>

        <aside class="flex flex-col gap-4">
            <div class="grid gap-2">
                <Label for="audience">Who it is for</Label>
                <OptionSelect
                    id="audience"
                    v-model="form.audience"
                    :options="options.audiences"
                />
                <InputError :message="form.errors.audience" />
            </div>
            <div v-if="form.audience === 'society'" class="grid gap-2">
                <Label for="society_id">Society</Label>
                <OptionSelect
                    id="society_id"
                    v-model="form.society_id"
                    :options="options.societies"
                    placeholder="Choose a society"
                />
                <InputError :message="form.errors.society_id" />
            </div>
            <div v-if="form.audience === 'community'" class="grid gap-2">
                <Label for="community_id">Community</Label>
                <OptionSelect
                    id="community_id"
                    v-model="form.community_id"
                    :options="options.communities"
                    placeholder="Choose a community"
                />
                <InputError :message="form.errors.community_id" />
            </div>

            <div class="grid gap-2">
                <Label for="timing">When</Label>
                <OptionSelect
                    id="timing"
                    v-model="form.timing"
                    :options="timings"
                />
                <InputError :message="form.errors.timing" />
            </div>
            <div v-if="form.timing === 'schedule'" class="grid gap-2">
                <div class="grid grid-cols-2 gap-2">
                    <div class="grid gap-2">
                        <Label for="publish_on">Date</Label>
                        <Input
                            id="publish_on"
                            v-model="form.publish_on"
                            type="date"
                            required
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="publish_time">Time</Label>
                        <Input
                            id="publish_time"
                            v-model="form.publish_time"
                            type="time"
                            required
                        />
                    </div>
                </div>
                <InputError
                    :message="
                        form.errors.publish_on ?? form.errors.publish_time
                    "
                />
            </div>
            <div class="grid gap-2">
                <Label for="show_until">Last day shown (optional)</Label>
                <Input id="show_until" v-model="form.show_until" type="date" />
                <InputError :message="form.errors.show_until" />
            </div>

            <div class="grid gap-2">
                <Label for="priority">Priority</Label>
                <OptionSelect
                    id="priority"
                    v-model="form.priority"
                    :options="options.priorities"
                />
                <InputError :message="form.errors.priority" />
            </div>

            <div class="flex items-center gap-3">
                <Checkbox
                    id="is_pinned"
                    :model-value="form.is_pinned"
                    @update:model-value="form.is_pinned = $event === true"
                />
                <Label for="is_pinned">Pin to the top</Label>
            </div>

            <p
                v-if="announcement?.emailedOn"
                class="rounded-lg bg-muted px-3 py-2 text-sm text-muted-foreground"
            >
                Emailed on {{ formatDayDate(announcement.emailedOn) }}. Changes
                are not emailed again.
            </p>
            <div v-else class="flex items-start gap-3">
                <Checkbox
                    id="email_members"
                    class="mt-0.5"
                    :model-value="form.email_members"
                    @update:model-value="form.email_members = $event === true"
                />
                <div class="grid gap-1">
                    <Label for="email_members">Also email members</Label>
                    <p class="text-xs text-muted-foreground">
                        Sent once, when it is published, to those with a portal
                        account who agreed to be contacted.
                    </p>
                </div>
            </div>
        </aside>

        <footer class="flex justify-end gap-2 border-t pt-4 lg:col-span-2">
            <Button variant="outline" as-child>
                <Link :href="announcement ? show(announcement.id) : index()"
                    >Cancel</Link
                >
            </Button>
            <Button type="submit" :disabled="form.processing">{{
                submitLabel
            }}</Button>
        </footer>
    </form>
</template>
