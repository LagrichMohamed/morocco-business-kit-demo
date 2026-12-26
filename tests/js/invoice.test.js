import assert from 'node:assert/strict';
import { test } from 'node:test';
import { missingItems, neededItems } from '../../resources/js/invoice.js';

const items = [
    { key: 'number', condition: null },
    { key: 'client_ice', condition: 'client_is_business' },
    { key: 'tva', condition: 'tva_charged' },
    { key: 'exemption', condition: 'tva_exempt' },
];
const keys = (list) => list.map(({ key }) => key);

test('needs the items whose condition is chosen, and those without a condition', () => {
    assert.deepEqual(keys(neededItems(items, ['client_is_business', 'tva_charged'])), ['number', 'client_ice', 'tva']);
    assert.deepEqual(keys(neededItems(items, ['', 'tva_exempt'])), ['number', 'exemption']);
});

test('lists the needed items that are not on the invoice', () => {
    const conditions = ['client_is_business', 'tva_charged'];

    assert.deepEqual(keys(missingItems(items, conditions, [])), ['number', 'client_ice', 'tva']);
    assert.deepEqual(keys(missingItems(items, conditions, ['number', 'tva'])), ['client_ice']);
    assert.deepEqual(keys(missingItems(items, conditions, ['number', 'client_ice', 'tva'])), []);
});

test('ignores a tick on an item that is no longer needed', () => {
    assert.deepEqual(keys(missingItems(items, ['', 'tva_exempt'], ['number', 'tva'])), ['exemption']);
});
