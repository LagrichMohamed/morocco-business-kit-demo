import { divideHalfUp, parseAmount } from './tva.js';

const largestInteger = 2n ** 63n - 1n;

const isBlank = (value) => (value ?? '').trim() === '';

function isMissing(item, { values, lines }) {
    if (item.kind === 'calculated') {
        return false;
    }

    if (item.kind === 'lines') {
        return lines.length === 0 || lines.some((line) => emptyFields(line).length > 0);
    }

    return isBlank(values[item.key]);
}

export function neededItems(items, conditions) {
    return items.filter(({ condition }) => condition === null || conditions.includes(condition));
}

export function missingItems(items, conditions, invoice) {
    return neededItems(items, conditions).filter((item) => isMissing(item, invoice));
}

export function emptyFields(line) {
    return ['description', 'quantity', 'price'].filter((name) => isBlank(line[name]));
}

export function parseQuantity(input) {
    const match = /^(\d{1,12})(?:[.,](\d{1,3}))?$/.exec(input.replace(/\s/g, ''));

    return match && BigInt(match[1]) * 1000n + BigInt((match[2] ?? '').padEnd(3, '0'));
}

export function lineTotal({ quantity, price }) {
    const thousandths = parseQuantity(quantity);
    const centimes = parseAmount(price);

    if (thousandths === null || centimes === null || thousandths * centimes > largestInteger) {
        return null;
    }

    return divideHalfUp(thousandths * centimes, 1000n);
}

export function invoiceTotals(invoiceLines) {
    const lines = invoiceLines.map(lineTotal);

    if (lines.includes(null)) {
        return null;
    }

    const htByRate = new Map();

    invoiceLines.forEach(({ rate }, index) => {
        htByRate.set(rate, (htByRate.get(rate) ?? 0n) + lines[index]);
    });

    const rates = [...htByRate]
        .sort(([first], [second]) => second - first)
        .map(([rate, ht]) => ({ rate, ht, tva: divideHalfUp(ht * BigInt(rate), 100n) }));
    const sum = (name) => rates.reduce((total, amounts) => total + amounts[name], 0n);
    const ht = sum('ht');
    const tva = sum('tva');

    return { lines, rates, ht, tva, ttc: ht + tva };
}
