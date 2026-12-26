export const divideHalfUp = (amount, divisor) => (2n * amount + divisor) / (2n * divisor);

export function parseAmount(input) {
    const match = /^(\d{1,12})(?:[.,](\d{1,2}))?$/.exec(input.replace(/\s/g, ''));

    if (!match) {
        return null;
    }

    return BigInt(match[1]) * 100n + BigInt((match[2] ?? '').padEnd(2, '0'));
}

export function calculateTva(centimes, from, rate) {
    const percent = BigInt(rate);

    if (from === 'ht') {
        const tva = divideHalfUp(centimes * percent, 100n);

        return { ht: centimes, tva, ttc: centimes + tva };
    }

    const ht = divideHalfUp(centimes * 100n, 100n + percent);

    return { ht, tva: centimes - ht, ttc: centimes };
}

export function calculateWithholding({ ht, tva, ttc }, incomeTaxRate, tvaRate) {
    const incomeTaxWithheld = divideHalfUp(ht * BigInt(incomeTaxRate), 100n);
    const tvaWithheld = divideHalfUp(tva * BigInt(tvaRate), 100n);

    return { incomeTax: incomeTaxWithheld, tva: tvaWithheld, netToPay: ttc - incomeTaxWithheld - tvaWithheld };
}

export function calculateStampDuty(amount, rate) {
    return divideHalfUp(amount * parseAmount(rate), 100n * 100n);
}

export function formatAmount(centimes) {
    const dirhams = String(centimes / 100n).replace(/\B(?=(\d{3})+$)/g, '\u00a0');

    return `${dirhams},${String(centimes % 100n).padStart(2, '0')}`;
}
