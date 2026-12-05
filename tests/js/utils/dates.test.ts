import {dateToFormat, parse} from '@js/utils/dates';

describe('dates utilities', () => {
    it('returns undefined for empty or invalid values', () => {
        expect(dateToFormat(null)).toBeUndefined();
        expect(dateToFormat(undefined)).toBeUndefined();
        expect(dateToFormat('')).toBeUndefined();
        expect(dateToFormat('not-a-date', {input: 'yyyy-MM-dd', output: 'MM/dd/yyyy'})).toBeUndefined();
    });

    it('reformats yyyy-MM-dd strings to MM/dd/yyyy', () => {
        expect(dateToFormat('2026-05-14', {input: 'yyyy-MM-dd', output: 'MM/dd/yyyy'})).toBe('05/14/2026');
    });

    it('reformats MM/dd/yyyy strings to yyyy-MM-dd', () => {
        expect(dateToFormat('05/14/2026', {input: 'MM/dd/yyyy', output: 'yyyy-MM-dd'})).toBe('2026-05-14');
    });

    it('formats Date instances using string format shorthand', () => {
        const date = parse('2026-10-31', 'yyyy-MM-dd');
        expect(dateToFormat(date, 'yyyy-MM-dd')).toBe('2026-10-31');
    });
});
