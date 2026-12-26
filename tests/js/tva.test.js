import assert from 'node:assert/strict';
import { test } from 'node:test';
import { calculateStampDuty, calculateTva, calculateWithholding, formatAmount, parseAmount } from '../../resources/js/tva.js';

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
    for (const amount of ['', '-1', '1.234', '1e3', 'abc', '1.', '1234567890123']) {
        assert.equal(parseAmount(amount), null, amount);
    }
});

test('calculates withholding tax and the net to pay', () => {
    const cases = [
        ['10000', 5, 75, 50000n, 150000n, 1000000n],
        ['10000', 10, 75, 100000n, 150000n, 950000n],
        ['10000', 5, 100, 50000n, 200000n, 950000n],
        ['10000', 0, 0, 0n, 0n, 1200000n],
    ];

    for (const [ht, incomeTaxRate, tvaRate, incomeTax, tva, netToPay] of cases) {
        const totals = calculateTva(parseAmount(ht), 'ht', 20);

        assert.deepEqual(calculateWithholding(totals, incomeTaxRate, tvaRate), { incomeTax, tva, netToPay });
    }
});

test('calculates stamp duty on a cash payment', () => {
    for (const [amount, duty] of [['50000.00', 12500n], ['1464.98', 366n], ['2.00', 1n], ['1.99', 0n]]) {
        assert.equal(calculateStampDuty(parseAmount(amount), '0.25'), duty, amount);
    }
});

test('formats amounts the French way', () => {
    assert.equal(formatAmount(123456789n), '1\u00a0234\u00a0567,89');
    assert.equal(formatAmount(5n), '0,05');
});
