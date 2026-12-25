import { test } from 'node:test';
import assert from 'node:assert/strict';
import { Chess } from '../../vendor/chess.min.js';
import { legalDests } from '../../public/lib/board.js';

test('legalDests: every move by its from-square, castling and promotion included', () => {
    const start = legalDests(new Chess());
    assert.equal(start.size, 10);
    assert.deepEqual(start.get('g1').sort(), ['f3', 'h3']);
    const c = new Chess('4k3/P7/8/8/8/8/8/4K2R w K - 0 1');
    assert.ok(legalDests(c).get('e1').includes('g1'));
    assert.deepEqual([...new Set(legalDests(c).get('a7'))], ['a8']);
    assert.equal(legalDests(new Chess('7k/5Q2/6K1/8/8/8/8/8 b - - 0 1')).size, 0);
});
