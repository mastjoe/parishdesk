<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BookPlus, Check, Inbox, PackageCheck, Printer, X } from '@lucide/vue';
import { reactive, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import RecordPicker from '@/components/app/RecordPicker.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import MemberAvatar from '@/components/people/MemberAvatar.vue';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatRelative } from '@/lib/format';
import { certificateRequestTone } from '@/lib/sacraments';
import { cn } from '@/lib/utils';
import {
    collected,
    decline,
    index,
    link,
    ready,
} from '@/routes/admin/certificate-requests';
import { sacraments as lookupSacraments } from '@/routes/admin/lookup';
import { show as memberShow } from '@/routes/admin/members';
import {
    certificate,
    create as createSacrament,
    show as sacramentShow,
} from '@/routes/admin/sacraments';
import type {
    CertificateEntry,
    CertificateRequestRow,
    Paginated,
} from '@/types';

type Row = CertificateRequestRow & { canHandle: boolean };
type Tab = 'pending' | 'ready' | 'closed';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Certificate requests', href: index() }],
    },
});

defineProps<{
    requests: Paginated<Row>;
    status: Tab;
    counts: { pending: number; ready: number };
    can: { recordSacraments: boolean };
}>();

const tabs: { key: Tab; label: string }[] = [
    { key: 'pending', label: 'Waiting' },
    { key: 'ready', label: 'Ready to collect' },
    { key: 'closed', label: 'Closed' },
];

const particularLabels: Record<string, string> = {
    name: 'Name at the time',
    received_around: 'When',
    father_name: 'Father',
    mother_name: 'Mother',
};

const linkForm = useForm({ sacrament_record_id: null as number | null });
const linkingId = ref<number | null>(null);

const linkRecord = (request: Row, entry: CertificateEntry | null) => {
    if (entry === null) {
        return;
    }

    linkingId.value = request.id;
    linkForm.sacrament_record_id = entry.id;
    linkForm.submit(link(request.id), {
        preserveScroll: true,
        onFinish: () => linkForm.reset(),
    });
};

const declineForm = useForm({ reason: '' });
const declining = reactive<Record<number, boolean>>({});
const decliningId = ref<number | null>(null);

const submitDecline = (request: Row) => {
    decliningId.value = request.id;
    declineForm.submit(decline(request.id), {
        preserveScroll: true,
        onSuccess: () => {
            declineForm.reset();
            delete declining[request.id];
        },
    });
};

const stepping = ref(false);

const step = (route: ReturnType<typeof ready>) =>
    router.visit(route.url, {
        method: route.method,
        preserveScroll: true,
        onStart: () => (stepping.value = true),
        onFinish: () => (stepping.value = false),
    });

const closedLine = (request: Row) =>
    ({
        collected: `Collected ${formatRelative(request.collectedAt)}`,
        declined: `Declined ${formatRelative(request.declinedAt)}`,
        cancelled: `Cancelled by the member ${formatRelative(request.cancelledAt)}`,
        pending: '',
        ready: '',
    })[request.status];
</script>

