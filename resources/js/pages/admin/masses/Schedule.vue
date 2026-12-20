<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Church, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import OptionSelect from '@/components/app/OptionSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, store, update } from '@/routes/admin/masses';
import type { MassScheduleRow, Option } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Mass times', href: index() }],
    },
});

const props = defineProps<{
    masses: MassScheduleRow[];
    days: Option[];
}>();

const byDay = computed(() =>
    props.days
        .map((day) => ({
            ...day,
            masses: props.masses.filter(
                (mass) => String(mass.dayOfWeek) === day.value,
            ),
        }))
        .filter((day) => day.masses.length > 0),
);

const editing = ref<MassScheduleRow | 'new' | null>(null);

const form = useForm({
    day_of_week: '0' as string | null,
    time: '07:00',
    language: '',
    location: '',
    notes: '',
    is_active: true,
});

const open = (mass: MassScheduleRow | 'new') => {
    form.clearErrors();
    form.defaults(
        mass === 'new'
            ? {
                  day_of_week: '0',
                  time: '07:00',
                  language: '',
                  location: '',
                  notes: '',
                  is_active: true,
              }
            : {
                  day_of_week: String(mass.dayOfWeek),
                  time: mass.time,
                  language: mass.language ?? '',
                  location: mass.location ?? '',
                  notes: mass.notes ?? '',
                  is_active: mass.isActive,
              },
    );
    form.reset();
    editing.value = mass;
};

const save = () => {
    const target =
        editing.value === 'new' || editing.value === null
            ? store()
            : update(editing.value.id);

    form.submit(target, {
        preserveScroll: true,
        onSuccess: () => (editing.value = null),
    });
};

const removing = ref<MassScheduleRow | null>(null);

const remove = () => {
    if (removing.value) {
        router.delete(destroy(removing.value.id).url, {
            preserveScroll: true,
            onFinish: () => (removing.value = null),
        });
    }
};
</script>

<template>
    <Head title="Mass times" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Mass times"
            description="The Masses celebrated every week. Members see them in the portal and choose one when booking an intention."
        >
            <template #actions>
                <Button @click="open('new')">
                    <Plus class="size-4" /> Add Mass
                </Button>
            </template>
        </PageHeader>

        <form
            v-if="editing"
            class="grid gap-4 rounded-xl border bg-card p-5 sm:grid-cols-3"
            @submit.prevent="save"
        >
            <h2 class="font-semibold sm:col-span-3">
                {{ editing === 'new' ? 'Add a Mass' : 'Edit Mass' }}
            </h2>
            <div class="grid gap-2">
                <Label for="day_of_week">Day</Label>
                <OptionSelect
                    id="day_of_week"
                    v-model="form.day_of_week"
                    :options="days"
                />
                <InputError :message="form.errors.day_of_week" />
            </div>
            <div class="grid gap-2">
                <Label for="time">Time</Label>
                <Input id="time" v-model="form.time" type="time" required />
                <InputError :message="form.errors.time" />
            </div>
            <div class="grid gap-2">
                <Label for="language">Language</Label>
                <Input
                    id="language"
                    v-model="form.language"
                    placeholder="e.g. English, Igbo"
                />
                <InputError :message="form.errors.language" />
            </div>
            <div class="grid gap-2">
                <Label for="location">Location (optional)</Label>
                <Input
                    id="location"
                    v-model="form.location"
                    placeholder="e.g. Outstation chapel"
                />
                <InputError :message="form.errors.location" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="notes">Notes (optional)</Label>
                <Input
                    id="notes"
                    v-model="form.notes"
                    placeholder="e.g. Children's Mass"
                />
                <InputError :message="form.errors.notes" />
            </div>
            <div class="flex items-center gap-3 sm:col-span-3">
                <Checkbox
                    id="is_active"
                    :model-value="form.is_active"
                    @update:model-value="form.is_active = $event === true"
                />
                <Label for="is_active"
                    >Celebrated now (untick to pause it without losing
                    it)</Label
                >
            </div>
            <div class="flex justify-end gap-2 sm:col-span-3">
                <Button variant="outline" type="button" @click="editing = null"
                    >Cancel</Button
                >
                <Button type="submit" :disabled="form.processing">Save</Button>
            </div>
        </form>

        <EmptyState
            v-if="masses.length === 0 && !editing"
            :icon="Church"
            title="No Mass times yet"
            description="Add the Masses celebrated every week."
        />

        <section
            v-for="day in byDay"
            :key="day.value"
            class="overflow-hidden rounded-xl border bg-card"
        >
            <h2 class="border-b bg-muted/40 px-5 py-2.5 text-sm font-semibold">
                {{ day.label }}
            </h2>
            <ul class="divide-y">
                <li
                    v-for="mass in day.masses"
                    :key="mass.id"
                    class="flex flex-wrap items-center gap-3 px-5 py-3"
                >
                    <span class="w-14 font-semibold tabular-nums">{{
                        mass.time
                    }}</span>
                    <div class="min-w-0 flex-1 text-sm">
                        <p>{{ mass.language ?? 'Mass' }}</p>
                        <p
                            v-if="mass.location || mass.notes"
                            class="text-muted-foreground"
                        >
                            {{
                                [mass.location, mass.notes]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                    </div>
                    <StatusBadge v-if="!mass.isActive" tone="slate"
                        >Paused</StatusBadge
                    >
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Edit"
                        @click="open(mass)"
                    >
                        <Pencil class="size-4" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Remove"
                        @click="removing = mass"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </li>
            </ul>
        </section>

        <ConfirmDialog
            :open="removing !== null"
            :title="`Remove ${removing?.label}?`"
            description="Intentions already booked for this Mass keep their date. To stop it for a while, untick 'Celebrated now' instead."
            confirm-label="Remove"
            destructive
            @update:open="!$event && (removing = null)"
            @confirm="remove"
        />
    </div>
</template>
