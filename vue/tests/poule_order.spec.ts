/**
 * Unit tests for the hardcoded standard poule orders.
 *
 * These tests verify the invariants of the order table: complete round
 * robin coverage per poule size and stable lookup.
 *
 * Suggestions for the team Tester to extend these tests:
 * - cross-check individual entries of the table against the official
 *   standard listing for MD-7 (pools 2..12)
 * - add regression tests if the order table is ever extended to larger
 *   poules
 */
import { describe, expect, it } from 'vitest';
import { MAX_POULE_SIZE, pouleOrder } from '@/lib/poule_order';

describe('poule_order', () => {
    it('supports poules from 2 to 12 participants', () => {
        expect(MAX_POULE_SIZE).toBe(12);
        for (let size = 2; size <= 12; size++) {
            expect(pouleOrder(size).length).toBeGreaterThan(0);
        }
        expect(pouleOrder(1)).toEqual([]);
        expect(pouleOrder(13)).toEqual([]);
    });

    it('contains every pair exactly once for each poule size', () => {
        for (let size = 2; size <= 12; size++) {
            const order = pouleOrder(size);
            // each unordered pair is played exactly once: n*(n-1)/2 matches,
            // listed in a single direction (a-b = sheet position a against b)
            expect(order.length).toBe(size * (size - 1) / 2);
            const seen = new Set<string>();
            for (const [a, b] of order) {
                expect(a).toBeGreaterThanOrEqual(1);
                expect(a).toBeLessThanOrEqual(size);
                expect(b).toBeGreaterThanOrEqual(1);
                expect(b).toBeLessThanOrEqual(size);
                expect(a).not.toBe(b);
                const key = a < b ? `${a}-${b}` : `${b}-${a}`;
                expect(seen.has(key)).toBe(false);
                seen.add(key);
            }
            expect(seen.size).toBe(size * (size - 1) / 2);
        }
    });

    it('returns the known order for a pool of 3', () => {
        expect(pouleOrder(3)).toEqual([[1, 2], [1, 3], [2, 3]]);
    });

    it('returns the known order for a pool of 4', () => {
        expect(pouleOrder(4)).toEqual([[1, 4], [2, 3], [1, 3], [2, 4], [3, 4], [1, 2]]);
    });
});
