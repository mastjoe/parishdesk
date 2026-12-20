<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BookHeart, CalendarDays, Church } from '@lucide/vue';
import { computed, ref } from 'vue';
import EventCard from '@/components/events/EventCard.vue';
import MonthCalendar from '@/components/events/MonthCalendar.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/portal/events';
import { index as intentions } from '@/routes/portal/intentions';
import type { CalendarMonth, EventRow, MassScheduleRow } from '@/types';

const props = defineProps<{
    month: CalendarMonth;
    events: EventRow[];
    upcoming: EventRow[];
    masses: MassScheduleRow[];
}>();

const selected = ref<EventRow | null>(null);

const massDays = computed(() => {
    const days: { day: string; masses: MassScheduleRow[] }[] = [];

    for (const mass of props.masses) {
        const group = days.find((candidate) => candidate.day === mass.day);

        if (group) {
            group.masses.push(mass);
        } else {
            days.push({ day: mass.day, masses: [mass] });
        }
    }

    return days;
});
</script>

<template>
    <Head title="Events" />

    <div class="flex flex-col gap-6">
        <section
            class="flex flex-wrap items-center gap-4 rounded-2xl border bg-card p-5"
        >
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <CalendarDays class="size-6" />
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-semibold tracking-tight">Events</h1>
                <p class="text-sm text-muted-foreground">
                    What is happening in the parish, and when Mass is
                    celebrated.
                </p>
            </div>
            <Button variant="outline" size="sm" as-child>
                <Link :href="intentions()">
                    <BookHeart class="size-4" /> Book a Mass intention
                </Link>
            </Button>
        </section>

        <section v-if="upcoming.length" class="flex flex-col gap-3">
            <h2 class="font-semibold">Coming up</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <EventCard
                    v-for="event in upcoming"
                    :key="event.id"
                    :event="event"
                />
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
            <div class="flex flex-col gap-4">
                <MonthCalendar
                    :month="month"
                    :events="events"
                    :month-href="(value) => index({ query: { month: value } })"
                    @select="selected = $event"
                />
                <EventCard v-if="selected" :event="selected" />
            </div>

            <aside
                class="flex h-fit flex-col gap-3 rounded-2xl border bg-card p-5"
            >
                <h2 class="flex items-center gap-2 font-semibold">
                    <Church class="size-4 text-primary" /> Mass times
                </h2>
                <p
                    v-if="masses.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    The parish has not published its Mass times yet.
                </p>
                <div v-for="group in massDays" :key="group.day">
                    <p
                        class="text-xs font-medium text-muted-foreground uppercase"
                    >
                        {{ group.day }}
                    </p>
                    <ul class="mt-1 grid gap-1 text-sm">
                        <li
                            v-for="mass in group.masses"
                            :key="mass.id"
                            class="flex gap-2"
                        >
                            <span class="w-12 font-medium tabular-nums">{{
                                mass.time
                            }}</span>
                            <span>
                                {{
                                    [mass.language, mass.location, mass.notes]
                                        .filter(Boolean)
                                        .join(' · ') || 'Mass'
                                }}
                            </span>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</template>
