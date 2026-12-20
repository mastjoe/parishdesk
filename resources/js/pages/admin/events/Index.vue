<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, CalendarPlus, List } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import Pagination from '@/components/app/Pagination.vue';
import EventCard from '@/components/events/EventCard.vue';
import MonthCalendar from '@/components/events/MonthCalendar.vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { create, edit, index } from '@/routes/admin/events';
import type { CalendarMonth, EventRow, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Events', href: index() }],
    },
});

const props = defineProps<{
    view: 'month' | 'list';
    month: CalendarMonth;
    events: EventRow[] | Paginated<EventRow>;
    can: { manage: boolean };
}>();

const selected = ref<EventRow | null>(null);

const monthEvents = () => props.events as EventRow[];
const listEvents = () => props.events as Paginated<EventRow>;

const views = [
    { key: 'month', label: 'Month', icon: CalendarDays },
    { key: 'list', label: 'Upcoming', icon: List },
] as const;
</script>

<template>
    <Head title="Events" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Events"
            description="The parish calendar. Members see public and members-only events in the portal."
        >
            <template v-if="can.manage" #actions>
                <Button as-child>
                    <Link :href="create()">
                        <CalendarPlus class="size-4" /> New event
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <nav class="inline-flex w-fit rounded-lg bg-muted p-[3px]">
            <Link
                v-for="option in views"
                :key="option.key"
                :href="
                    index({
                        query:
                            option.key === 'list'
                                ? { view: 'list' }
                                : { month: month.value },
                    })
                "
                :class="
                    cn(
                        'inline-flex items-center gap-1.5 rounded-md px-3 py-1 text-sm font-medium',
                        view === option.key
                            ? 'bg-background shadow-sm'
                            : 'text-muted-foreground hover:text-foreground',
                    )
                "
            >
                <component :is="option.icon" class="size-4" />
                {{ option.label }}
            </Link>
        </nav>

        <template v-if="view === 'month'">
            <MonthCalendar
                :month="month"
                :events="monthEvents()"
                :month-href="(value) => index({ query: { month: value } })"
                :event-href="can.manage ? (event) => edit(event.id) : undefined"
                @select="selected = $event"
            />
            <EventCard v-if="selected" :event="selected" class="max-w-md" />
        </template>

        <template v-else>
            <EmptyState
                v-if="listEvents().data.length === 0"
                :icon="CalendarDays"
                title="Nothing coming up"
                description="Events you add appear here in date order."
            />
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <component
                    :is="can.manage ? Link : 'div'"
                    v-for="event in listEvents().data"
                    :key="event.id"
                    v-bind="can.manage ? { href: edit(event.id) } : {}"
                    class="block transition-opacity hover:opacity-90"
                >
                    <EventCard :event="event" />
                </component>
            </div>
            <Pagination :paginator="listEvents()" />
        </template>
    </div>
</template>
