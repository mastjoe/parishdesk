import type { MassScheduleRow, Option } from '@/types';

/**
 * Get the Masses celebrated on a plain "YYYY-MM-DD" date, as select options.
 */
export function massOptionsOn(
    masses: MassScheduleRow[],
    date: string,
): Option[] {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) {
        return [];
    }

    const [year, month, day] = date.split('-').map(Number);
    const weekday = new Date(year, month - 1, day).getDay();

    return masses
        .filter((mass) => mass.dayOfWeek === weekday)
        .map((mass) => ({
            value: String(mass.id),
            label: [mass.time, mass.language, mass.location]
                .filter(Boolean)
                .join(' · '),
        }));
}
