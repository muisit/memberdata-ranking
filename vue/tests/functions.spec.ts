/**
 * Basic happy-flow unit tests for the front-end helper functions.
 *
 * These tests exercise the pure helpers in `src/lib/functions.ts`.
 *
 * Suggestions for the team Tester to extend these tests:
 * - add edge cases for `pad` (zero, negative and large numbers)
 * - cover the API layer (`api.ts`) once a testable request strategy is chosen
 */
import { describe, expect, it } from 'vitest';
import { pad, is_valid } from '@/lib/functions';

describe('functions', () => {
    it('pads single-digit numbers with a leading zero', () => {
        expect(pad(3)).toBe('03');
    });

    it('does not pad numbers of two digits or more', () => {
        expect(pad(10)).toBe(10);
        expect(pad(99)).toBe(99);
    });

    it('validates positive numeric ids', () => {
        expect(is_valid(1)).toBe(true);
        expect(is_valid('42')).toBe(true);
    });

    it('rejects empty, zero and negative ids', () => {
        expect(is_valid('')).toBe(false);
        expect(is_valid(0)).toBe(false);
        expect(is_valid(-1)).toBe(false);
    });

    it('unwraps nested id objects', () => {
        expect(is_valid({ id: 5 })).toBe(true);
    });
});
