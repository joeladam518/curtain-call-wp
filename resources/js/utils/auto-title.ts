import {isBefore, isValid} from 'date-fns';
import {dateToFormat, parse} from './dates';

const SUPPORTED_FORMATS = ['MM/dd/yyyy', 'yyyy-MM-dd'] as const;

function parseFlexibleDate(value: string | null | undefined, preferredFormat?: string): Date | null {
    if (!value || !value.trim()) {
        return null;
    }

    const trimmed = value.trim();
    const formatsToTry = preferredFormat
        ? [preferredFormat, ...SUPPORTED_FORMATS.filter(fmt => fmt !== preferredFormat)]
        : [...SUPPORTED_FORMATS];

    for (const fmt of formatsToTry) {
        const parsed = parse(trimmed, fmt);
        if (isValid(parsed) && dateToFormat(parsed, fmt) === trimmed) {
            return parsed;
        }
    }

    return null;
}

export function extractDateYear(value: string | null | undefined): string | undefined {
    const parsed = parseFlexibleDate(value);
    if (!parsed) {
        return undefined;
    }

    return dateToFormat(parsed, 'yyyy');
}

export function buildProductionTitle(
    name: string,
    startDate?: string | null,
    endDate?: string | null
): string {
    const trimmedName = name.trim();
    if (!trimmedName) {
        return '';
    }

    const year = extractDateYear(startDate) ?? extractDateYear(endDate);

    return year ? `${trimmedName} - ${year}` : trimmedName;
}

export function buildCastCrewTitle(firstName: string, lastName: string): string {
    return [firstName.trim(), lastName.trim()].filter(Boolean).join(' ');
}

export function normalizeOrder(value: string | number | null | undefined): number {
    if (typeof value === 'number') {
        return Number.isFinite(value) ? Math.trunc(value) : 0;
    }

    if (typeof value === 'string') {
        const trimmed = value.trim();
        if (trimmed === '') {
            return 0;
        }

        const parsed = Number.parseInt(trimmed, 10);

        return Number.isNaN(parsed) ? 0 : parsed;
    }

    return 0;
}

export function isOrderEqual(
    a: string | number | null | undefined,
    b: string | number | null | undefined
): boolean {
    return normalizeOrder(a) === normalizeOrder(b);
}

export function isClosingBeforeOpening(
    startDate: string | null | undefined,
    endDate: string | null | undefined,
    preferredFormat = 'MM/dd/yyyy'
): boolean {
    const start = parseFlexibleDate(startDate, preferredFormat);
    const end = parseFlexibleDate(endDate, preferredFormat);

    if (!start || !end) {
        return false;
    }

    return isBefore(end, start);
}

export function isValidFormattedDate(value: string, expectedFormat = 'MM/dd/yyyy'): boolean {
    const trimmed = value.trim();
    if (trimmed === '') {
        return true;
    }

    const parsed = parse(trimmed, expectedFormat);

    return isValid(parsed) && dateToFormat(parsed, expectedFormat) === trimmed;
}
