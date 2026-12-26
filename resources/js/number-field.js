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
