// Headings on a business website use big display type, and one long word ("SUPERMARKET", "Maharashtrian",
// "फिजियोथेरेपी") can be wider than a phone screen. After the fonts load, and on every resize, any heading whose text
// runs wider than its box gets a smaller font size, just enough to fit. Headings that fit are left alone.

const SELECTOR = 'h1, h2, h3';

function fit(root: ParentNode): void {
    for (const el of root.querySelectorAll<HTMLElement>(SELECTOR)) {
        el.style.removeProperty('font-size');
        // measure without the layout's own word breaking, which would hide a word that does not fit
        el.style.overflowWrap = 'normal';
        el.style.hyphens = 'manual';
        if (el.clientWidth && el.scrollWidth > el.clientWidth + 2) {
            let size = parseFloat(getComputedStyle(el).fontSize);
            const smallest = Math.min(18, size);
            for (let i = 0; i < 4 && el.scrollWidth > el.clientWidth + 2; i++) {
                size = Math.max(smallest, Math.floor(size * (el.clientWidth / el.scrollWidth) * 0.98));
                el.style.fontSize = `${size}px`;
            }
        }
        const stillWide = el.clientWidth > 0 && el.scrollWidth > el.clientWidth + 2;
        el.style.removeProperty('hyphens');
        // still too wide at the smallest size: let the word break rather than run off the screen
        if (stillWide) el.style.overflowWrap = 'anywhere';
        else el.style.removeProperty('overflow-wrap');
    }
}

/** Keeps the headings inside `root` (default: the whole page) from running off the screen. */
export function useFitHeadings(root?: Ref<HTMLElement | null | undefined>): void {
    if (import.meta.server) return;
    let frame = 0;
    let lastWidth = -1;
    let lastHeight = -1;
    const run = () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => fit(root?.value ?? document));
    };
    // The page's size changes when the design arrives (it loads as its own chunk), when a font swaps in and when the
    // screen turns or the window is resized: fit again then. Fitting keeps the size, so it does not trigger itself.
    const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver((entries) => {
        const box = entries[0]?.contentRect;
        if (!box || (Math.round(box.width) === lastWidth && Math.round(box.height) === lastHeight)) return;
        lastWidth = Math.round(box.width);
        lastHeight = Math.round(box.height);
        run();
    });
    onMounted(() => {
        run();
        document.fonts?.ready.then(run).catch(() => {});
        document.fonts?.addEventListener?.('loadingdone', run);
        observer?.observe(root?.value ?? document.body);
        if (!observer) window.addEventListener('resize', run, { passive: true });
    });
    onBeforeUnmount(() => {
        cancelAnimationFrame(frame);
        observer?.disconnect();
        window.removeEventListener('resize', run);
        document.fonts?.removeEventListener?.('loadingdone', run);
    });
}
