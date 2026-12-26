import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';
import { createLogo } from '../../resources/js/logo.js';

let openUrls;
let decodings;
let changes;
let logo;

class FakeImage {
    decode() {
        return new Promise((resolve, reject) => decodings.push({ succeed: resolve, fail: reject }));
    }
}

async function choose(name, isReadable = true) {
    const chosen = logo.choose(name);

    decodings.at(-1)[isReadable ? 'succeed' : 'fail']();
    await chosen;
}

beforeEach((context) => {
    openUrls = new Set();
    decodings = [];
    changes = 0;
    globalThis.Image = FakeImage;
    context.mock.method(URL, 'createObjectURL', (name) => {
        openUrls.add(`blob:${name}`);

        return `blob:${name}`;
    });
    context.mock.method(URL, 'revokeObjectURL', (url) => openUrls.delete(url));
    logo = createLogo(() => (changes += 1));
});

test('starts without a logo', () => {
    assert.equal(logo.image(), null);
    assert.equal(logo.hasFailed(), false);
});

test('shows a logo only once it is decoded', async () => {
    const chosen = logo.choose('one.png');

    assert.equal(logo.image(), null);

    decodings[0].succeed();
    await chosen;

    assert.equal(logo.image().src, 'blob:one.png');
    assert.equal(logo.image().alt, '');
    assert.equal(changes, 1);
});

test('frees the old address when the logo changes or goes', async () => {
    await choose('one.png');
    await choose('two.png');

    assert.deepEqual([...openUrls], ['blob:two.png']);

    logo.remove();

    assert.equal(logo.image(), null);
    assert.equal(openUrls.size, 0);
});

test('keeps the logo when the next file cannot be shown', async () => {
    await choose('one.png');
    await choose('letter.docx', false);

    assert.equal(logo.image().src, 'blob:one.png');
    assert.equal(logo.hasFailed(), true);
    assert.deepEqual([...openUrls], ['blob:one.png']);

    await choose('two.png');

    assert.equal(logo.hasFailed(), false);
});

test('forgets a failed file when the logo is removed', async () => {
    await choose('letter.docx', false);
    logo.remove();

    assert.equal(logo.hasFailed(), false);
});

test('keeps the last file chosen, even when an earlier one opens later', async () => {
    const slow = logo.choose('slow.png');
    const fast = logo.choose('fast.png');

    decodings[1].succeed();
    await fast;
    decodings[0].succeed();
    await slow;

    assert.equal(logo.image().src, 'blob:fast.png');
    assert.deepEqual([...openUrls], ['blob:fast.png']);
});

test('ignores a file that opens after the logo was removed', async () => {
    const chosen = logo.choose('slow.png');

    logo.remove();
    decodings[0].succeed();
    await chosen;

    assert.equal(logo.image(), null);
    assert.equal(openUrls.size, 0);
});
