// Adds, changes and removes a logo in the real page, read from the input, and writes down what it shows.
import { text } from 'node:stream/consumers';
import { JSDOM } from 'jsdom';

const { window } = new JSDOM(await text(process.stdin), { url: 'http://localhost', pretendToBeVisual: true });
const { document } = window;
const find = (selector) => document.querySelector(selector);
const isShown = (selector) => find(selector).closest('[hidden]') === null;
const steps = {};
let printed = 0;

window.HTMLImageElement.prototype.decode = async function () {
    if (!this.src.endsWith('.png')) {
        throw new Error('Not an image');
    }
};
window.print = () => {
    window.dispatchEvent(new window.Event('beforeprint'));
    printed += 1;
};
Object.assign(globalThis, { window, document, localStorage: window.localStorage, Image: window.Image });
URL.createObjectURL = (file) => `blob:${file.name}`;
URL.revokeObjectURL = () => {};

await import('../../resources/js/app.js');

async function choose(name) {
    const input = find('#invoice-logo');

    Object.defineProperty(input, 'files', { value: [new window.File([''], name)], configurable: true });
    input.dispatchEvent(new window.Event('change', { bubbles: true }));
    await new Promise((resolve) => setTimeout(resolve));
}

function writeDown(step) {
    window.dispatchEvent(new window.Event('beforeprint'));

    steps[step] = {
        preview: isShown('#invoice-logo-preview') ? find('#invoice-logo-preview').src : null,
        button: [...document.querySelectorAll('label:has(#invoice-logo) span')].find((span) => !span.hidden).textContent,
        canRemove: isShown('#invoice-logo-remove'),
        canClear: isShown('#invoice-clear'),
        error: find('#mark-logo').textContent,
        focus: document.activeElement.id,
        paper: find('#paper').innerHTML,
        aboveSeller: [...find('#paper section').children].map(({ tagName, className }) => className || tagName.toLowerCase()),
        logo: find('#paper img')?.outerHTML ?? null,
    };
}

find('#tab-invoice').click();
writeDown('start');
await choose('one.png');
writeDown('chosen');
await choose('letter.docx');
writeDown('unreadable');
await choose('two.png');
writeDown('changed');
find('#invoice-logo-remove').click();
writeDown('removed');
await choose('one.png');
find('#invoice-clear').click();
writeDown('cleared');
find('#invoice-example').click();
writeDown('example');
await choose('one.png');
find('#invoice-example').click();
writeDown('exampleAgain');
await choose('letter.docx');
find('#print').click();
await new Promise((resolve) => setTimeout(resolve));
steps.printed = printed;

process.stdout.write(JSON.stringify(steps));
