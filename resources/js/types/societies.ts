import type { MemberSummary, Option } from './people';

/** A society as the list of societies shows it. */
export type SocietyRow = {
    id: number;
    name: string;
    category: string;
    categoryLabel: string;
    description: string | null;
    patron: string | null;
    meetingSchedule: string | null;
    isActive: boolean;
    membersCount: number;
    /** Today's office holders, in the order the offices rank. */
    leaders: { office: string; member: MemberSummary }[];
};

/** The society form's fields, as the server fills them for editing. */
export type SocietyFields = {
    id: number;
    name: string;
    category: string;
    description: string | null;
    patron: string | null;
    meeting_schedule: string | null;
    is_active: boolean;
};

/** A period during which a member held an office. */
export type LeadershipTerm = {
    id: number;
    positionId: number;
    member: MemberSummary;
    startedOn: string;
    endedOn: string | null;
    electedOn: string | null;
    notes: string | null;
    isCurrent: boolean;
};

/** An office with whoever holds it today and everyone who held it. */
export type SocietyOffice = {
    id: number;
    title: string;
    holder: LeadershipTerm | null;
    terms: LeadershipTerm[];
};

/** A member's time in a society. */
export type SocietyMembership = {
    id: number;
    member: MemberSummary;
    joinedOn: string | null;
    leftOn: string | null;
    isCurrent: boolean;
    /** The offices the member holds today. */
    offices: string[];
};

export type SocietyOptions = {
    categories: Option[];
};
