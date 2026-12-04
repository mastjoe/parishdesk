<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { CalendarClock, HeartHandshake, Sparkles } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import OptionSelect from '@/components/app/OptionSelect.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { optionLabel } from '@/lib/people';
import { societyCategoryTone } from '@/lib/societies';
import { index, show, store, update } from '@/routes/admin/societies';
import type { SocietyFields, SocietyOptions } from '@/types';

const props = defineProps<{
    /** The society being edited; omit to create one. */
    society?: SocietyFields;
    options: SocietyOptions;
}>();

const form = useForm({
    name: props.society?.name ?? '',
    category: props.society?.category ?? ('pious_society' as string | null),
    description: props.society?.description ?? '',
    patron: props.society?.patron ?? '',
    meeting_schedule: props.society?.meeting_schedule ?? '',
    is_active: props.society?.is_active ?? true,
});

const submit = () => {
    if (props.society) {
        form.submit(update(props.society.id));
    } else {
        form.submit(store());
    }
};
</script>

<template>
    <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
        <div class="flex flex-col gap-6 lg:col-span-2">
            <section class="rounded-xl border bg-card">
                <header class="border-b px-5 py-4">
                    <h2 class="font-semibold">Society</h2>
                    <p class="text-sm text-muted-foreground">
                        Its name and the kind of group it is. Councils and
                        committees are kept here too.
                    </p>
                </header>
                <div class="grid gap-4 p-5 sm:grid-cols-3">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="society-name">Name</Label>
                        <Input
                            id="society-name"
                            v-model="form.name"
                            placeholder="Catholic Women Organisation"
                            required
                            autofocus
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="society-category">Category</Label>
                        <OptionSelect
                            id="society-category"
                            v-model="form.category"
                            :options="options.categories"
                        />
                        <InputError :message="form.errors.category" />
                    </div>
                    <div class="grid gap-2 sm:col-span-3">
                        <Label for="society-description">Description</Label>
                        <Textarea
                            id="society-description"
                            v-model="form.description"
                            rows="4"
                            placeholder="What the society does and who can join…"
                        />
                        <InputError :message="form.errors.description" />
                    </div>
                </div>
            </section>

            <section class="rounded-xl border bg-card">
                <header class="border-b px-5 py-4">
                    <h2 class="font-semibold">Patron and meetings</h2>
                    <p class="text-sm text-muted-foreground">
                        Shown to members in the portal.
                    </p>
                </header>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="society-patron">Patron saint</Label>
                        <Input
                            id="society-patron"
                            v-model="form.patron"
                            placeholder="St. Anne"
                        />
                        <InputError :message="form.errors.patron" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="society-meetings">Meeting times</Label>
                        <Input
                            id="society-meetings"
                            v-model="form.meeting_schedule"
                            placeholder="Second Sunday of the month, after the 10am Mass"
                        />
                        <InputError :message="form.errors.meeting_schedule" />
                    </div>
                    <div
                        class="flex items-start gap-3 rounded-lg border bg-muted/30 p-3 sm:col-span-2"
                    >
                        <Checkbox
                            id="society-active"
                            :model-value="form.is_active"
                            class="mt-0.5"
                            @update:model-value="
                                form.is_active = $event === true
                            "
                        />
                        <div class="grid gap-1">
                            <Label for="society-active">Active</Label>
                            <p class="text-xs text-muted-foreground">
                                Untick when the society no longer meets. Its
                                members and leadership history are kept.
                            </p>
                            <InputError :message="form.errors.is_active" />
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Live preview -->
        <aside class="flex flex-col gap-4">
            <section
                class="relative isolate overflow-hidden rounded-xl border bg-card p-5"
            >
                <div
                    class="pointer-events-none absolute -top-12 -right-12 -z-10 size-36 rounded-full bg-primary/15 blur-2xl"
                />
                <p
                    class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                >
                    Preview
                </p>
                <div class="mt-3 flex items-center gap-3">
                    <span
                        class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    >
                        <HeartHandshake class="size-6" />
                    </span>
                    <div class="min-w-0 space-y-1">
                        <p class="truncate font-semibold">
                            {{ form.name || 'Society name' }}
                        </p>
                        <div class="flex flex-wrap gap-1">
                            <StatusBadge
                                v-if="form.category"
                                :tone="societyCategoryTone[form.category]"
                            >
                                {{
                                    optionLabel(
                                        options.categories,
                                        form.category,
                                    )
                                }}
                            </StatusBadge>
                            <StatusBadge v-if="!form.is_active"
                                >Inactive</StatusBadge
                            >
                        </div>
                    </div>
                </div>
                <p
                    v-if="form.description"
                    class="mt-4 line-clamp-3 text-sm text-muted-foreground"
                >
                    {{ form.description }}
                </p>
                <ul
                    v-if="form.patron || form.meeting_schedule"
                    class="mt-4 flex flex-col gap-2 border-t pt-4 text-sm text-muted-foreground"
                >
                    <li v-if="form.patron" class="flex items-center gap-2">
                        <Sparkles class="size-4 shrink-0" />
                        {{ form.patron }}
                    </li>
                    <li
                        v-if="form.meeting_schedule"
                        class="flex items-center gap-2"
                    >
                        <CalendarClock class="size-4 shrink-0" />
                        {{ form.meeting_schedule }}
                    </li>
                </ul>
            </section>
            <p v-if="!society" class="px-1 text-xs text-muted-foreground">
                The society starts with the offices of President, Vice
                President, Secretary, Financial Secretary and Treasurer. You can
                rename or remove them afterwards.
            </p>
        </aside>

        <div
            class="sticky bottom-0 -mx-4 flex justify-end gap-2 border-t bg-background/90 px-4 py-3 backdrop-blur md:-mx-6 md:px-6 lg:col-span-3"
        >
            <Button variant="outline" as-child>
                <Link :href="society ? show(society.id) : index()">Cancel</Link>
            </Button>
            <Button type="submit" :disabled="form.processing">
                {{ society ? 'Save society' : 'Create society' }}
            </Button>
        </div>
    </form>
</template>
