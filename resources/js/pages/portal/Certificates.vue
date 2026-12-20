<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, ScrollText } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import OptionSelect from '@/components/app/OptionSelect.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatRelative } from '@/lib/format';
import { certificateRequestTone } from '@/lib/sacraments';
import { cn } from '@/lib/utils';
import { destroy, store } from '@/routes/portal/certificates';
import type {
    CertificateEntry,
    CertificateRequestRow,
    MemberSummary,
    Option,
} from '@/types';

type Person = MemberSummary & { isMe: boolean; entries: CertificateEntry[] };

const props = defineProps<{
    requests: CertificateRequestRow[];
    people: Person[];
    sacraments: Option[];
}>();

/** The choice that means "the entry is not listed, I will describe it". */
const NOT_LISTED = 'not-listed';

const asking = ref(props.requests.length === 0);

const form = useForm({
    member_id: props.people[0]?.id ?? null,
    entry: null as string | null,
    sacrament_type: null as string | null,
    particulars: {
        name: '',
        received_around: '',
        father_name: '',
        mother_name: '',
    },
    purpose: '',
    note: '',
});

const person = computed(() =>
    props.people.find((candidate) => candidate.id === form.member_id),
);

const entryOptions = computed<Option[]>(() => [
    ...(person.value?.entries ?? []).map((entry) => ({
        value: String(entry.id),
        label: entry.description,
    })),
    { value: NOT_LISTED, label: 'It is not listed here' },
]);

const describing = computed(() => form.entry === NOT_LISTED);

watch(
    () => form.member_id,
    () => {
        form.entry = person.value?.entries.length ? null : NOT_LISTED;
        form.particulars.name = person.value?.name ?? '';
    },
    { immediate: true },
);

const submit = () =>
    form
        .transform((data) => ({
            member_id: data.member_id,
            sacrament_record_id: describing.value ? null : Number(data.entry),
            sacrament_type: describing.value ? data.sacrament_type : null,
            particulars: describing.value ? data.particulars : null,
            purpose: data.purpose || null,
            note: data.note || null,
        }))
        .submit(store(), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                asking.value = false;
            },
        });

const cancel = (request: CertificateRequestRow) =>
    router.delete(destroy(request.id).url, { preserveScroll: true });

const statusLine = (request: CertificateRequestRow) =>
    ({
        pending: `Sent ${formatRelative(request.createdAt)}. The parish office will look it up.`,
        ready: `Ready since ${formatRelative(request.readyAt)}. Collect it from the parish office with request number ${request.requestNo}.`,
        collected: `Collected ${formatRelative(request.collectedAt)}.`,
        declined: `Declined ${formatRelative(request.declinedAt)}.`,
        cancelled: `You cancelled it ${formatRelative(request.cancelledAt)}.`,
    })[request.status];

const personLabel = (candidate: Person) =>
    candidate.isMe ? `Me (${candidate.name})` : candidate.name;
</script>

