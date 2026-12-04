<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    ChevronRight,
    Crown,
    HeartHandshake,
    History,
    Sparkles,
} from '@lucide/vue';
import EmptyState from '@/components/app/EmptyState.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { formatPlainDate } from '@/lib/people';
import { yearSpan } from '@/lib/societies';
import { show } from '@/routes/portal/societies';

defineProps<{
    societies: {
        id: number;
        name: string;
        categoryLabel: string;
        patron: string | null;
        meetingSchedule: string | null;
        joinedOn: string | null;
        offices: string[];
        canLead: boolean;
    }[];
    formerSocieties: {
        id: number;
        name: string;
        joinedOn: string | null;
        leftOn: string | null;
    }[];
    pastOffices: {
        id: number;
        office: string;
        society: string;
        startedOn: string;
        endedOn: string | null;
    }[];
}>();
</script>

<template>
    <Head title="My societies" />

    <div class="flex flex-col gap-6">
        <section
            class="relative overflow-hidden rounded-2xl bg-primary p-6 text-primary-foreground"
        >
            <div
                class="pointer-events-none absolute -top-12 -right-12 size-44 rounded-full bg-primary-foreground/10"
            />
            <HeartHandshake class="size-6 opacity-80" />
            <h1 class="mt-3 text-2xl font-semibold tracking-tight">
                My societies
            </h1>
            <p class="mt-1 text-sm opacity-80">
                The societies, choirs and groups you belong to in the parish.
            </p>
        </section>

        <ul v-if="societies.length" class="grid gap-3 sm:grid-cols-2">
            <li
                v-for="society in societies"
                :key="society.id"
                class="flex flex-col gap-3 rounded-2xl border bg-card p-5"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-violet-500/12 text-violet-600 dark:text-violet-400"
                    >
                        <HeartHandshake class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ society.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ society.categoryLabel }}
                            <template v-if="society.joinedOn">
                                · since
                                {{
                                    formatPlainDate(society.joinedOn)
                                }}</template
                            >
                        </p>
                    </div>
                </div>
                <div v-if="society.offices.length" class="flex flex-wrap gap-1">
                    <StatusBadge
                        v-for="office in society.offices"
                        :key="office"
                        tone="primary"
                    >
                        <Crown class="size-3" /> {{ office }}
                    </StatusBadge>
                </div>
                <ul
                    v-if="society.patron || society.meetingSchedule"
                    class="flex flex-col gap-1.5 text-sm text-muted-foreground"
                >
                    <li v-if="society.patron" class="flex items-center gap-2">
                        <Sparkles class="size-4 shrink-0" />
                        {{ society.patron }}
                    </li>
                    <li
                        v-if="society.meetingSchedule"
                        class="flex items-center gap-2"
                    >
                        <CalendarClock class="size-4 shrink-0" />
                        {{ society.meetingSchedule }}
                    </li>
                </ul>
                <Link
                    v-if="society.canLead"
                    :href="show(society.id)"
                    class="mt-auto inline-flex items-center justify-between rounded-xl bg-primary/10 px-4 py-2.5 text-sm font-medium text-primary transition-colors hover:bg-primary/15"
                >
                    Manage members
                    <ChevronRight class="size-4" />
                </Link>
            </li>
        </ul>

        <EmptyState
            v-else
            :icon="HeartHandshake"
            title="No societies yet"
            description="You are not listed in any society. Speak to a society's leaders or the parish office to join one."
            class="bg-card"
        />

        <section
            v-if="pastOffices.length || formerSocieties.length"
            class="flex flex-col gap-3"
        >
            <h2
                class="flex items-center gap-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
            >
                <History class="size-3.5" /> Before
            </h2>
            <ul class="divide-y rounded-2xl border bg-card text-sm">
                <li
                    v-for="term in pastOffices"
                    :key="`office-${term.id}`"
                    class="flex items-center gap-3 px-4 py-3"
                >
                    <Crown class="size-4 shrink-0 text-muted-foreground" />
                    <span class="flex-1"
                        >{{ term.office }}, {{ term.society }}</span
                    >
                    <span class="text-muted-foreground tabular-nums">{{
                        yearSpan(term.startedOn, term.endedOn)
                    }}</span>
                </li>
                <li
                    v-for="membership in formerSocieties"
                    :key="`membership-${membership.id}`"
                    class="flex items-center gap-3 px-4 py-3"
                >
                    <HeartHandshake
                        class="size-4 shrink-0 text-muted-foreground"
                    />
                    <span class="flex-1">{{ membership.name }}</span>
                    <span class="text-muted-foreground tabular-nums">{{
                        yearSpan(membership.joinedOn, membership.leftOn)
                    }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
