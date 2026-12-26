import { cleanDigits, formats } from './numbers.js';

const longestInput = 34;

export function groupDigits(type, digits) {
    const parts = [];
    let start = 0;

    formats[type].groups.forEach(([, size], index, groups) => {
        const isLast = index === groups.length - 1;

        parts.push(digits.slice(start, isLast ? undefined : start + size));
        start += size;
    });

    return parts.filter(Boolean).join(' ');
}

export function caretAfter(grouped, digitCount) {
    let seen = 0;

    for (let index = 0; index < grouped.length; index++) {
        if (seen === digitCount) {
            return index;
        }

        seen += grouped[index] === ' ' ? 0 : 1;
    }

    return grouped.length;
}

/** Deleting only the space between two groups deletes the digit beside it, as people expect. */
export function readEdit(previousDigits, value, caret, inputType) {
    const cleaned = cleanDigits(value);
    let { digits } = cleaned;
    let before = cleanDigits(value.slice(0, caret)).digits.length;

    if (digits === previousDigits && inputType === 'deleteContentBackward' && before > 0) {
        before--;
        digits = digits.slice(0, before) + digits.slice(before + 1);
    }

    if (digits === previousDigits && inputType === 'deleteContentForward') {
        digits = digits.slice(0, before) + digits.slice(before + 1);
    }

    return { digits: digits.slice(0, longestInput), before, hadOtherCharacters: cleaned.hadOtherCharacters };
}

/** Browsers lose their own undo history when a page rewrites the text of a field, so the field keeps one. */
export function createHistory(digits) {
    const states = [{ digits, before: digits.length }];
    let current = 0;

    return {
        moveCaret(before) {
            states[current].before = before;
        },

        add(state) {
            if (state.digits !== states[current].digits) {
                current++;
                states.splice(current, states.length, state);
            }
        },

        undo() {
            current = Math.max(current - 1, 0);

            return states[current];
        },

        redo() {
            current = Math.min(current + 1, states.length - 1);

            return states[current];
        },
    };
}

export function historyStepOf({ key, code, ctrlKey, metaKey, altKey, shiftKey }) {
    if (altKey || ctrlKey === metaKey) {
        return null;
    }

    // On an Arabic keyboard the key is not a Latin letter, so its place on the keyboard counts.
    const letter = /^[a-z]$/i.test(key) ? key.toLowerCase() : { KeyZ: 'z', KeyY: 'y' }[code];

    if (letter === 'z') {
        return shiftKey ? 'redo' : 'undo';
    }

    return letter === 'y' && ctrlKey ? 'redo' : null;
}
