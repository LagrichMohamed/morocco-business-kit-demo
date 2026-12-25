import assert from 'node:assert/strict';
import { test } from 'node:test';
import { cleanDigits, formats, ibanFor, stateOf } from '../../resources/js/numbers.js';

const rib = '007780000123456789012396';

test('accepts well-formed ICE numbers', () => {
    for (const ice of ['999000001000075', '999000001000172', '999000002000048', '012345678000016', '999000090000097']) {
        assert.equal(stateOf('ice', ice), 'ok', ice);
    }
});

test('rejects badly formed ICE numbers', () => {
    assert.equal(stateOf('ice', '999000090000000'), 'bad');
    assert.equal(stateOf('ice', '999000001000076'), 'bad');
    assert.equal(stateOf('ice', '000000000000097'), 'zero');
    assert.equal(stateOf('ice', '99900000100007'), 'typing');
    assert.equal(stateOf('ice', '9990000010000750'), 'long');
    assert.equal(stateOf('ice', ''), 'empty');
});

test('accepts well-formed RIB numbers, even with an unknown bank', () => {
    for (const number of [rib, '011780000123456789012386', '230780000123456789012372', '350780000123456789012363', '999780000123456789012341']) {
        assert.equal(stateOf('rib', number), 'ok', number);
    }
});

test('catches every single wrong digit in a RIB', () => {
    let checked = 0;

    for (let index = 0; index < rib.length; index++) {
        for (const digit of '0123456789') {
            if (digit === rib[index]) {
                continue;
            }

            assert.equal(stateOf('rib', rib.slice(0, index) + digit + rib.slice(index + 1)), 'bad');
            checked++;
        }
    }

    assert.equal(checked, 216);
});

test('catches swapped neighbouring digits in a RIB', () => {
    for (let index = 0; index < rib.length - 1; index++) {
        if (rib[index] === rib[index + 1]) {
            continue;
        }

        const swapped = rib.slice(0, index) + rib[index + 1] + rib[index] + rib.slice(index + 2);
        assert.equal(stateOf('rib', swapped), 'bad', swapped);
    }
});

test('has one working and one failing example for each number', () => {
    for (const type of ['ice', 'rib']) {
        assert.equal(stateOf(type, formats[type].good), 'ok');
        assert.equal(stateOf(type, formats[type].bad), 'bad');
    }
});

test('removes separators quietly and reports other characters', () => {
    assert.deepEqual(cleanDigits('999 000.001-0000\u00a075\t'), { digits: '999000001000075', hadOtherCharacters: false });
    assert.deepEqual(cleanDigits('99A9'), { digits: '999', hadOtherCharacters: true });
    assert.deepEqual(cleanDigits('٩٩٩'), { digits: '', hadOtherCharacters: true });
});

test('converts a RIB to a spaced IBAN', () => {
    assert.equal(ibanFor(rib), 'MA64 0077 8000 0123 4567 8901 2396');
});
