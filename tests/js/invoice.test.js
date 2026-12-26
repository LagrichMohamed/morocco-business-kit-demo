import assert from 'node:assert/strict';
import { test } from 'node:test';
import { invoiceTotals, missingItems, neededItems } from '../../resources/js/invoice.js';

const items = [
    { key: 'number', condition: null, kind: 'text' },
    { key: 'client_ice', condition: 'client_is_business', kind: 'ice' },
    { key: 'lines', condition: null, kind: 'lines' },
    { key: 'tva', condition: 'tva_charged', kind: 'calculated' },
    { key: 'exemption', condition: 'tva_exempt', kind: 'text' },
];
const taxedToBusiness = ['client_is_business', 'tva_charged'];
const line = { description: 'Conseil', quantity: '3', price: '333.33', rate: 20 };
const complete = { values: { number: 'F-1', client_ice: '999000001000075' }, lines: [line] };
const keys = (list) => list.map(({ key }) => key);
const totalsOf = (lines) => {
    const { ht, tva, ttc } = invoiceTotals(lines);

    return [ht, tva, ttc];
};

test('needs the items whose condition is chosen, and those without a condition', () => {
    assert.deepEqual(keys(neededItems(items, taxedToBusiness)), ['number', 'client_ice', 'lines', 'tva']);
    assert.deepEqual(keys(neededItems(items, ['', 'tva_exempt'])), ['number', 'lines', 'exemption']);
});

test('finds nothing missing on a complete invoice', () => {
    assert.deepEqual(missingItems(items, taxedToBusiness, complete), []);
});

test('lists what is empty, but not the TVA that the page calculates', () => {
    const empty = { values: {}, lines: [{ description: '', quantity: '', price: '', rate: 20 }] };

    assert.deepEqual(keys(missingItems(items, taxedToBusiness, empty)), ['number', 'client_ice', 'lines']);
    assert.deepEqual(keys(missingItems(items, ['', 'tva_exempt'], empty)), ['number', 'lines', 'exemption']);
});

test('treats blank spaces as empty', () => {
    const values = { ...complete.values, number: ' \u00a0 ' };

    assert.deepEqual(keys(missingItems(items, taxedToBusiness, { ...complete, values })), ['number']);
});

test('needs a description, a quantity and a price on every line', () => {
    for (const name of ['description', 'quantity', 'price']) {
        const lines = [line, { ...line, [name]: ' ' }];

        assert.deepEqual(keys(missingItems(items, taxedToBusiness, { ...complete, lines })), ['lines']);
    }

    assert.deepEqual(keys(missingItems(items, taxedToBusiness, { ...complete, lines: [] })), ['lines']);
});

test('reports a new item of the kit without any change here', () => {
    const withNewItem = [...items, { key: 'brand_new', condition: null, kind: 'text' }];

    assert.deepEqual(keys(missingItems(withNewItem, taxedToBusiness, complete)), ['brand_new']);
});

test('totals several lines with one TVA amount per rate, highest rate first', () => {
    const totals = invoiceTotals([
        { quantity: '1,5', price: '99,99', rate: 10 },
        { quantity: '3', price: '333.33', rate: 20 },
        { quantity: '2', price: '50', rate: 0 },
    ]);

    assert.deepEqual(totals, {
        lines: [14999n, 99999n, 10000n],
        rates: [
            { rate: 20, ht: 99999n, tva: 20000n },
            { rate: 10, ht: 14999n, tva: 1500n },
            { rate: 0, ht: 10000n, tva: 0n },
        ],
        ht: 124998n,
        tva: 21500n,
        ttc: 146498n,
    });
});

test('calculates TVA on the sum of the lines, not line by line', () => {
    assert.deepEqual(totalsOf(Array(3).fill({ quantity: '1', price: '0.02', rate: 20 })), [6n, 1n, 7n]);
});

test('rounds a line half up, with up to three decimals in the quantity', () => {
    assert.deepEqual(totalsOf([{ quantity: '0.5', price: '0.01', rate: 0 }]), [1n, 0n, 1n]);
    assert.deepEqual(totalsOf([{ quantity: '0.499', price: '0.01', rate: 0 }]), [0n, 0n, 0n]);
    assert.deepEqual(totalsOf([{ quantity: '1.005', price: '10', rate: 10 }]), [1005n, 101n, 1106n]);
});

test('has no totals when a line cannot be read or is too large', () => {
    for (const wrong of [{ quantity: '-1' }, { quantity: '1.0001' }, { quantity: 'abc' }, { price: '1.005' }, { price: '' }]) {
        assert.equal(invoiceTotals([line, { ...line, ...wrong }]), null);
    }

    assert.equal(invoiceTotals([{ quantity: '999999999999', price: '999999999999.99', rate: 20 }]), null);
});

test('totals an invoice without lines to zero', () => {
    assert.deepEqual(invoiceTotals([]), { lines: [], rates: [], ht: 0n, tva: 0n, ttc: 0n });
});
