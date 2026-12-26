import { json } from 'node:stream/consumers';
import { invoiceTotals, missingItems } from '../../resources/js/invoice.js';
import { cleanDigits, ibanFor, stateOf } from '../../resources/js/numbers.js';
import { calculateStampDuty, calculateTva, calculateWithholding, parseAmount } from '../../resources/js/tva.js';
import { amountInWords } from '../../resources/js/words.js';

const { ices, ribs, amounts, rates, withholdings, stampDutyRate, lines, items, invoices } = await json(process.stdin);

function isWellFormed(type, input) {
    const { digits, hadOtherCharacters } = cleanDigits(input);

    return !hadOtherCharacters && stateOf(type, digits) === 'ok';
}

function totals(amount, from, rate) {
    const centimes = parseAmount(amount);

    if (centimes === null) {
        return null;
    }

    const { ht, tva, ttc } = calculateTva(centimes, from, rate);

    return [Number(ht), Number(tva), Number(ttc)];
}

function withheld(amount, rate, [incomeTaxRate, tvaRate]) {
    const centimes = parseAmount(amount);

    if (centimes === null) {
        return null;
    }

    const { incomeTax, tva, netToPay } = calculateWithholding(calculateTva(centimes, 'ht', rate), incomeTaxRate, tvaRate);

    return [Number(incomeTax), Number(tva), Number(netToPay)];
}

function stampDuty(amount) {
    const centimes = parseAmount(amount);

    return centimes === null ? null : Number(calculateStampDuty(centimes, stampDutyRate));
}

function totalsOfInvoice(invoiceLines) {
    const totals = invoiceTotals(invoiceLines);

    return totals && {
        ht: Number(totals.ht),
        tva: Number(totals.tva),
        ttc: Number(totals.ttc),
        lines: totals.lines.map(Number),
        rates: totals.rates.map(({ rate, ht, tva }) => [rate, Number(ht), Number(tva)]),
    };
}

function words(amount) {
    const centimes = parseAmount(amount);

    return centimes === null ? null : amountInWords(centimes);
}

const answers = {
    ices: ices.map((ice) => isWellFormed('ice', ice)),
    ribs: ribs.map((rib) => (isWellFormed('rib', rib) ? ibanFor(cleanDigits(rib).digits).replaceAll(' ', '') : null)),
    tva: amounts.map((amount) => rates.map((rate) => [totals(amount, 'ht', rate), totals(amount, 'ttc', rate)])),
    words: amounts.map(words),
    withholding: amounts.map((amount) => rates.map((rate) => withholdings.map((pair) => withheld(amount, rate, pair)))),
    stampDuty: amounts.map(stampDuty),
    invoiceTotals: lines.map(totalsOfInvoice),
    missing: invoices.map(({ conditions, values, lines: invoiceLines }) =>
        missingItems(items, conditions, { values, lines: invoiceLines }).map(({ key }) => key)),
};

process.stdout.write(JSON.stringify(answers));