<template>
    <Head title="Certificates" />

    <div class="flex flex-col gap-6">
        <section
            class="flex flex-wrap items-center gap-4 rounded-2xl border bg-card p-5"
        >
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <ScrollText class="size-6" />
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-semibold tracking-tight">
                    Certificates
                </h1>
                <p class="text-sm text-muted-foreground">
                    Ask the parish office for a baptismal, first holy communion,
                    confirmation or marriage certificate.
                </p>
            </div>
            <Button v-if="!asking" size="sm" @click="asking = true">
                <Plus class="size-4" /> Request a certificate
            </Button>
        </section>

        <form
            v-if="asking"
            class="flex flex-col gap-5 rounded-2xl border bg-card p-5"
            @submit.prevent="submit"
        >
            <div>
                <h2 class="font-semibold">Request a certificate</h2>
                <p class="text-sm text-muted-foreground">
                    Certificates are issued by the parish where the sacrament
                    was received. We will email you when it is ready to collect.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2 sm:col-span-2">
                    <Label>Who is it for?</Label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="candidate in people"
                            :key="candidate.id"
                            type="button"
                            :class="
                                cn(
                                    'rounded-full border px-3.5 py-1.5 text-sm transition-colors',
                                    form.member_id === candidate.id
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'hover:bg-accent',
                                )
                            "
                            @click="form.member_id = candidate.id"
                        >
                            {{ personLabel(candidate) }}
                        </button>
                    </div>
                    <InputError :message="form.errors.member_id" />
                </div>

                <div
                    v-if="person?.entries.length"
                    class="grid gap-2 sm:col-span-2"
                >
                    <Label for="entry">Which sacrament?</Label>
                    <OptionSelect
                        id="entry"
                        v-model="form.entry"
                        :options="entryOptions"
                        placeholder="Choose from the parish register…"
                    />
                    <InputError
                        :message="
                            (form.errors as Record<string, string>)
                                .sacrament_record_id
                        "
                    />
                </div>

                <template v-if="describing">
                    <p
                        class="rounded-lg bg-muted px-3 py-2 text-sm text-muted-foreground sm:col-span-2"
                    >
                        Tell us what you know and the office will find it in the
                        parish registers.
                    </p>
                    <div class="grid gap-2">
                        <Label for="sacrament_type">Sacrament</Label>
                        <OptionSelect
                            id="sacrament_type"
                            v-model="form.sacrament_type"
                            :options="sacraments"
                        />
                        <InputError :message="form.errors.sacrament_type" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="received_around">When, roughly?</Label>
                        <Input
                            id="received_around"
                            v-model="form.particulars.received_around"
                            placeholder="e.g. June 1995, or about 1990"
                        />
                        <InputError
                            :message="
                                (form.errors as Record<string, string>)[
                                    'particulars.received_around'
                                ]
                            "
                        />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="particulars_name"
                            >Name used at the time</Label
                        >
                        <Input
                            id="particulars_name"
                            v-model="form.particulars.name"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="father_name">Father's name</Label>
                        <Input
                            id="father_name"
                            v-model="form.particulars.father_name"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="mother_name">Mother's name</Label>
                        <Input
                            id="mother_name"
                            v-model="form.particulars.mother_name"
                        />
                    </div>
                </template>

                <div class="grid gap-2 sm:col-span-2">
                    <Label for="purpose">What is it for? (optional)</Label>
                    <Input
                        id="purpose"
                        v-model="form.purpose"
                        placeholder="e.g. school admission, marriage"
                    />
                    <InputError :message="form.errors.purpose" />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="note">Note for the office (optional)</Label>
                    <Textarea id="note" v-model="form.note" rows="2" />
                    <InputError :message="form.errors.note" />
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <Button
                    v-if="requests.length"
                    variant="outline"
                    type="button"
                    @click="asking = false"
                    >Cancel</Button
                >
                <Button type="submit" :disabled="form.processing"
                    >Send to parish office</Button
                >
            </div>
        </form>

        <section v-if="requests.length" class="flex flex-col gap-3">
            <h2 class="font-semibold">My requests</h2>
            <article
                v-for="request in requests"
                :key="request.id"
                class="flex flex-col gap-2 rounded-2xl border bg-card p-4"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <p class="flex-1 font-medium">
                        {{ request.certificate }}
                        <span class="text-muted-foreground"
                            >for {{ request.member.name }}</span
                        >
                    </p>
                    <StatusBadge :tone="certificateRequestTone[request.status]">
                        {{ request.statusLabel }}
                    </StatusBadge>
                </div>
                <p class="text-xs text-muted-foreground tabular-nums">
                    {{ request.requestNo }}
                    <template v-if="request.purpose">
                        · {{ request.purpose }}</template
                    >
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ statusLine(request) }}
                </p>
                <p
                    v-if="
                        request.status === 'declined' && request.declineReason
                    "
                    class="rounded-lg bg-red-500/5 px-3 py-2 text-sm"
                >
                    {{ request.declineReason }}
                </p>
                <div v-if="request.status === 'pending'">
                    <Button size="sm" variant="ghost" @click="cancel(request)"
                        >Cancel request</Button
                    >
                </div>
            </article>
        </section>

        <p
            v-else-if="!asking"
            class="rounded-2xl border bg-card p-5 text-sm text-muted-foreground"
        >
            You have not requested any certificates yet.
        </p>
    </div>
</template>
