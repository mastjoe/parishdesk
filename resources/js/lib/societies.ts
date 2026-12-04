/** The tone of each society category's badge. */
export const societyCategoryTone: Record<string, string> = {
    pious_society: 'primary',
    choir: 'purple',
    youth: 'teal',
    mens_organisation: 'blue',
    womens_organisation: 'rose',
    liturgical_ministry: 'amber',
    council: 'green',
    committee: 'slate',
    other: 'slate',
};

/**
 * Describe the years of a term or membership, e.g. "2019 to 2022".
 */
export function yearSpan(from: string | null, until: string | null): string {
    const start = from ? from.slice(0, 4) : null;
    const end = until ? until.slice(0, 4) : null;

    if (start === null) {
        return end === null ? '' : `Until ${end}`;
    }

    if (end === null) {
        return `${start} to date`;
    }

    return start === end ? start : `${start} to ${end}`;
}
