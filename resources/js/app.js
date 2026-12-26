import { createInvoiceTab } from './invoice-tab.js';
import { caretAfter, createHistory, groupDigits, historyStepOf, readEdit } from './number-field.js';
import { cleanDigits, formats, ibanFor, stateOf } from './numbers.js';
import { calculateStampDuty, calculateTva, calculateWithholding, formatAmount, parseAmount } from './tva.js';
import { amountInWords } from './words.js';

const element = (id) => document.getElementById(id);
const pageData = JSON.parse(element('page-data').textContent);
const { texts, banks, withholdings, stampDuty } = pageData;

const tabs = ['ice', 'rib', 'tva', 'invoice'];
const sheetColors = {
    ice: 'var(--white-sheet)',
    rib: 'var(--mint-sheet)',
    tva: 'var(--yellow-sheet)',
    invoice: 'var(--kraft-sheet)',
};

const numbers = { ice: formats.ice.good, rib: formats.rib.good };
const histories = { ice: createHistory(numbers.ice), rib: createHistory(numbers.rib) };
const input = element('number');

let locale = storedLocale();
let tab = 'ice';
let hadOtherCharacters = false;
let stampShown = '';
let selectOnClick = false;

const invoiceTab = createInvoiceTab({
    items: pageData.invoiceItems,
    example: pageData.invoiceExample,
    exampleLines: pageData.invoiceExampleLines,
    getLocale: () => locale,
    getText: () => texts[locale],
    fill,
    messageFor,
});

function storedLocale() {
    try {
        const stored = localStorage.getItem('locale');

        return Object.hasOwn(texts, stored) ? stored : 'fr';
    } catch {
        return 'fr';
    }
}

function storeLocale() {
    try {
        localStorage.setItem('locale', locale);
    } catch {
        // Private browsing can block storage. The language still changes for this visit.
    }
}

function fill(text, values) {
    return Object.entries(values).reduce((filled, [name, value]) => filled.replace(`:${name}`, value), text);
}

function setText(id, text) {
    if (element(id).textContent !== text) {
        element(id).textContent = text;
    }
}

function messageFor(type, state, digits) {
    const text = texts[locale];
    const { length } = formats[type];

    if (state === 'ok') {
        return text.ok[type];
    }

    if (state === 'typing') {
        const missing = length - digits.length;

        return fill(missing === 1 ? text.typing_one : text.typing_many, { count: missing });
    }

    if (state === 'long') {
        return fill(text.long, { count: digits.length, total: length });
    }

    return text[state];
}

function noteFor(state) {
    const text = texts[locale];

    if (state === 'ok') {
        return text.ok_note[tab];
    }

    if (hadOtherCharacters) {
        return text.other_characters;
    }

    return state === 'bad' ? text.bad_note : '';
}

const penCircle = '<svg class="pen-circle" viewBox="0 0 100 60" preserveAspectRatio="none"><path pathLength="1" d="M58 3C22-1 2 14 3 33c1 18 26 26 52 24 27-2 43-14 42-31C96 9 70 1 40 7" fill="none" stroke="var(--pen)" stroke-width="3.5" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg>';

function stampSvg(title, key) {
    return `<svg viewBox="0 0 300 140" class="stamp h-auto w-full" role="img" aria-label="${title}"><g filter="url(#worn-ink)" fill="none" stroke="currentColor"><rect x="6" y="6" width="288" height="128" rx="10" stroke-width="6"/><rect x="16" y="16" width="268" height="108" rx="4" stroke-width="2"/><g fill="currentColor" stroke="none" text-anchor="middle" font-family="Archivo Variable,Cairo Variable,sans-serif"><text x="150" y="76" font-size="${locale === 'ar' ? 40 : 50}" font-weight="900" style="font-variation-settings:'wdth' 62;font-stretch:62%">${title}</text><path d="M34 90h232v2H34z"/><text x="150" y="113" font-size="17" font-weight="700">${key}</text></g></g></svg>`;
}

function renderGroups(state) {
    const { groups, length } = formats[tab];

    element('number-line').style.setProperty('--characters', length + groups.length - 1);
    element('number-groups').innerHTML = groups.map(([name, size]) => {
        const circle = name === 'key' && state === 'bad' ? penCircle : '';

        return `<div class="number-group" style="--digits:${size}"><div class="number-group-line">${circle}</div><span lang="${locale}">${texts[locale].groups[name]}</span></div>`;
    }).join('');
}

