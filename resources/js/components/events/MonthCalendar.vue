<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { CalendarMonth, EventRow } from '@/types';
import type { InertiaLinkProps } from '@inertiajs/vue3';

/**
 * A month grid of whole weeks, Sunday to Saturday. Events sit on every day
 * they cover; dates are plain "YYYY-MM-DD" strings in the parish time zone.
 */
const props = defineProps<{
    month: CalendarMonth;
    events: EventRow[];
    monthHref: (value: string) => NonNullable<InertiaLinkProps['href']>;
    /** Where clicking an event goes; omit to emit `select` instead. */
    eventHref?: (event: EventRow) => NonNullable<InertiaLinkProps['href']>;
}>();

const emit = defineEmits<{ select: [event: EventRow] }>();

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const pad = (value: number) => String(value).padStart(2, '0');

const days = computed(() => {
    const [year, month, day] = props.month.gridStart.split('-').map(Number);
    const cursor = new Date(year, month - 1, day);
    const list: { date: string; day: number; inMonth: boolean }[] = [];

    for (;;) {
        const date = `${cursor.getFullYear()}-${pad(cursor.getMonth() + 1)}-${pad(cursor.getDate())}`;

        list.push({
            date,
            day: cursor.getDate(),
            inMonth: date.startsWith(props.month.value),
        });

        if (date >= props.month.gridEnd) {
            return list;
        }

        cursor.setDate(cursor.getDate() + 1);
    }
});

const eventsOn = (date: string) =>
    props.events.filter(
        (event) => event.date <= date && event.lastDate >= date,
    );
</script>

<template>
    <div class="overflow-hidden rounded-xl border bg-card">
        <header class="flex items-center gap-2 border-b px-4 py-3">
            <h2 class="flex-1 font-semibold">{{ month.label }}</h2>
            <Button variant="ghost" size="icon" as-child>
                <Link
                    :href="monthHref(month.previous)"
                    preserve-scroll
                    aria-label="Previous month"
                >
                    <ChevronLeft class="size-4" />
                </Link>
            </Button>
            <Button variant="outline" size="sm" as-child>
                <Link :href="monthHref(month.today.slice(0, 7))" preserve-scroll
                    >Today</Link
                >
            </Button>
            <Button variant="ghost" size="icon" as-child>
                <Link
                    :href="monthHref(month.next)"
                    preserve-scroll
                    aria-label="Next month"
                >
                    <ChevronRight class="size-4" />
                </Link>
            </Button>
        </header>

        <div
            class="grid grid-cols-7 border-b bg-muted/40 text-center text-xs font-medium text-muted-foreground uppercase"
        >
            <div v-for="weekday in weekdays" :key="weekday" class="py-2">
                {{ weekday }}
            </div>
        </div>

        <div class="grid grid-cols-7">
            <div
                v-for="cell in days"
                :key="cell.date"
                :class="
                    cn(
                        'flex min-h-24 flex-col gap-1 border-r border-b p-1.5 [&:nth-child(7n)]:border-r-0',
                        !cell.inMonth && 'bg-muted/30 text-muted-foreground',
                    )
                "
            >
                <span
                    :class="
                        cn(
                            'inline-flex size-6 items-center justify-center self-end rounded-full text-xs tabular-nums',
                            cell.date === month.today &&
                                'bg-primary font-semibold text-primary-foreground',
                        )
                    "
                    >{{ cell.day }}</span
                >
                <template v-for="event in eventsOn(cell.date)" :key="event.id">
                    <component
                        :is="eventHref ? Link : 'button'"
                        v-bind="
                            eventHref
                                ? { href: eventHref(event) }
                                : { type: 'button' }
                        "
                        :class="
                            cn(
                                'truncate rounded px-1.5 py-0.5 text-left text-xs hover:opacity-80',
                                event.allDay || event.date !== event.lastDate
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-primary/10 text-primary',
                            )
                        "
                        :title="event.title"
                        @click="!eventHref && emit('select', event)"
                    >
                        <span
                            v-if="event.time && event.date === cell.date"
                            class="tabular-nums"
                            >{{ event.time }}
                        </span>
                        {{ event.title }}
                    </component>
                </template>
            </div>
        </div>
    </div>
</template>
