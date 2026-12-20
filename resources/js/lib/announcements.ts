import type { AnnouncementPriority, AnnouncementStatus } from '@/types';

/** The tone of each priority's badge. */
export const announcementPriorityTone: Record<AnnouncementPriority, string> = {
    normal: 'slate',
    important: 'amber',
    urgent: 'red',
};

/** The tone of each status's badge. */
export const announcementStatusTone: Record<AnnouncementStatus, string> = {
    published: 'green',
    scheduled: 'blue',
    draft: 'slate',
    expired: 'amber',
};
