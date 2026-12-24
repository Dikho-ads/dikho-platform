/** The form behind one step of the Website editor: filled from the saved settings, kept while the owner is typing. */
export function useSiteForm<T extends object>(source: () => any, initial: () => T, send: (form: T) => Promise<boolean>) {
    const form = ref(initial()) as Ref<T>;
    const base = ref(JSON.stringify(form.value));
    const dirty = computed(() => JSON.stringify(form.value) !== base.value);
    watch(source, () => {
        if (dirty.value) return;
        form.value = initial();
        base.value = JSON.stringify(form.value);
    });
    const saving = ref(false);
    async function save() {
        saving.value = true;
        const ok = await send(form.value);
        saving.value = false;
        if (ok) base.value = JSON.stringify(form.value);
    }
    return { form, dirty, saving, save };
}

/** Moves a row of a list up or down. */
export function moveRow<T>(list: T[], i: number, dir: -1 | 1) {
    const j = i + dir;
    if (j >= 0 && j < list.length) [list[i], list[j]] = [list[j]!, list[i]!];
}
