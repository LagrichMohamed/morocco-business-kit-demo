import assert from 'node:assert/strict';
import { test } from 'node:test';
import { calculateTva, formatAmount, parseAmount } from '../../resources/js/tva.js';

const cases = [
    ['1000', 'ht', 20, 100000n, 20000n, 120000n],
    ['99.99', 'ht', 20, 9999n, 2000n, 11999n],
    ['33.33', 'ht', 10, 3333n, 333n, 3666n],
    ['0.05', 'ht', 10, 5n, 1n, 6n],
    ['0.02', 'ht', 20, 2n, 0n, 2n],
    ['100', 'ttc', 20, 8333n, 1667n, 10000n],
    ['99.99', 'ttc', 10, 9090n, 909n, 9999n],
];

for (const [amount, from, rate, ht, tva, ttc] of cases) {
    test(`calculates TVA from ${from} ${amount} at ${rate}%`, () => {
        assert.deepEqual(calculateTva(parseAmount(amount), from, rate), { ht, tva, ttc });
    });
}

test('accepts a comma and spaces in an amount', () => {
    assert.equal(parseAmount('1 250,5'), 125050n);
});

test('rejects invalid amounts', () => {
    for (const amount of ['', '-1', '1.234', '1e3', 'abc', '1.', '12345678901234']) {
        assert.equal(parseAmount(amount), null, amount);
    }
});

test('formats amounts the French way', () => {
    assert.equal(formatAmount(123456789n), '1\u00a0234\u00a0567,89');
    assert.equal(formatAmount(5n), '0,05');
});
