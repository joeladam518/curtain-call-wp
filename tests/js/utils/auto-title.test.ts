import {
    buildCastCrewTitle,
    buildProductionTitle,
    extractDateYear,
    isClosingBeforeOpening,
    isOrderEqual,
    isValidFormattedDate,
    normalizeOrder,
} from '@js/utils/auto-title';

describe('auto-title and form helpers', () => {
    it('extracts years from MM/dd/yyyy and yyyy-MM-dd dates', () => {
        expect(extractDateYear('10/15/2026')).toBe('2026');
        expect(extractDateYear('2025-04-01')).toBe('2025');
        expect(extractDateYear('invalid')).toBeUndefined();
        expect(extractDateYear('')).toBeUndefined();
    });

    it('builds production titles with year fallback', () => {
        expect(buildProductionTitle('Hamlet', '05/01/2026', '05/20/2026')).toBe('Hamlet - 2026');
        expect(buildProductionTitle('Hamlet', '', '05/20/2025')).toBe('Hamlet - 2025');
        expect(buildProductionTitle('Hamlet', '', '')).toBe('Hamlet');
        expect(buildProductionTitle('   ', '05/01/2026', '')).toBe('');
    });

    it('builds cast and crew full name titles', () => {
        expect(buildCastCrewTitle('Jane', 'Doe')).toBe('Jane Doe');
        expect(buildCastCrewTitle('  Jane  ', '')).toBe('Jane');
        expect(buildCastCrewTitle('', 'Doe')).toBe('Doe');
        expect(buildCastCrewTitle('', '')).toBe('');
    });

    it('normalizes blank, numeric, and invalid order values without NaN bugs', () => {
        expect(normalizeOrder('')).toBe(0);
        expect(normalizeOrder('  ')).toBe(0);
        expect(normalizeOrder(null)).toBe(0);
        expect(normalizeOrder(undefined)).toBe(0);
        expect(normalizeOrder('abc')).toBe(0);
        expect(normalizeOrder('3')).toBe(3);
        expect(normalizeOrder(5)).toBe(5);

        expect(isOrderEqual('', 0)).toBe(true);
        expect(isOrderEqual('0', 0)).toBe(true);
        expect(isOrderEqual('2', 2)).toBe(true);
        expect(isOrderEqual('2', 3)).toBe(false);
    });

    it('detects closing date before opening date', () => {
        expect(isClosingBeforeOpening('05/10/2026', '05/05/2026')).toBe(true);
        expect(isClosingBeforeOpening('05/10/2026', '05/10/2026')).toBe(false);
        expect(isClosingBeforeOpening('05/10/2026', '05/20/2026')).toBe(false);
        expect(isClosingBeforeOpening('05/10/2026', '')).toBe(false);
        expect(isClosingBeforeOpening('invalid', '05/01/2026')).toBe(false);
    });

    it('validates formatted dates strictly', () => {
        expect(isValidFormattedDate('')).toBe(true);
        expect(isValidFormattedDate('05/14/2026')).toBe(true);
        expect(isValidFormattedDate('13/45/2026')).toBe(false);
        expect(isValidFormattedDate('05/14/26')).toBe(false);
    });
});
