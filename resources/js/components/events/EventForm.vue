<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ImagePlus, Trash2, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import OptionSelect from '@/components/app/OptionSelect.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { destroy, index, store, update } from '@/routes/admin/events';
import type { EditableEvent, EventFormOptions } from '@/types';

const props = defineProps<
    EventFormOptions & {
        event?: EditableEvent;
        /** The day a new event starts on, from the calendar. */
        date?: string | null;
    }
>();

const form = useForm({
    title: '',
    description: '',
    location: '',
    all_day: false,
    starts_on: props.date ?? '',
    start_time: '10:00',
    ends_on: '',
    end_time: '12:00',
    visibility: 'members',
    ...props.event?.fields,
    cover: null as File | null,
    remove_cover: false,
    repeat: null as string | null,
    repeat_until: '',
});

const coverInput = ref<HTMLInputElement | null>(null);
const preview = ref<string | null>(null);
const coverUrl = computed(() =>
    form.remove_cover ? null : (preview.value ?? props.event?.coverUrl ?? null),
);

const pickCover = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    if (preview.value) {
        URL.revokeObjectURL(preview.value);
    }

    form.cover = file;
    form.remove_cover = false;
    preview.value = file ? URL.createObjectURL(file) : null;
};

const removeCover = () => {
    form.cover = null;
    form.remove_cover = true;
    preview.value = null;

    if (coverInput.value) {
        coverInput.value.value = '';
    }
};

onBeforeUnmount(() => {
    if (preview.value) {
        URL.revokeObjectURL(preview.value);
    }
});

const submit = () => {
    const options = { preserveScroll: true };

    if (props.event) {
        // Files only travel in POST bodies, so the update is spoofed as PUT.
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            update(props.event.id).url,
            options,
        );
    } else {
        form.post(store().url, options);
    }
};

const confirming = ref<'one' | 'following' | null>(null);

const remove = (following: boolean) => {
    if (props.event) {
        router.delete(
            destroy(props.event.id, {
                query: following ? { following: 1 } : {},
            }).url,
        );
    }
};
</script>

<template>
    <form
        class="grid gap-6 rounded-xl border bg-card p-5 lg:grid-cols-[1fr_18rem]"
        @submit.prevent="submit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2 sm:col-span-2">
                <Label for="title">Title</Label>
                <Input id="title" v-model="form.title" required />
                <InputError :message="form.errors.title" />
            </div>

            <div
                class="flex items-center gap-3 rounded-lg border bg-muted/30 p-3 sm:col-span-2"
            >
                <Checkbox
                    id="all_day"
                    :model-value="form.all_day"
                    @update:model-value="form.all_day = $event === true"
                />
                <Label for="all_day">All day</Label>
            </div>

            <div class="grid gap-2">
                <Label for="starts_on">Starts on</Label>
                <Input
                    id="starts_on"
                    v-model="form.starts_on"
                    type="date"
                    required
                />
                <InputError :message="form.errors.starts_on" />
            </div>
            <div v-if="!form.all_day" class="grid gap-2">
                <Label for="start_time">Start time</Label>
                <Input
                    id="start_time"
                    v-model="form.start_time"
                    type="time"
                    required
                />
                <InputError :message="form.errors.start_time" />
            </div>
            <div class="grid gap-2">
                <Label for="ends_on">Ends on (optional)</Label>
                <Input id="ends_on" v-model="form.ends_on" type="date" />
                <InputError :message="form.errors.ends_on" />
            </div>
            <div v-if="!form.all_day" class="grid gap-2">
                <Label for="end_time">End time (optional)</Label>
                <Input id="end_time" v-model="form.end_time" type="time" />
                <InputError :message="form.errors.end_time" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="location">Location</Label>
                <Input
                    id="location"
                    v-model="form.location"
                    placeholder="e.g. Parish Hall"
                />
                <InputError :message="form.errors.location" />
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <Label for="description">Description</Label>
                <Textarea
                    id="description"
                    v-model="form.description"
                    rows="4"
                />
                <InputError :message="form.errors.description" />
            </div>

            <div class="grid gap-2">
                <Label for="visibility">Who can see it</Label>
                <OptionSelect
                    id="visibility"
                    v-model="form.visibility"
                    :options="visibilities"
                />
                <InputError :message="form.errors.visibility" />
            </div>

            <template v-if="!event">
                <div class="grid gap-2">
                    <Label for="repeat">Repeat</Label>
                    <OptionSelect
                        id="repeat"
                        v-model="form.repeat"
                        :options="repeats"
                        none-label="Does not repeat"
                    />
                    <InputError :message="form.errors.repeat" />
                </div>
                <div v-if="form.repeat" class="grid gap-2 sm:col-start-2">
                    <Label for="repeat_until">Repeat until</Label>
                    <Input
                        id="repeat_until"
                        v-model="form.repeat_until"
                        type="date"
                        required
                    />
                    <InputError :message="form.errors.repeat_until" />
                </div>
            </template>
            <p
                v-else-if="event.inSeries"
                class="rounded-lg bg-muted px-3 py-2 text-sm text-muted-foreground sm:col-span-2"
            >
                This event is part of a repeating series. Changes here apply to
                this date only.
            </p>
        </div>

        <aside class="flex flex-col gap-3">
            <Label>Cover image</Label>
            <div
                class="relative flex aspect-video items-center justify-center overflow-hidden rounded-lg border bg-muted/40"
            >
                <img
                    v-if="coverUrl"
                    :src="coverUrl"
                    alt=""
                    class="size-full object-cover"
                />
                <ImagePlus v-else class="size-8 text-muted-foreground" />
            </div>
            <input
                ref="coverInput"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="hidden"
                @change="pickCover"
            />
            <div class="flex gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="coverInput?.click()"
                >
                    {{ coverUrl ? 'Change' : 'Add image' }}
                </Button>
                <Button
                    v-if="coverUrl"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="removeCover"
                >
                    <X class="size-4" /> Remove
                </Button>
            </div>
            <InputError :message="form.errors.cover" />
        </aside>

        <footer
            class="flex flex-wrap items-center gap-2 border-t pt-4 lg:col-span-2"
        >
            <template v-if="event">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="confirming = 'one'"
                >
                    <Trash2 class="size-4" /> Remove
                </Button>
                <Button
                    v-if="event.followingCount > 0"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="confirming = 'following'"
                >
                    Remove this and later dates
                </Button>
            </template>
            <div class="ml-auto flex gap-2">
                <Button variant="outline" type="button" as-child>
                    <a :href="index().url">Cancel</a>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    {{ event ? 'Save event' : 'Add to calendar' }}
                </Button>
            </div>
        </footer>

        <ConfirmDialog
            v-if="event"
            :open="confirming !== null"
            :title="
                confirming === 'following'
                    ? 'Remove this and later dates?'
                    : 'Remove this event?'
            "
            :description="
                confirming === 'following'
                    ? `This date and the ${event.followingCount} later dates of the series disappear from the calendar. Earlier dates stay.`
                    : 'It disappears from the calendar for staff and members.'
            "
            :confirm-label="
                confirming === 'following' ? 'Remove events' : 'Remove event'
            "
            destructive
            @update:open="!$event && (confirming = null)"
            @confirm="remove(confirming === 'following')"
        />
    </form>
</template>