<template>
    <Head title="Certificate requests" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Certificate requests"
            description="Certificates members asked for from the portal. Find the register entry, issue the certificate, then record its collection."
        />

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
            v-if="requests.data.length === 0"
            :icon="Inbox"
            :title="status === 'closed' ? 'Nothing here yet' : 'All caught up'"
            :description="
                status === 'pending'
                    ? 'No members are waiting for a certificate.'
                    : status === 'ready'
                      ? 'No certificates are waiting to be collected.'
                      : undefined
            "
        />

        <article
            v-for="request in requests.data"
            :key="request.id"
            class="rounded-xl border bg-card"
        >
            <header
                class="flex flex-wrap items-center gap-3 border-b px-5 py-4"
            >
                <MemberAvatar
                    :name="request.member.name"
                    :photo-url="request.member.photoUrl"
                />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">
                        {{ request.certificate }} for
                        <Link
                            :href="memberShow(request.member.id)"
                            class="hover:underline"
                            >{{ request.member.name }}</Link
                        >
                    </p>
                    <p class="text-xs text-muted-foreground">
                        <span class="tabular-nums">{{
                            request.requestNo
                        }}</span>
                        · asked by {{ request.requester ?? 'a member' }}
                        {{ formatRelative(request.createdAt) }}
                    </p>
                </div>
                <StatusBadge :tone="certificateRequestTone[request.status]">
                    {{
                        request.status === 'pending' ||
                        request.status === 'ready'
                            ? request.statusLabel
                            : closedLine(request)
                    }}
                </StatusBadge>
            </header>

            <div class="grid gap-4 px-5 py-4 text-sm sm:grid-cols-2">
                <div>
                    <p class="text-xs text-muted-foreground uppercase">
                        Register entry
                    </p>
                    <Link
                        v-if="request.record"
                        :href="sacramentShow(request.record.id)"
                        class="mt-1 block hover:underline"
                    >
                        <span class="font-medium">{{
                            request.record.name
                        }}</span>
                        <span class="block text-muted-foreground">{{
                            request.record.description
                        }}</span>
                    </Link>
                    <template v-else>
                        <p class="mt-1 text-amber-600">
                            Not found yet. The member described it:
                        </p>
                        <dl class="mt-1 grid gap-0.5">
                            <div
                                v-for="(value, key) in request.particulars ??
                                {}"
                                :key="key"
                            >
                                <dt class="inline text-muted-foreground">
                                    {{ particularLabels[key] ?? key }}:
                                </dt>
                                <dd class="inline">{{ value }}</dd>
                            </div>
                        </dl>
                    </template>
                </div>
                <div class="flex flex-col gap-1">
                    <p v-if="request.purpose">
                        <span class="text-muted-foreground">For:</span>
                        {{ request.purpose }}
                    </p>
                    <p v-if="request.note">
                        <span class="text-muted-foreground"
                            >Member's note:</span
                        >
                        {{ request.note }}
                    </p>
                    <p v-if="request.declineReason">
                        <span class="text-muted-foreground">Office note:</span>
                        {{ request.declineReason }}
                    </p>
                    <p v-if="request.handler" class="text-muted-foreground">
                        Last handled by {{ request.handler }}
                    </p>
                </div>
            </div>

            <footer
                v-if="
                    request.status === 'pending' || request.status === 'ready'
                "
                class="flex flex-col gap-3 border-t px-5 py-4"
            >
                <template v-if="request.canHandle">
                    <div v-if="request.status === 'pending'" class="grid gap-2">
                        <label
                            :for="`entry-${request.id}`"
                            class="text-sm font-medium"
                        >
                            {{
                                request.record
                                    ? 'Use a different register entry'
                                    : 'Find the register entry'
                            }}
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            <RecordPicker
                                :id="`entry-${request.id}`"
                                class="min-w-64 flex-1"
                                :url="
                                    lookupSacraments({
                                        query: { type: request.type },
                                    }).url
                                "
                                :clearable="false"
                                placeholder="Search by name, parents or entry number…"
                                :describe="
                                    (item: CertificateEntry) => item.description
                                "
                                @select="linkRecord(request, $event)"
                            />
                            <Button
                                v-if="can.recordSacraments"
                                variant="outline"
                                size="sm"
                                as-child
                            >
                                <a
                                    :href="
                                        createSacrament({
                                            query: {
                                                type: request.type,
                                                member: request.member.id,
                                            },
                                        }).url
                                    "
                                    target="_blank"
                                >
                                    <BookPlus class="size-4" /> Record in the
                                    register
                                </a>
                            </Button>
                        </div>
                        <InputError
                            v-if="linkingId === request.id"
                            :message="linkForm.errors.sacrament_record_id"
                        />
                    </div>

                    <div v-if="declining[request.id]" class="grid gap-2">
                        <Textarea
                            v-model="declineForm.reason"
                            rows="2"
                            placeholder="Tell the member why, e.g. we could not find this baptism in our registers. Please ask the parish where you were baptised."
                        />
                        <InputError
                            v-if="decliningId === request.id"
                            :message="declineForm.errors.reason"
                        />
                    </div>

                    <InputError
                        :message="
                            (
                                $page.props.errors as Record<
                                    string,
                                    string | undefined
                                >
                            ).request
                        "
                    />

                    <div class="flex flex-wrap justify-end gap-2">
                        <Button
                            v-if="request.record"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <a
                                :href="certificate(request.record.id).url"
                                target="_blank"
                            >
                                <Printer class="size-4" /> Print certificate
                            </a>
                        </Button>

                        <template v-if="request.status === 'pending'">
                            <template v-if="declining[request.id]">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    @click="delete declining[request.id]"
                                    >Back</Button
                                >
                                <Button
                                    variant="destructive"
                                    size="sm"
                                    :disabled="declineForm.processing"
                                    @click="submitDecline(request)"
                                >
                                    Decline request
                                </Button>
                            </template>
                            <template v-else>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="declining[request.id] = true"
                                >
                                    <X class="size-4" /> Decline
                                </Button>
                                <Button
                                    size="sm"
                                    :disabled="!request.record || stepping"
                                    @click="step(ready(request.id))"
                                >
                                    <Check class="size-4" /> Ready to collect
                                </Button>
                            </template>
                        </template>

                        <Button
                            v-else
                            size="sm"
                            :disabled="stepping"
                            @click="step(collected(request.id))"
                        >
                            <PackageCheck class="size-4" /> Mark collected
                        </Button>
                    </div>
                </template>
                <p v-else class="text-sm text-muted-foreground">
                    You sent this request or it is for your own record, so
                    another member of staff needs to handle it.
                </p>
            </footer>
        </article>

        <Pagination :paginator="requests" />
    </div>
</template>
