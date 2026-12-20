import type { Option } from './people';

export type AnnouncementPriority = 'normal' | 'important' | 'urgent';

export type AnnouncementStatus =
    | 'published'
    | 'scheduled'
    | 'draft'
    | 'expired';

type AnnouncementBase = {
    id: number;
    title: string;
    body: string;
    audienceLabel: string;
    priority: AnnouncementPriority;
    priorityLabel: string;
    isPinned: boolean;
    /** The day it goes out, "YYYY-MM-DD" in the parish time zone. */
    publishOn: string | null;
    publishTime: string | null;
};

/** An announcement as the office sees it. */
export type AnnouncementRow = AnnouncementBase & {
    status: AnnouncementStatus;
    statusLabel: string;
    lastDay: string | null;
    emailMembers: boolean;
    emailedOn: string | null;
    author: string | null;
};

/** An announcement as a member sees it in the portal. */
export type MemberAnnouncement = AnnouncementBase & {
    isRead: boolean;
    attachmentsCount: number;
};

export type AnnouncementAttachment = {
    uuid: string;
    name: string;
    size: string;
    isImage: boolean;
};

/** The announcement form's fields, as the server fills them for editing. */
export type AnnouncementFields = {
    title: string;
    body: string;
    audience: string;
    society_id: string | null;
    community_id: string | null;
    priority: string;
    is_pinned: boolean;
    email_members: boolean;
    timing: string;
    publish_on: string;
    publish_time: string;
    show_until: string;
};

/** An announcement opened for editing. */
export type EditableAnnouncement = AnnouncementRow & {
    fields: AnnouncementFields;
    attachments: AnnouncementAttachment[];
};

export type AnnouncementFormOptions = {
    audiences: Option[];
    priorities: Option[];
    societies: Option[];
    communities: Option[];
    maxAttachments: number;
};
