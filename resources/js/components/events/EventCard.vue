<script setup lang="ts">
import { CalendarDays, Clock, Lock, MapPin, Repeat } from '@lucide/vue';
import { computed } from 'vue';
import { formatDayDate } from '@/lib/format';
import type { EventRow } from '@/types';

/**
 * An event as a card with its cover, when and where it is, and who can see it.
 */
const props = defineProps<{ event: EventRow; compact?: boolean }>();

const when = computed(() => {
    const { date, lastDate, time, endTime, allDay } = props.event;
    const days =
        date === lastDate
            ? formatDayDate(date)
            : `${formatDayDate(date)} to ${formatDayDate(lastDate)}`;

    if (allDay) {
        return `${days}, all day`;
    }

    return endTime ? `${days}, ${time} to ${endTime}` : `${days}, ${time}`;
});
</script>

<template>
    <article class="flex flex-col overflow-hidden rounded-xl border bg-card">
        <img
            v-if="event.coverUrl && !compact"
            :src="event.coverUrl"
            alt=""
            class="aspect-video w-full object-cover"
        />
        <div class="flex flex-col gap-2 p-4">
            <h3 class="leading-snug font-semibold">{{ event.title }}</h3>
            <ul class="grid gap-1 text-sm text-muted-foreground">
                <li class="flex items-start gap-2">
                    <component
                        :is="event.allDay ? CalendarDays : Clock"
                        class="mt-0.5 size-4 shrink-0"
                    />
                    {{ when }}
                </li>
                <li v-if="event.location" class="flex items-start gap-2">
                    <MapPin class="mt-0.5 size-4 shrink-0" />
                    {{ event.location }}
                </li>
                <li
                    v-if="event.visibility === 'members'"
                    class="flex items-center gap-2"
                >
                    <Lock class="size-4 shrink-0" /> Members only
                </li>
                <li v-if="event.inSeries" class="flex items-center gap-2">
                    <Repeat class="size-4 shrink-0" /> Repeats
                </li>
            </ul>
            <p
                v-if="event.description && !compact"
                class="text-sm whitespace-pre-line"
            >
                {{ event.description }}
            </p>
        </div>
    </article>
</template>
