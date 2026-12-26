import { formatAmount, parseAmount } from './tva.js';

const orDash = (centimes) => (centimes === null ? '' : formatAmount(centimes));

function make(tag, className, ...children) {
    const node = document.createElement(tag);

    node.className = className;
    node.append(...children);

    return node;
}

function row(label, value, className = '') {
    return make('div', `paper-row ${className}`, make('dt', '', label), make('dd', value === '' ? 'paper-blank' : '', value));
}

function formatDate(value) {
    return value.split('-').reverse().join('/');
}

function details(items, values) {
    return make('dl', '', ...items.map((item) => {
        const value = (values[item.key] ?? '').trim();

        return row(item.name, item.kind === 'date' ? formatDate(value) : value);
    }));
}

function linesTable({ lines, totals, showsRates }) {
    const headings = ['Désignation', 'Quantité', 'Prix unitaire HT', ...(showsRates ? ['TVA'] : []), 'Total HT'];
    const rows = lines.map(({ description, quantity, price, rate }, index) => {
        const amount = parseAmount(price);
        const cells = [
            description,
            quantity.replace('.', ','),
            amount === null ? price : formatAmount(amount),
            ...(showsRates ? [`${rate} %`] : []),
            orDash(totals?.lines[index] ?? null),
        ];

        return make('tr', '', ...cells.map((cell) => make('td', '', cell)));
    });

    return make(
        'table',
        '',
        make('thead', '', make('tr', '', ...headings.map((heading) => make('th', '', heading)))),
        make('tbody', '', ...rows),
    );
}

export function totalRows(totals, showsRates) {
    const rates = showsRates ? (totals?.rates ?? []) : [];

    return [
        ['Total HT', totals?.ht ?? null],
        ...rates.map(({ rate, tva }) => [`TVA ${rate} %`, tva]),
        ['Total TTC', totals?.ttc ?? null],
    ];
}

export function drawPaper(paper, { items, values, logo, sellerAddress, lines, totals, showsRates, words }) {
    const at = (place) => items.filter((item) => item.place === place);

    paper.replaceChildren(
        make(
            'div',
            'paper-top',
            make('section', '', ...(logo ? [make('div', 'paper-logo', logo)] : []), make('h2', '', 'Vendeur'), details(
                [...at('seller').slice(0, 1), ...(sellerAddress ? [{ key: 'seller_address', name: 'Adresse' }] : []), ...at('seller').slice(1)],
                { ...values, seller_address: sellerAddress },
            )),
            make('section', '', make('h1', '', 'FACTURE'), details(at('heading'), values), make('h2', '', 'Client'), details(at('client'), values)),
        ),
        linesTable({ lines, totals, showsRates }),
        make(
            'div',
            'paper-end',
            make('dl', 'paper-totals', ...totalRows(totals, showsRates).map(([name, amount]) => row(name, amount === null ? '' : `${formatAmount(amount)} DH`))),
            ...(words ? [make('p', '', words)] : []),
            details(at('end'), values),
        ),
    );
}
