export const formats = {
    ice: {
        length: 15,
        groups: [['company', 9], ['branch', 4], ['key', 2]],
        rowWidth: 16.2,
        narrowRowWidth: 9.1,
        good: '999000001000075',
        bad: '999000007000075',
    },
    rib: {
        length: 24,
        groups: [['bank', 3], ['city', 3], ['account', 16], ['key', 2]],
        rowWidth: 25.7,
        narrowRowWidth: 16.2,
        good: '007780000123456789012396',
        bad: '007780000123459789012396',
    },
};

export function cleanDigits(input) {
    return {
        digits: input.replace(/[^0-9]/g, ''),
        hadOtherCharacters: /[^0-9\s.\-]/.test(input),
    };
}

export function checkKey(digits) {
    let remainder = 0;

    for (const digit of `${digits}00`) {
        remainder = (remainder * 10 + Number(digit)) % 97;
    }

    return String(97 - remainder).padStart(2, '0');
}

export function stateOf(type, digits) {
    const { length } = formats[type];

    if (digits === '') {
        return 'empty';
    }

    if (digits.length < length) {
        return 'typing';
    }

    if (digits.length > length) {
        return 'long';
    }

    if (type === 'ice' && digits.startsWith('000000000')) {
        return 'zero';
    }

    return checkKey(digits.slice(0, -2)) === digits.slice(-2) ? 'ok' : 'bad';
}

export function ibanFor(rib) {
    return `MA64${rib}`.replace(/(.{4})/g, '$1 ').trim();
}
