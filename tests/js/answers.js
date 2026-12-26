import { json } from 'node:stream/consumers';
import { cleanDigits, ibanFor, stateOf } from '../../resources/js/numbers.js';
import { calculateTva, parseAmount } from '../../resources/js/tva.js';
import { amountInWords } from '../../resources/js/words.js';

const { ices, ribs, amounts, rates } = await json(process.stdin);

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

function words(amount) {
    const centimes = parseAmount(amount);

    return centimes === null ? null : amountInWords(centimes);
}

const answers = {
    ices: ices.map((ice) => isWellFormed('ice', ice)),
    ribs: ribs.map((rib) => (isWellFormed('rib', rib) ? ibanFor(cleanDigits(rib).digits).replaceAll(' ', '') : null)),
    tva: amounts.map((amount) => rates.map((rate) => [totals(amount, 'ht', rate), totals(amount, 'ttc', rate)])),
    words: amounts.map(words),
};

process.stdout.write(JSON.stringify(answers));
