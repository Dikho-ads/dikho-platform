/**
 * A post is edited as a live design (HTML) and gets its picture only when it is final: before posting, scheduling,
 * downloading or sharing. finalize() asks for the picture when the design changed since the last one and waits for
 * it; it answers the up-to-date item (or throws when the picture could not be made).
 */
export function useFinalPicture() {
    const api = useApi();
    const working = ref(false);

    const needsFinal = (item: any) => !!item?.design && item.design.status === 'ready' && !!item.design.meta?.stale;

    async function finalize(item: any, onUpdate?: (item: any) => void): Promise<any> {
        if (!item?.design || (!needsFinal(item) && item.design.status !== 'making')) return item;
        working.value = true;
        try {
            let current = item;
            if (needsFinal(item)) {
                const res = await api<any>(`content/${item.id}/design/finalize`, { method: 'POST' });
                current = res.item;
                onUpdate?.(current);
            }
            // being made: wait for it (2 s steps, longer while the service does not answer; at most 6 minutes)
            const until = Date.now() + 6 * 60 * 1000;
            let delay = 2000;
            while (current?.design?.status === 'making' && Date.now() < until) {
                await new Promise((r) => setTimeout(r, delay));
                try {
                    const p = await api<any>(`content/${item.id}/design/progress`, { timeout: 15000 });
                    delay = (p.data?.unreachable ? 10 : 2) * 1000;
                    if (p.data?.status && p.data.status !== 'making') current = p.item || (await api<any>(`content/${item.id}`)).data;
                } catch {
                    delay = Math.min(30000, delay * 2);
                }
            }
            onUpdate?.(current);
            if (current?.design?.status !== 'ready') throw new Error(current?.design?.meta?.error || 'The picture could not be made.');
            return current;
        } finally {
            working.value = false;
        }
    }

    return { finalize, needsFinal, working };
}
