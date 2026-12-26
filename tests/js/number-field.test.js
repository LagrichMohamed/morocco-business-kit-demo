import assert from 'node:assert/strict';
import { test } from 'node:test';
import { caretAfter, groupDigits, readEdit } from '../../resources/js/number-field.js';

const ice = '999000001000075';

test('groups the digits of an ICE and a RIB', () => {
    assert.equal(groupDigits('ice', ice), '999000001 0000 75');
    assert.equal(groupDigits('rib', '007780000123456789012396'), '007 780 0001234567890123 96');
});

test('adds a space only once the next group starts', () => {
    assert.equal(groupDigits('ice', ''), '');
    assert.equal(groupDigits('ice', '999000001'), '999000001');
    assert.equal(groupDigits('ice', '9990000010'), '999000001 0');
});

test('keeps digits that are too many in the last group', () => {
    assert.equal(groupDigits('ice', `${ice}12`), '999000001 0000 7512');
});

test('keeps the caret after the same digit', () => {
    assert.equal(caretAfter('999000001 0000 75', 0), 0);
    assert.equal(caretAfter('999000001 0000 75', 9), 9);
    assert.equal(caretAfter('999000001 0000 75', 10), 11);
    assert.equal(caretAfter('999000001 0000 75', 15), 17);
});

test('reads a pasted number with spaces, dots or hyphens', () => {
    assert.deepEqual(readEdit('', '999 000-001.0000 75', 19, 'insertFromPaste'), { digits: ice, before: 15, hadOtherCharacters: false });
    assert.equal(readEdit('', `ICE ${ice}`, 19, 'insertFromPaste').hadOtherCharacters, true);
});

test('deletes a digit when only the space between two groups was deleted', () => {
    assert.deepEqual(readEdit(ice, '9990000010000 75', 9, 'deleteContentBackward'), { digits: '99900000000075', before: 8, hadOtherCharacters: false });
    assert.deepEqual(readEdit(ice, '9990000010000 75', 9, 'deleteContentForward'), { digits: '99900000100075', before: 9, hadOtherCharacters: false });
});
