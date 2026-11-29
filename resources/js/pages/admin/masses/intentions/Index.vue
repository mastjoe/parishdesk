<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BookHeart, Check, Inbox, Plus, X } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import OptionSelect from '@/components/app/OptionSelect.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import RecordPicker from '@/components/app/RecordPicker.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatDayDate } from '@/lib/format';
import { massOptionsOn } from '@/lib/masses';
import { massIntentionTone } from '@/lib/sacraments';
import { cn } from '@/lib/utils';
import {
    cancel,
    index,
    offered,
    schedule,
    store,
} from '@/routes/admin/intentions';
import { members as lookupMembers } from '@/routes/admin/lookup';
import type {
    MassIntentionRow,
    MassScheduleRow,
    MemberSummary,
    Option,
    Paginated,
} from '@/types';

type Row = MassIntentionRow & { canHandle: boolean };
type Tab = 'requested' | 'scheduled' | 'closed';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Mass intentions', href: index() }],
    },
});

const props = defineProps<{
    intentions: Paginated<Row>;
    status: Tab;
    counts: { requested: number; scheduled: number };
    masses: MassScheduleRow[];
    types: Option[];
    today: string;
    can: { create: boolean };
}>();

const tabs: { key: Tab; label: string }[] = [
    { key: 'requested', label: 'Asked for' },
    { key: 'scheduled', label: 'Upcoming' },
    { key: 'closed', label: 'Past and cancelled' },
];

/** Group the upcoming list under each Mass, in date order. */
const groups = computed(() => {
    const list: { key: string; title: string; rows: Row[] }[] = [];

    for (const row of props.intentions.data) {
        const key = `${row.massDate}-${row.mass?.id ?? 'none'}`;
        const title = `${formatDayDate(row.massDate)}${row.mass ? `, ${row.mass.time}${row.mass.language ? ` ${row.mass.language}` : ''} Mass` : ', Mass time to be set'}`;
        const group = list.find((candidate) => candidate.key === key);

        if (group) {
            group.rows.push(row);
        } else {
            list.push({ key, title, rows: [row] });
        }
    }

    return list;
});

// Booking at the office
const booking = ref(false);
const bookForm = useForm({
    member_id: null as number | null,
    requester_name: '',
    type: 'thanksgiving' as string | null,
    intention: '',
    mass_date: props.today,
    mass_schedule_id: null as string | null,
    stipend: '',
});
const bookMasses = computed(() =>
    massOptionsOn(props.masses, bookForm.mass_date),
);
watch(
    () => bookForm.mass_date,
    () => (bookForm.mass_schedule_id = bookMasses.value[0]?.value ?? null),
    { immediate: true },
);
const pickMember = (member: MemberSummary | null) => {
    if (member) {
        bookForm.requester_name = '';
    }
};
const book = () =>
    bookForm.post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            bookForm.reset();
            booking.value = false;
        },
    });

// Scheduling and cancelling one intention
const scheduling = reactive<
    Record<number, { date: string; mass: string | null }>
>({});
const scheduleForm = useForm({
    mass_date: '',
    mass_schedule_id: null as string | null,
});
const startScheduling = (row: Row) => {
    const date = row.massDate >= props.today ? row.massDate : props.today;
    scheduling[row.id] = {
        date,
        mass: row.mass
            ? String(row.mass.id)
            : (massOptionsOn(props.masses, date)[0]?.value ?? null),
    };
};
const saveSchedule = (row: Row) => {
    scheduleForm.mass_date = scheduling[row.id].date;
    scheduleForm.mass_schedule_id = scheduling[row.id].mass;
    scheduleForm.submit(schedule(row.id), {
        preserveScroll: true,
        onSuccess: () => delete scheduling[row.id],
    });
};

const cancelling = reactive<Record<number, boolean>>({});
const cancelForm = useForm({ reason: '' });
const cancelId = ref<number | null>(null);
const saveCancel = (row: Row) => {
    cancelId.value = row.id;
    cancelForm.submit(cancel(row.id), {
        preserveScroll: true,
        onSuccess: () => {
            cancelForm.reset();
            delete cancelling[row.id];
        },
    });
};

const markOffered = (row: Row) =>
    router.post(offered(row.id).url, {}, { preserveScroll: true });
</script>

