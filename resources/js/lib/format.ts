/** Parse a YYYY-MM-DD string as a local calendar date (no timezone shift). */
export function parseDate(value: string): Date {
    const [y, m, d] = value.split('-').map(Number);
    return new Date(y, m - 1, d);
}

export function formatDate(value: string, style: 'long' | 'short' = 'long'): string {
    return parseDate(value).toLocaleDateString('en-US', {
        weekday: style === 'long' ? 'long' : 'short',
        month: style === 'long' ? 'long' : 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

export function isToday(value: string): boolean {
    return parseDate(value).toDateString() === new Date().toDateString();
}

export function readingTimeLabel(minutes: number): string {
    return `${minutes} min read`;
}
