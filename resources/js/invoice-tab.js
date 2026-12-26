import { emptyFields, invoiceTotals, lineTotal, missingItems, neededItems, parseQuantity } from './invoice.js';
import { createLogo } from './logo.js';
import { cleanDigits, stateOf } from './numbers.js';
import { drawPaper, totalRows } from './paper.js';
import { formatAmount, parseAmount } from './tva.js';
import { amountInWords } from './words.js';

const element = (id) => document.getElementById(id);
const field = (key) => element(`invoice-${key}`);
const longestIce = 20;

export function createInvoiceTab({ items, example, exampleLines, getLocale, getText, fill, messageFor }) {
    const panel = element('invoice-panel');
    const list = element('invoice-lines');
    const written = items.filter(({ kind }) => !['lines', 'calculated'].includes(kind));
    const withOtherCharacters = new Set();
    const logo = createLogo(() => render());
    let marksMissing = false;

    const rows = () => [...list.children];
    const control = (row, name) => row.querySelector(`[name=${name}]`);
    const conditions = () => [...element('invoice-choices').querySelectorAll(':checked')].map(({ value }) => value);
    const showsRates = () => conditions().some((condition) => items.some((item) => item.kind === 'calculated' && item.condition === condition));

    function readLine(row) {
        const rate = showsRates() ? Number(control(row, 'rate').value) : 0;

        return {
            description: control(row, 'description').value,
            quantity: control(row, 'quantity').value,
            price: control(row, 'price').value,
            rate,
        };
    }

    function readInvoice() {
        return {
            values: Object.fromEntries(written.map(({ key }) => [key, field(key).value])),
            lines: rows().map(readLine),
        };
    }

    const isUntouched = (line) => emptyFields(line).length === 3;

    function isEmpty({ values, lines }) {
        const texts = [...Object.values(values), field('seller_address').value];

        return logo.image() === null && texts.every((value) => value.trim() === '') && lines.every(isUntouched);
    }

    function mark(node, text, article = '') {
        const reference = document.createElement('bdi');

        node.lang = getLocale();
        reference.lang = 'fr';
        reference.className = 'whitespace-nowrap';
        reference.textContent = article;
        node.replaceChildren(text, ...(article ? [' · ', reference] : []));
    }

    function iceProblem(item, value) {
        const state = stateOf('ice', value);

        if (state === 'ok') {
            return '';
        }

        if (withOtherCharacters.has(item.key)) {
            return getText().other_characters;
        }

        if (state === 'empty' || (state === 'typing' && !marksMissing)) {
            return '';
        }

        return messageFor('ice', state, value);
    }

    function renderFields(needed, missing, { values }) {
        for (const item of written) {
            const problem = item.kind === 'ice' ? iceProblem(item, values[item.key]) : '';
            const isMissing = marksMissing && missing.includes(item);

            document.querySelector(`#invoice [data-item=${item.key}]`).hidden = !needed.includes(item);
            field(item.key).placeholder = isMissing ? '' : item.labels[getLocale()];
            field(item.key).ariaInvalid = String(isMissing || problem !== '');

            if (isMissing) {
                mark(element(`mark-${item.key}`), item.labels[getLocale()], item.article);
            } else {
                mark(element(`mark-${item.key}`), problem);
            }
        }
    }

    function renderLogo() {
        const image = logo.image();
        const preview = element('invoice-logo-preview');
        const label = field('logo').closest('label');

        if (image) {
            preview.src = image.src;
        } else {
            preview.removeAttribute('src');
        }

        preview.hidden = !image;
        label.lang = getLocale();
        label.querySelector('[data-text=logo_choose]').hidden = image !== null;
        label.querySelector('[data-text=logo_change]').hidden = image === null;
        element('invoice-logo-remove').lang = getLocale();
        element('invoice-logo-remove').hidden = !image;
        mark(element('mark-logo'), logo.hasFailed() ? getText().logo_error : '');
    }

    function renderLine(row, line) {
        const empty = marksMissing ? emptyFields(line) : [];
        const total = lineTotal(line);
        const wrong = [
            ...(line.quantity.trim() !== '' && parseQuantity(line.quantity) === null ? ['quantity'] : []),
            ...(line.price.trim() !== '' && parseAmount(line.price) === null ? ['price'] : []),
        ];
        const isTooLarge = total === null && wrong.length === 0 && line.quantity.trim() !== '' && line.price.trim() !== '';

        for (const name of ['description', 'quantity', 'price']) {
            control(row, name).ariaInvalid = String(empty.includes(name) || wrong.includes(name) || (isTooLarge && name !== 'description'));
        }

        row.querySelector('[data-rate]').hidden = !showsRates();
        row.querySelector('[data-line-total]').textContent = total === null ? '–' : formatAmount(total);
        row.querySelector('[data-remove]').hidden = rows().length === 1;
        row.querySelector('[data-remove]').ariaLabel = getText().remove_line;
        mark(row.querySelector('[data-line-mark]'), wrong.length > 0 || isTooLarge ? getText().line_error : '');
    }

    function calculate(lines) {
        return invoiceTotals(lines.filter((line) => !isUntouched(line)));
    }

    function wordsFor(totals) {
        const words = totals && totals.ttc > 0n && amountInWords(totals.ttc);

        return words ? `Arrêtée la présente facture à la somme de ${words}.` : '';
    }

    function renderTotals(totals) {
        const rowsShown = totalRows(totals, showsRates());

        element('invoice-totals').replaceChildren(...rowsShown.map(([name, amount], index) => {
            const row = document.createElement('div');
            const isLast = index === rowsShown.length - 1;
            const label = document.createElement('dt');
            const value = document.createElement('dd');

            row.className = `flex flex-wrap items-baseline justify-between gap-x-4 px-4 py-2 ${isLast ? 'bg-ink font-bold text-(--paper)' : 'border-b border-ink'}`;
            label.textContent = name;
            value.className = 'font-type text-xl font-bold';
            value.textContent = amount === null ? '–' : formatAmount(amount);
            row.append(label, value);

            return row;
        }));
        element('invoice-words').textContent = wordsFor(totals);
    }

    function renderMessage(missing) {
        const text = getText();
        const hasMarks = element('invoice').querySelector('[aria-invalid=true]:not([hidden] *)') !== null;
        const isBlocked = marksMissing && (missing.length > 0 || hasMarks);
        const counted = missing.length === 1 ? text.missing_one : fill(text.missing_many, { count: missing.length });
        const message = missing.length > 0 ? counted : text.fix_marks;

        element('invoice-message').textContent = isBlocked ? message : '';
        element('print-anyway').hidden = !isBlocked;

        return isBlocked;
    }

    function render() {
        const invoice = readInvoice();
        const needed = neededItems(items, conditions());
        const missing = missingItems(items, conditions(), invoice);
        const linesItem = items.find(({ kind }) => kind === 'lines');
        const isBlank = isEmpty(invoice);

        renderLogo();
        renderFields(needed, missing, invoice);
        rows().forEach((row, index) => renderLine(row, invoice.lines[index]));

        if (marksMissing && missing.includes(linesItem)) {
            mark(element(`mark-${linesItem.key}`), linesItem.labels[getLocale()], linesItem.article);
        } else {
            mark(element(`mark-${linesItem.key}`), '');
        }

        renderTotals(calculate(invoice.lines));
        element('add-line').lang = getLocale();
        element('invoice-example').hidden = !isBlank;
        element('invoice-clear').hidden = isBlank;

        return renderMessage(missing);
    }

    function addLine(values = {}) {
        const row = element('invoice-line').content.firstElementChild.cloneNode(true);

        for (const [name, value] of Object.entries(values)) {
            control(row, name).value = value;
        }

        list.append(row);

        return row;
    }

    function fillIn(values, lines) {
        for (const key of [...written.map((item) => item.key), 'seller_address']) {
            field(key).value = values[key] ?? '';
        }

        list.replaceChildren();
        lines.forEach(addLine);
        logo.remove();
        withOtherCharacters.clear();
        marksMissing = false;
        render();
    }

    function preparePaper() {
        const { values, lines } = readInvoice();
        const filled = lines.filter((line) => !isUntouched(line));
        const totals = calculate(lines);

        drawPaper(element('paper'), {
            items: neededItems(items, conditions()),
            values,
            logo: logo.image(),
            sellerAddress: field('seller_address').value.trim(),
            lines: filled.length > 0 ? filled : lines,
            totals: filled.length > 0 ? totals : null,
            showsRates: showsRates(),
            words: wordsFor(totals),
        });
    }

    async function print() {
        await logo.whenReady();

        const title = document.title;
        const [number] = written.filter(({ place }) => place === 'heading');

        document.title = `Facture ${field(number.key).value}`.trim();
        window.addEventListener('afterprint', () => (document.title = title), { once: true });
        window.print();
    }

    function cleanIce(input) {
        const item = written.find(({ key, kind }) => kind === 'ice' && field(key) === input);

        if (!item) {
            return;
        }

        const cursor = cleanDigits(input.value.slice(0, input.selectionStart)).digits.length;
        const { digits, hadOtherCharacters } = cleanDigits(input.value);

        withOtherCharacters.delete(item.key);

        if (hadOtherCharacters) {
            withOtherCharacters.add(item.key);
        }

        input.value = digits.slice(0, longestIce);
        input.setSelectionRange(cursor, cursor);
    }

    panel.addEventListener('input', (event) => {
        cleanIce(event.target);
        render();
    });

    field('logo').addEventListener('change', ({ target }) => {
        const [file] = target.files;

        // Emptied, so that the same file can be chosen again.
        target.value = '';

        if (file) {
            logo.choose(file);
        }
    });

    element('invoice-logo-remove').addEventListener('click', () => {
        logo.remove();
        render();
        field('logo').focus();
    });

    list.addEventListener('click', (event) => {
        const row = event.target.closest('[data-remove]')?.closest('li');

        if (!row) {
            return;
        }

        const neighbour = row.nextElementSibling ?? row.previousElementSibling;

        row.remove();
        render();
        control(neighbour, 'description').focus();
    });

    element('add-line').addEventListener('click', () => {
        const row = addLine();

        render();
        control(row, 'description').focus();
    });

    element('invoice-example').addEventListener('click', () => fillIn(example, exampleLines));
    element('invoice-clear').addEventListener('click', () => {
        fillIn({}, [{}]);
        element('invoice-example').focus();
    });

    element('print').addEventListener('click', () => {
        marksMissing = true;

        if (render()) {
            element('invoice').querySelector('[aria-invalid=true]:not([hidden] *)').focus();

            return;
        }

        print();
    });

    element('print-anyway').addEventListener('click', print);
    window.addEventListener('beforeprint', preparePaper);

    addLine();

    return { render };
}