<template>
    <Head title="Mass intentions" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Mass intentions"
            description="Intentions booked at the office or asked for by members in the portal."
        >
            <template v-if="can.create" #actions>
                <Button @click="booking = !booking">
                    <Plus class="size-4" /> Book intention
                </Button>
            </template>
        </PageHeader>

        <form
            v-if="booking"
            class="grid gap-4 rounded-xl border bg-card p-5 sm:grid-cols-2"
            @submit.prevent="book"
        >
            <h2 class="font-semibold sm:col-span-2">Book an intention</h2>
            <div class="grid gap-2">
                <Label for="book-member">Member (optional)</Label>
                <RecordPicker
                    id="book-member"
                    v-model="bookForm.member_id"
                    :url="lookupMembers().url"
                    placeholder="Search members…"
                    :describe="(item: MemberSummary) => item.memberNo"
                    @select="pickMember"
                />
                <InputError :message="bookForm.errors.member_id" />
            </div>
            <div class="grid gap-2">
                <Label for="requester_name"
                    >Or the name of the person asking</Label
                >
                <Input
                    id="requester_name"
                    v-model="bookForm.requester_name"
                    :disabled="bookForm.member_id !== null"
                />
                <InputError :message="bookForm.errors.requester_name" />
            </div>
            <div class="grid gap-2">
                <Label for="type">For</Label>
                <OptionSelect
                    id="type"
                    v-model="bookForm.type"
                    :options="types"
                />
                <InputError :message="bookForm.errors.type" />
            </div>
            <div class="grid gap-2">
                <Label for="stipend">Stipend received (optional)</Label>
                <Input
                    id="stipend"
                    v-model="bookForm.stipend"
                    type="number"
                    min="0"
                    step="0.01"
                />
                <InputError :message="bookForm.errors.stipend" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="intention">Intention</Label>
                <Textarea
                    id="intention"
                    v-model="bookForm.intention"
                    rows="2"
                    placeholder="e.g. For the repose of the soul of Mr. John Okafor"
                />
                <InputError :message="bookForm.errors.intention" />
            </div>
            <div class="grid gap-2">
                <Label for="mass_date">Date</Label>
                <Input
                    id="mass_date"
                    v-model="bookForm.mass_date"
                    type="date"
                    :min="today"
                    required
                />
                <InputError :message="bookForm.errors.mass_date" />
            </div>
            <div class="grid gap-2">
                <Label for="mass_schedule_id">Mass</Label>
                <OptionSelect
                    id="mass_schedule_id"
                    v-model="bookForm.mass_schedule_id"
                    :options="bookMasses"
                    :placeholder="
                        bookMasses.length
                            ? 'Choose a Mass…'
                            : 'No Mass on that day'
                    "
                />
                <InputError :message="bookForm.errors.mass_schedule_id" />
            </div>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <Button variant="outline" type="button" @click="booking = false"
                    >Cancel</Button
                >
                <Button type="submit" :disabled="bookForm.processing"
                    >Book</Button
                >
            </div>
        </form>

        <nav class="inline-flex w-fit rounded-lg bg-muted p-[3px]">
            <Link
                v-for="tab in tabs"
                :key="tab.key"
                :href="index({ query: { status: tab.key } })"
                preserve-scroll
                :class="
                    cn(
                        'inline-flex items-center gap-1.5 rounded-md px-3 py-1 text-sm font-medium',
                        status === tab.key
                            ? 'bg-background shadow-sm'
                            : 'text-muted-foreground hover:text-foreground',
                    )
                "
            >
                {{ tab.label }}
                <span
                    v-if="tab.key !== 'closed' && counts[tab.key]"
                    class="rounded-full bg-primary px-1.5 text-xs text-primary-foreground tabular-nums"
                    >{{ counts[tab.key] }}</span
                >
            </Link>
        </nav>

        <EmptyState
            v-if="intentions.data.length === 0"
            :icon="status === 'requested' ? Inbox : BookHeart"
            :title="status === 'closed' ? 'Nothing here yet' : 'All caught up'"
            :description="
                status === 'requested'
                    ? 'No members are waiting for their intention to be scheduled.'
                    : status === 'scheduled'
                      ? 'No intentions are booked for the coming Masses.'
                      : undefined
            "
        />

        <section
            v-for="group in groups"
            :key="group.key"
            class="overflow-hidden rounded-xl border bg-card"
        >
            <h2 class="border-b bg-muted/40 px-5 py-2.5 text-sm font-semibold">
                {{ group.title }}
            </h2>
            <ul class="divide-y">
                <li
                    v-for="row in group.rows"
                    :key="row.id"
                    class="flex flex-col gap-3 px-5 py-4"
                >
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ row.intention }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{ row.typeLabel }} · asked by
                                {{ row.requesterName }}
                                <template v-if="row.fromPortal">
                                    in the portal</template
                                >
                                ·
                                <span class="tabular-nums">{{
                                    row.intentionNo
                                }}</span>
                                <template v-if="row.stipend">
                                    · {{ row.stipend }}</template
                                >
                            </p>
                            <p
                                v-if="row.cancelReason"
                                class="text-sm text-muted-foreground"
                            >
                                {{ row.cancelReason }}
                            </p>
                        </div>
                        <StatusBadge :tone="massIntentionTone[row.status]">{{
                            row.statusLabel
                        }}</StatusBadge>
                    </div>

                    <div v-if="row.canHandle" class="flex flex-col gap-2">
                        <div
                            v-if="scheduling[row.id]"
                            class="flex flex-wrap items-end gap-2"
                        >
                            <div class="grid gap-1">
                                <Label :for="`date-${row.id}`" class="text-xs"
                                    >Date</Label
                                >
                                <Input
                                    :id="`date-${row.id}`"
                                    v-model="scheduling[row.id].date"
                                    type="date"
                                    class="w-44"
                                    @update:model-value="
                                        scheduling[row.id].mass =
                                            massOptionsOn(
                                                masses,
                                                String($event),
                                            )[0]?.value ?? null
                                    "
                                />
                            </div>
                            <div class="grid min-w-48 gap-1">
                                <Label :for="`mass-${row.id}`" class="text-xs"
                                    >Mass</Label
                                >
                                <OptionSelect
                                    :id="`mass-${row.id}`"
                                    v-model="scheduling[row.id].mass"
                                    :options="
                                        massOptionsOn(
                                            masses,
                                            scheduling[row.id].date,
                                        )
                                    "
                                    placeholder="No Mass on that day"
                                />
                            </div>
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="delete scheduling[row.id]"
                                >Back</Button
                            >
                            <Button
                                size="sm"
                                :disabled="scheduleForm.processing"
                                @click="saveSchedule(row)"
                                >Save</Button
                            >
                        </div>
                        <InputError
                            :message="
                                scheduleForm.errors.mass_schedule_id ??
                                scheduleForm.errors.mass_date
                            "
                        />

                        <div v-if="cancelling[row.id]" class="grid gap-2">
                            <Input
                                v-model="cancelForm.reason"
                                placeholder="Why, e.g. booked twice"
                            />
                            <InputError
                                v-if="cancelId === row.id"
                                :message="cancelForm.errors.reason"
                            />
                        </div>

                        <InputError
                            :message="
                                (
                                    $page.props.errors as Record<
                                        string,
                                        string | undefined
                                    >
                                ).intention
                            "
                        />

                        <div
                            v-if="!scheduling[row.id]"
                            class="flex flex-wrap justify-end gap-2"
                        >
                            <template v-if="cancelling[row.id]">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    @click="delete cancelling[row.id]"
                                    >Back</Button
                                >
                                <Button
                                    variant="destructive"
                                    size="sm"
                                    :disabled="cancelForm.processing"
                                    @click="saveCancel(row)"
                                    >Cancel intention</Button
                                >
                            </template>
                            <template v-else>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="cancelling[row.id] = true"
                                >
                                    <X class="size-4" /> Cancel
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="startScheduling(row)"
                                >
                                    {{
                                        row.status === 'requested'
                                            ? 'Schedule'
                                            : 'Move'
                                    }}
                                </Button>
                                <Button
                                    v-if="
                                        row.status === 'scheduled' &&
                                        row.massDate <= today
                                    "
                                    size="sm"
                                    @click="markOffered(row)"
                                >
                                    <Check class="size-4" /> Offered
                                </Button>
                            </template>
                        </div>
                    </div>
                </li>
            </ul>
        </section>

        <Pagination :paginator="intentions" />
    </div>
</template>