function renderBankDetails(state, digits) {
    if (tab !== 'rib' || state !== 'ok') {
        element('bank-details').innerHTML = '';

        return;
    }

    const text = texts[locale];
    const row = (name, value, font) => `<div class="flex flex-wrap gap-x-3"><dt class="w-16 text-soft">${name}</dt><dd class="${font} font-bold" dir="ltr">${value}</dd></div>`;

    element('bank-details').innerHTML = row(text.bank, banks[digits.slice(0, 3)] ?? text.unknown_bank, 'font-sans')
        + row('IBAN', ibanFor(digits), 'font-type');
}

function renderStamp(state, digits) {
    const wanted = state === 'ok' ? `${locale} ${tab} ${digits}` : '';

    if (wanted === stampShown) {
        return;
    }

    const text = texts[locale];
    stampShown = wanted;
    element('stamp').innerHTML = wanted
        ? `<div class="stamp-hit">${stampSvg(text.stamp, fill(text.stamp_key, { key: digits.slice(-2) }))}</div>`
        : '';
}

function renderNumber() {
    const text = texts[locale];
    const digits = numbers[tab];
    const state = stateOf(tab, digits);

    renderGroups(state);
    input.ariaInvalid = String(['bad', 'long', 'zero'].includes(state));
    setText('number-label', text.label[tab]);
    setText('digit-count', fill(text.digit_count, { count: digits.length, total: formats[tab].length }));
    setText('message', messageFor(tab, state, digits));
    element('message').style.color = ['bad', 'long', 'zero'].includes(state) ? 'var(--pen)' : '';
    setText('note', noteFor(state));
    element('official-check').hidden = tab !== 'ice' || state !== 'ok';
    renderBankDetails(state, digits);
    renderStamp(state, digits);
}

function renderTva() {
    const from = document.querySelector('[name=from]:checked').value;
    const rate = document.querySelector('[name=rate]:checked').value;
    const centimes = parseAmount(element('amount').value);
    const totals = centimes === null ? null : calculateTva(centimes, from, rate);

    setText('total-rate', `${rate} %`);
    setText('amount-error', totals ? '' : texts[locale].amount_error);

    for (const name of ['ht', 'tva', 'ttc']) {
        setText(`total-${name}`, totals ? formatAmount(totals[name]) : '–');
    }

    const words = totals && amountInWords(totals.ttc);

    setText('total-words', words ? `Arrêtée la présente facture à la somme de ${words}.` : '');
    renderExtras(totals);
}

function renderExtras(totals) {
    const chosen = Object.fromEntries(Object.entries(withholdings).map(([tax, cases]) => {
        const { value } = document.querySelector(`[name=withholding_${tax}]:checked`);

        return [tax, cases.find((item) => item.value === value)];
    }));
    const withheld = totals && calculateWithholding(totals, chosen.income_tax?.rate ?? 0, chosen.tva?.rate ?? 0);
    const amounts = {
        'withheld-income_tax': withheld?.incomeTax,
        'withheld-tva': withheld?.tva,
        'net-to-pay': withheld?.netToPay,
        'stamp-duty': totals && calculateStampDuty(totals.ttc, stampDuty.rate),
    };

    for (const [id, amount] of Object.entries(amounts)) {
        setText(id, totals ? formatAmount(amount) : '–');
    }

    for (const [tax, item] of Object.entries(chosen)) {
        setText(`withheld-${tax}-source`, item ? `${item.rate} % · ${item.article}` : '');
    }

    setText('stamp-duty-source', `${stampDuty.rate.replace('.', ',')} % · ${stampDuty.article}`);
}

function renderTexts() {
    document.documentElement.lang = locale;
    document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';

    document.querySelectorAll('[data-text]').forEach((node) => {
        node.textContent = texts[locale][node.dataset.text];
    });
    document.querySelectorAll('[data-withholding]').forEach((node) => {
        const cases = Object.values(withholdings).flat();

        node.textContent = cases.find(({ value }) => value === node.dataset.withholding).labels[locale];
    });
    document.querySelectorAll('[data-copy] button').forEach((button) => {
        button.ariaLabel = texts[locale].copy;
    });
    document.querySelectorAll('[data-locale]').forEach((button) => {
        button.ariaPressed = String(button.dataset.locale === locale);
    });
}

