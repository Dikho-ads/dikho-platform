import type { Ref } from 'vue';

// Plays a scripted animation as numbered "beats" (beat 0, 1, 2...), each held for its own time.
// Templates switch classes on `beat` (e.g. :class="{ on: beat >= 3 }"); CSS does the moving.
// Runs only while `el` is on screen and the tab is visible; stops for people who ask for reduced
// motion and shows the `still` beat instead. Used by the landing page demos.
//   const { beat, playing, toggle, goTo } = useBeats([1400, 1600, 900], { el: root, loop: true });
export function useBeats(durations: number[], opts: { el: Ref<HTMLElement | null | undefined>; loop?: boolean; active?: Ref<boolean>; still?: number }) {
    const last = durations.length - 1;
    const beat = ref(0);
    const userPaused = ref(false);
    const onScreen = ref(false);
    const reduced = ref(false);
    const active = opts.active ?? ref(true);
    let timer: ReturnType<typeof setTimeout> | null = null;

    const running = computed(() => !reduced.value && !userPaused.value && onScreen.value && active.value);
    const playing = computed(() => !reduced.value && !userPaused.value);

    function clear() {
        if (timer) clearTimeout(timer);
        timer = null;
    }
    function schedule() {
        clear();
        if (!running.value) return;
        if (beat.value >= last && !opts.loop) return;
        timer = setTimeout(() => {
            beat.value = beat.value >= last ? 0 : beat.value + 1;
            schedule();
        }, durations[beat.value] ?? 1000);
    }
    function goTo(n: number) {
        beat.value = Math.max(0, Math.min(last, n));
        schedule();
    }
    function toggle() {
        userPaused.value = !userPaused.value;
        schedule();
    }

    // Each time a one-shot demo becomes active again, it plays from the start.
    watch(active, (on, was) => {
        if (on && !was && !opts.loop && !reduced.value) beat.value = 0;
        schedule();
    });
    watch(running, schedule);

    let io: IntersectionObserver | null = null;
    let inView = false;
    const onVisibility = () => (onScreen.value = document.visibilityState === 'visible' && inView);

    onMounted(() => {
        reduced.value = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
        if (reduced.value) beat.value = opts.still ?? last;
        if (opts.el.value && 'IntersectionObserver' in window) {
            io = new IntersectionObserver(
                ([entry]) => {
                    inView = !!entry?.isIntersecting;
                    onVisibility();
                },
                { threshold: 0.25 },
            );
            io.observe(opts.el.value);
        } else {
            inView = true;
            onVisibility();
        }
        document.addEventListener('visibilitychange', onVisibility);
    });
    onBeforeUnmount(() => {
        clear();
        io?.disconnect();
        document.removeEventListener('visibilitychange', onVisibility);
    });

    return { beat, playing, reduced, toggle, goTo };
}
