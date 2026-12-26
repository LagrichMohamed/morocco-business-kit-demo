const units = [
    'zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
    'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf',
];
const tens = { 2: 'vingt', 3: 'trente', 4: 'quarante', 5: 'cinquante', 6: 'soixante', 8: 'quatre-vingt' };
const largestAmount = 99_999_999_999_999n;

const join = (words) => words.filter(Boolean).join(' ');

function belowOneHundred(number) {
    if (number < 20) {
        return units[number];
    }

    const digit = Math.floor(number / 10);
    const ten = digit === 7 || digit === 9 ? digit - 1 : digit;
    const rest = number - ten * 10;

    if (rest === 0) {
        return tens[ten];
    }

    if (ten !== 8 && (rest === 1 || rest === 11)) {
        return `${tens[ten]} et ${units[rest]}`;
    }

    return `${tens[ten]}-${units[rest]}`;
}

function belowOneThousand(number) {
    const hundreds = Math.floor(number / 100);
    const rest = number % 100;

    return join([
        hundreds > 1 && units[hundreds],
        hundreds > 0 && 'cent',
        rest > 0 && belowOneHundred(rest),
    ]);
}

function withPluralEnding(number) {
    const endsInHundreds = number >= 200 && number % 100 === 0;
    const endsInEighty = number % 100 === 80;

    return `${belowOneThousand(number)}${endsInHundreds || endsInEighty ? 's' : ''}`;
}

function scale(count, name) {
    if (count === 0) {
        return '';
    }

    return count === 1 ? `un ${name}` : `${withPluralEnding(count)} ${name}s`;
}

function thousands(count) {
    if (count === 0) {
        return '';
    }

    return count === 1 ? 'mille' : `${belowOneThousand(count)} mille`;
}

function numberInWords(number) {
    if (number === 0) {
        return units[0];
    }

    return join([
        scale(Math.floor(number / 1_000_000_000), 'milliard'),
        scale(Math.floor(number / 1_000_000) % 1000, 'million'),
        thousands(Math.floor(number / 1000) % 1000),
        withPluralEnding(number % 1000),
    ]);
}

function dirhamsInWords(dirhams) {
    const words = numberInWords(dirhams);

    if (dirhams < 2) {
        return `${words} dirham`;
    }

    return dirhams % 1_000_000 === 0 ? `${words} de dirhams` : `${words} dirhams`;
}

function centimesInWords(centimes) {
    return `${numberInWords(centimes)} ${centimes === 1 ? 'centime' : 'centimes'}`;
}

export function amountInWords(amount) {
    if (amount > largestAmount) {
        return null;
    }

    const dirhams = Number(amount / 100n);
    const centimes = Number(amount % 100n);

    if (centimes === 0) {
        return dirhamsInWords(dirhams);
    }

    if (dirhams === 0) {
        return centimesInWords(centimes);
    }

    return `${dirhamsInWords(dirhams)} et ${centimesInWords(centimes)}`;
}