function renderSheets() {
    const [middle, back, last] = tabs.filter((name) => name !== tab);

    element('sheet').style.setProperty('--paper', sheetColors[tab]);
    element('sheet-middle').style.background = sheetColors[middle];
    element('sheet-back').style.background = sheetColors[back];
    element('sheet-last').style.background = sheetColors[last];
    element('sheet').setAttribute('aria-labelledby', `tab-${tab}`);

    document.querySelectorAll('[data-tab]').forEach((button) => {
        const isOpen = button.dataset.tab === tab;

        button.ariaSelected = String(isOpen);
        button.tabIndex = isOpen ? 0 : -1;
        button.style.transform = isOpen ? '' : 'translateY(5px)';
    });

    element('number-panel').hidden = !formats[tab];
    element('tva-panel').hidden = tab !== 'tva';
    element('invoice-panel').hidden = tab !== 'invoice';
    document.body.dataset.tab = tab;
}

function render() {
    renderTexts();
    renderSheets();

    if (tab === 'tva') {
        renderTva();

        return;
    }

    if (tab === 'invoice') {
        invoiceTab.render();

        return;
    }

    input.value = groupDigits(tab, numbers[tab]);
    renderNumber();
}

function setNumber(digits) {
    numbers[tab] = digits;
    histories[tab].add({ digits, before: digits.length });
    hadOtherCharacters = false;
    input.value = groupDigits(tab, digits);
    renderNumber();
}

function openTab(name) {
    tab = name;
    hadOtherCharacters = false;
    stampShown = '';
    render();
}

element('languages').addEventListener('click', (event) => {
    const chosen = event.target.closest('[data-locale]');

    if (!chosen) {
        return;
    }

    locale = chosen.dataset.locale;
    storeLocale();
    render();
});

element('tabs').addEventListener('click', (event) => {
    const chosen = event.target.closest('[data-tab]');

    if (chosen) {
        openTab(chosen.dataset.tab);
    }
});

element('tabs').addEventListener('keydown', (event) => {
    const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];

    if (!step) {
        return;
    }

    const direction = locale === 'ar' ? -step : step;

    openTab(tabs[(tabs.indexOf(tab) + direction + tabs.length) % tabs.length]);
    element(`tab-${tab}`).focus();
});

function showEdit({ digits, before, hadOtherCharacters: removedCharacters = false }) {
    const grouped = groupDigits(tab, digits);

    numbers[tab] = digits;
    hadOtherCharacters = removedCharacters;

    if (input.value !== grouped) {
        const caret = caretAfter(grouped, before);

        input.value = grouped;
        input.setSelectionRange(caret, caret);
    }

    renderNumber();
}

input.addEventListener('beforeinput', () => {
    histories[tab].moveCaret(cleanDigits(input.value.slice(0, input.selectionEnd)).digits.length);
});

input.addEventListener('input', (event) => {
    // Undo can also come from a menu or a gesture, without a key.
    const step = { historyUndo: 'undo', historyRedo: 'redo' }[event.inputType];

    if (step) {
        showEdit(histories[tab][step]());

        return;
    }

    const edit = readEdit(numbers[tab], input.value, input.selectionStart, event.inputType);

    histories[tab].add({ digits: edit.digits, before: edit.before });
    showEdit(edit);
});

input.addEventListener('keydown', (event) => {
    const step = historyStepOf(event);

    if (step) {
        event.preventDefault();
        showEdit(histories[tab][step]());
    }
});

// The page opens with an example. The first click selects all of it, so typing or pasting replaces it.
input.addEventListener('focus', () => {
    selectOnClick = [formats[tab].good, formats[tab].bad].includes(numbers[tab]);
});

input.addEventListener('click', () => {
    if (selectOnClick) {
        input.select();
    }

    selectOnClick = false;
});

element('example-good').addEventListener('click', () => setNumber(formats[tab].good));
element('example-bad').addEventListener('click', () => setNumber(formats[tab].bad));
element('clear').addEventListener('click', () => {
    setNumber('');
    input.focus();
});

element('tva-panel').addEventListener('input', renderTva);

document.querySelectorAll('[data-copy]').forEach((line) => {
    const source = line.querySelector('[data-copy-source]');
    const button = line.querySelector('button');
    const showCopied = (copied) => {
        button.querySelector('[data-icon=copy]').classList.toggle('hidden', copied);
        button.querySelector('[data-icon=check]').classList.toggle('hidden', !copied);
        button.ariaLabel = copied ? texts[locale].copied : texts[locale].copy;
    };

    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(source.textContent);
            showCopied(true);
            setTimeout(() => showCopied(false), 1600);
        } catch {
            getSelection().selectAllChildren(source);
        }
    });
});

render();
