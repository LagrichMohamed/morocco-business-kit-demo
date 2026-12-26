import assert from 'node:assert/strict';
import { test } from 'node:test';
import { parseAmount } from '../../resources/js/tva.js';
import { amountInWords } from '../../resources/js/words.js';

const cases = [
    ['0', 'zéro dirham'],
    ['0.01', 'un centime'],
    ['0.50', 'cinquante centimes'],
    ['1', 'un dirham'],
    ['1.50', 'un dirham et cinquante centimes'],
    ['2', 'deux dirhams'],
    ['21', 'vingt et un dirhams'],
    ['71', 'soixante et onze dirhams'],
    ['80', 'quatre-vingts dirhams'],
    ['81', 'quatre-vingt-un dirhams'],
    ['91', 'quatre-vingt-onze dirhams'],
    ['100', 'cent dirhams'],
    ['200', 'deux cents dirhams'],
    ['201', 'deux cent un dirhams'],
    ['1000', 'mille dirhams'],
    ['1290.50', 'mille deux cent quatre-vingt-dix dirhams et cinquante centimes'],
    ['1500.60', 'mille cinq cents dirhams et soixante centimes'],
    ['80000', 'quatre-vingt mille dirhams'],
    ['200000', 'deux cent mille dirhams'],
    ['1000000', 'un million de dirhams'],
    ['1500000', 'un million cinq cent mille dirhams'],
    ['2000000', 'deux millions de dirhams'],
    ['80000000', 'quatre-vingts millions de dirhams'],
    ['200000000.05', 'deux cents millions de dirhams et cinq centimes'],
    ['1000000000', 'un milliard de dirhams'],
    ['999999999999.99', 'neuf cent quatre-vingt-dix-neuf milliards neuf cent quatre-vingt-dix-neuf millions neuf cent quatre-vingt-dix-neuf mille neuf cent quatre-vingt-dix-neuf dirhams et quatre-vingt-dix-neuf centimes'],
];

for (const [amount, words] of cases) {
    test(`writes ${amount} in words`, () => {
        assert.equal(amountInWords(parseAmount(amount)), words);
    });
}

test('has no words above 12 digits before the comma', () => {
    assert.equal(amountInWords(parseAmount('1000000000000')), null);
});
