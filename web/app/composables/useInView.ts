import type { Ref } from 'vue';

// True once `el` has come on screen (and stays true with `once`), for the landing page's entrance
// moments. Without IntersectionObserver, or for people who ask for reduced motion, it is true at once.
//   const seen = useInView(root, { once: true, margin: '0px 0px -15% 0px' });
export function useInView(el: Ref<HTMLElement | null | undefined>, opts: { once?: boolean; margin?: string; threshold?: number } = {}) {
    const inView = ref(false);
    let observer: IntersectionObserver | null = null;
    onMounted(() => {
        const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        if (!el.value || reduced || typeof IntersectionObserver === 'undefined') {
            inView.value = true;
            return;
        }
        observer = new IntersectionObserver(
            ([entry]) => {
                if (entry?.isIntersecting) {
                    inView.value = true;
                    if (opts.once !== false) observer?.disconnect();
                } else if (opts.once === false) {
                    inView.value = false;
                }
            },
            { rootMargin: opts.margin ?? '0px 0px -12% 0px', threshold: opts.threshold ?? 0 },
        );
        observer.observe(el.value);
    });
    onBeforeUnmount(() => observer?.disconnect());
    return inView;
}
