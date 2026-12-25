// Where this device is, with how sure it is. The first answer of a phone is often rough, so it listens for a few
// seconds and keeps the best one. A computer has no GPS and may only know the area (tens of kilometres): the caller
// must look at `metres` before trusting the answer.

export type Fix = { lat: number; lng: number; metres: number };
export type FixProblem = 'insecure' | 'missing' | 'denied' | 'failed';

const GOOD = 20; // stop at once
const FAIR = 60; // good enough after a few seconds
const ROUGH = 2000; // this device only knows the area

export function useExactLocation() {
    const locating = ref(false);
    let stop: (() => void) | null = null;

    function locate(): Promise<{ fix: Fix | null; problem: FixProblem | null }> {
        stop?.();
        if (!window.isSecureContext) return Promise.resolve({ fix: null, problem: 'insecure' });
        if (!navigator.geolocation) return Promise.resolve({ fix: null, problem: 'missing' });
        locating.value = true;
        return new Promise((resolve) => {
            let best: Fix | null = null;
            const started = Date.now();
            const end = (problem: FixProblem | null) => {
                if (!stop) return;
                stop = null;
                navigator.geolocation.clearWatch(watcher);
                clearInterval(timer);
                locating.value = false;
                resolve({ fix: best, problem: best ? null : problem });
            };
            stop = () => end('failed');
            const check = () => {
                const seconds = (Date.now() - started) / 1000;
                if (best && (best.metres <= GOOD || (seconds >= 5 && best.metres <= FAIR) || (seconds >= 8 && best.metres > ROUGH))) end(null);
                else if (seconds >= 20) end('failed');
            };
            const timer = setInterval(check, 500);
            const watcher = navigator.geolocation.watchPosition(
                ({ coords }) => {
                    const fix = { lat: Math.round(coords.latitude * 1e6) / 1e6, lng: Math.round(coords.longitude * 1e6) / 1e6, metres: Math.max(1, Math.round(coords.accuracy)) };
                    if (!best || fix.metres < best.metres) best = fix;
                    check();
                },
                (e) => end(e.code === e.PERMISSION_DENIED ? 'denied' : 'failed'),
                { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 },
            );
        });
    }

    onBeforeUnmount(() => stop?.());

    return { locating, locate, cancel: () => stop?.() };
}
