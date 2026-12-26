// The logo never leaves the browser. It is only shown through <img>, because an SVG can contain scripts.
export function createLogo(onChange) {
    let image = null;
    let hasFailed = false;
    let latest = null;
    let opening = Promise.resolve();

    function free() {
        if (image) {
            URL.revokeObjectURL(image.src);
        }

        image = null;
    }

    async function open(file) {
        const candidate = new Image();

        latest = candidate;
        candidate.alt = '';
        candidate.decoding = 'sync';
        candidate.src = URL.createObjectURL(file);

        const isReadable = await candidate.decode().then(() => true, () => false);
        const isLatest = latest === candidate;

        if (!isLatest || !isReadable) {
            URL.revokeObjectURL(candidate.src);
        }

        if (!isLatest) {
            return;
        }

        hasFailed = !isReadable;

        if (isReadable) {
            free();
            image = candidate;
        }

        onChange();
    }

    return {
        image: () => image,
        hasFailed: () => hasFailed,
        whenReady: () => opening,
        choose(file) {
            opening = open(file);

            return opening;
        },
        remove() {
            latest = null;
            hasFailed = false;
            free();
        },
    };
}
