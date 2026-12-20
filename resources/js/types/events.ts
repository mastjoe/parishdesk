import type { Option } from './people';

/** An event as the calendar and lists show it, in the parish time zone. */
export type EventRow = {
    id: number;
    title: string;
    description: string | null;
    location: string | null;
    visibility: 'public' | 'members';
    allDay: boolean;
    startsAt: string;
    endsAt: string | null;
    /** The first day the event covers, "YYYY-MM-DD". */
    date: string;
    /** The last day the event covers, "YYYY-MM-DD". */
    lastDate: string;
    time: string | null;
    endTime: string | null;
    coverUrl: string | null;
    inSeries: boolean;
};

/** The month a calendar shows and the whole weeks of its grid. */
export type CalendarMonth = {
    value: string;
    label: string;
    previous: string;
    next: string;
    gridStart: string;
    gridEnd: string;
    /** Today in the parish time zone. */
    today: string;
};

/** The event form's fields, as the server fills them for editing. */
export type EventFields = {
    title: string;
    description: string;
    location: string;
    all_day: boolean;
    starts_on: string;
    start_time: string;
    ends_on: string;
    end_time: string;
    visibility: string;
};

/** An event opened for editing. */
export type EditableEvent = EventRow & {
    fields: EventFields;
    /** How many later dates of its series there are. */
    followingCount: number;
};

export type EventFormOptions = {
    visibilities: Option[];
    repeats: Option[];
};

export type MassScheduleRow = {
    id: number;
    dayOfWeek: number;
    day: string;
    time: string;
    language: string | null;
    location: string | null;
    notes: string | null;
    isActive: boolean;
    label: string;
};

export type MassIntentionStatus =
    | 'requested'
    | 'scheduled'
    | 'offered'
    | 'cancelled';

export type MassIntentionRow = {
    id: number;
    intentionNo: string;
    requesterName: string;
    memberId: number | null;
    fromPortal: boolean;
    type: string;
    typeLabel: string;
    intention: string;
    massDate: string;
    mass: MassScheduleRow | null;
    stipend: string | null;
    status: MassIntentionStatus;
    statusLabel: string;
    cancelReason: string | null;
    handler: string | null;
    createdAt: string | null;
};
