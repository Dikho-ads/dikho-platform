<script setup lang="ts">
// Editor step "Products & services". Products (with photo and price) save at once through the
// products API; the short list of services (name, detail, price as text) saves with the Save button.
type Product = { id: number; name: string; description: string | null; price_paise: number | null; mrp_paise: number | null; offer: string | null; image_url: string | null; media_id: number | null; sort: number | null; label?: Record<string, string> | null };
type Service = { name: string; detail: string; price: string };
const props = defineProps<{ settings: any; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: []; changed: [] }>();
const { t } = useI18n();
const api = useApi();
const toast = useToast();
const { confirm } = useConfirm();

// ---- products ----
const products = ref<Product[]>([]);
const loaded = ref(false);
const loadError = ref<string | null>(null);
async function load() {
    try {
        const res = await api<{ data: Product[] }>('products');
        products.value = res.data ?? [];
        loadError.value = null;
    } catch (e: any) {
        loadError.value = e.message;
    }
    loaded.value = true;
}
watch(
    () => props.open,
    (o) => {
        if (o && !loaded.value) load();
    },
    { immediate: true },
);

const rupees = (p: number | null) => (p == null ? '' : inr(p));
const toPaise = (v: string) => {
    const n = Number(String(v).replace(/[^\d.]/g, ''));
    return v.trim() && Number.isFinite(n) ? Math.round(n * 100) : null;
};

/** What the label of a packed product says; the law asks for it where such products are sold. */
const LABEL = ['net_quantity', 'unit_price', 'maker', 'origin', 'best_before'] as const;
const labelOf = (p?: Product) => Object.fromEntries(LABEL.map((k) => [k, p?.label?.[k] ?? ''])) as Record<(typeof LABEL)[number], string>;
const editing = ref<null | { label: Record<(typeof LABEL)[number], string>; id: number | null; name: string; price: string; mrp: string; description: string; media_id: number | null; image_url: string | null }>(null);
const busy = ref(false);
const photoBusy = ref(false);

function openEdit(p?: Product) {
    editing.value = p
        ? { id: p.id, name: p.name, price: p.price_paise != null ? String(p.price_paise / 100) : '', mrp: p.mrp_paise != null ? String(p.mrp_paise / 100) : '', description: p.description ?? '', media_id: p.media_id, image_url: p.image_url, label: labelOf(p) }
        : { id: null, name: '', price: '', mrp: '', description: '', media_id: null, image_url: null, label: labelOf() };
}

function pickPhoto() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/jpeg,image/png,image/webp';
    input.onchange = async () => {
        const file = input.files?.[0];
        if (!file || !editing.value) return;
        if (file.size > 8 * 1024 * 1024) {
            toast.error(t('website.photos.tooBig'));
            return;
        }
        const body = new FormData();
        body.append('file', file);
        body.append('kind', 'product');
        photoBusy.value = true;
        try {
            const res = await api<{ data: { id: number; url: string } }>('media', { method: 'POST', body });
            if (editing.value) {
                editing.value.media_id = res.data.id;
                editing.value.image_url = res.data.url;
            }
        } catch (e: any) {
            toast.error(e.field('file') || e.message);
        }
        photoBusy.value = false;
    };
    input.click();
}

async function saveProduct() {
    const e = editing.value;
    if (!e) return;
    if (!e.name.trim()) {
        toast.error(t('website.products.nameNeeded'));
        return;
    }
    const body = { name: e.name.trim(), description: e.description.trim() || null, price_paise: toPaise(e.price), mrp_paise: toPaise(e.mrp), media_id: e.media_id, label: e.label };
    busy.value = true;
    try {
        if (e.id) {
            const res = await api<{ data: Product }>(`products/${e.id}`, { method: 'PATCH', body });
            products.value = products.value.map((p) => (p.id === e.id ? res.data : p));
        } else {
            const res = await api<{ data: Product }>('products', { method: 'POST', body });
            products.value.push(res.data);
        }
        editing.value = null;
        toast.ok(t('website.edit.saved'));
        emit('changed');
    } catch (err: any) {
        toast.error(err.field('name') || err.field('price_paise') || err.message);
    }
    busy.value = false;
}

async function removeProduct(p: Product) {
    const ok = await confirm({ title: t('website.products.removeTitle', { name: p.name }), body: t('website.products.removeBody'), confirm: t('website.products.remove'), danger: true });
    if (!ok) return;
    try {
        await api(`products/${p.id}`, { method: 'DELETE' });
        products.value = products.value.filter((x) => x.id !== p.id);
        if (editing.value?.id === p.id) editing.value = null;
        emit('changed');
    } catch (e: any) {
        toast.error(e.message);
    }
}

async function move(i: number, dir: -1 | 1) {
    const list = [...products.value];
    const j = i + dir;
    if (j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j]!, list[i]!];
    products.value = list;
    try {
        await Promise.all(list.map((p, k) => ({ p, sort: k + 1 })).filter(({ p, sort }) => p.sort !== sort).map(({ p, sort }) => ((p.sort = sort), api(`products/${p.id}`, { method: 'PATCH', body: { sort } }))));
        emit('changed');
    } catch (e: any) {
        toast.error(e.message);
        await load();
    }
}

// ---- services ----
const initial = (): Service[] => ((props.settings?.services ?? []) as any[]).map((s) => ({ name: s.name ?? '', detail: s.detail ?? '', price: s.price ?? '' }));
const services = ref<Service[]>(initial());
const base = ref(JSON.stringify(services.value));
const dirty = computed(() => JSON.stringify(services.value) !== base.value);
watch(
    () => props.settings,
    () => {
        if (dirty.value) return;
        services.value = initial();
        base.value = JSON.stringify(services.value);
    },
);
const saving = ref(false);
async function saveServices() {
    saving.value = true;
    const ok = await props.save({
        services: services.value.filter((s) => s.name.trim()).map((s) => ({ name: s.name.trim(), detail: s.detail.trim() || null, price: s.price.trim() || null })),
    });
    saving.value = false;
    if (ok) base.value = JSON.stringify(services.value);
}

const count = computed(() => (loaded.value ? products.value.length : (props.settings?.products_count ?? 0)));
const sub = computed(() => (loaded.value && products.value.length ? t('website.products.subN', { n: products.value.length }, products.value.length) : t('website.products.sub')));
</script>

<template>
    <WebsiteSection
        :title="t('website.products.title')"
        :sub="sub"
        icon="M4 7l8-4 8 4v10l-8 4-8-4zM4 7l8 4 8-4M12 11v10"
        :open="props.open"
        :done="count > 0 || services.length > 0"
        :dirty="dirty"
        :saving="saving"
        @toggle="emit('toggle')"
        @save="saveServices"
    >
        <div>
            <b class="o-h3">{{ t('website.products.listTitle') }}</b>
            <p class="o-small">{{ t('website.products.listHint') }}</p>
        </div>
        <div v-if="!loaded" class="o-skel" style="height: 120px"></div>
        <p v-else-if="loadError" class="o-banner amber">{{ t('website.products.loadFailed') }}</p>
        <div v-else-if="products.length" class="o-card flat pl">
            <div v-for="(p, i) in products" :key="p.id" class="pl__row">
                <div class="pl__img">
                    <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                    <span v-else>{{ p.name.charAt(0).toUpperCase() }}</span>
                </div>
                <button type="button" class="pl__main" @click="openEdit(p)">
                    <b class="o-item__title">{{ p.name }}</b>
                    <span class="o-item__sub">
                        <template v-if="p.price_paise != null">{{ rupees(p.price_paise) }}</template>
                        <s v-if="p.mrp_paise && p.mrp_paise > (p.price_paise ?? 0)"> {{ rupees(p.mrp_paise) }}</s>
                        <template v-if="p.description"> · {{ p.description }}</template>
                    </span>
                </button>
                <div class="pl__side">
                    <button type="button" class="btn bg ib lg" :disabled="i === 0" :aria-label="t('website.products.up')" @click="move(i, -1)">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 15l6-6 6 6" /></svg>
                    </button>
                    <button type="button" class="btn bg ib lg" :disabled="i === products.length - 1" :aria-label="t('website.products.down')" @click="move(i, 1)">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6" /></svg>
                    </button>
                </div>
            </div>
        </div>
        <button v-if="loaded && !loadError" type="button" class="btn bp xl add" @click="openEdit()">+ {{ t('website.products.add') }}</button>

        <hr class="o-divider" />
        <div>
            <b class="o-h3">{{ t('website.products.servicesTitle') }}</b>
            <p class="o-small">{{ t('website.products.servicesHint') }}</p>
        </div>
        <div v-for="(s, i) in services" :key="i" class="sv">
            <input v-model="s.name" class="o-input" :placeholder="t('website.products.serviceNamePh')" :aria-label="t('website.products.serviceName')" />
            <input v-model="s.detail" class="o-input" :placeholder="t('website.products.serviceDetailPh')" :aria-label="t('website.products.serviceDetail')" />
            <input v-model="s.price" class="o-input sv__price" :placeholder="t('website.products.servicePricePh')" :aria-label="t('website.products.servicePrice')" />
            <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="services.splice(i, 1)">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
            </button>
        </div>
        <button type="button" class="btn soft xl add" @click="services.push({ name: '', detail: '', price: '' })">+ {{ t('website.products.addService') }}</button>

        <Teleport to="body">
            <div v-if="editing" class="o-sheet-bg" @click.self="editing = null">
                <form class="o-sheet" role="dialog" aria-modal="true" :aria-label="editing.id ? t('website.products.edit') : t('website.products.add')" @submit.prevent="saveProduct">
                    <div class="o-sheet__head">
                        <b class="o-h3" style="flex: 1">{{ editing.id ? t('website.products.edit') : t('website.products.add') }}</b>
                        <button type="button" class="btn bg ib lg" :aria-label="t('website.qr.close')" @click="editing = null">
                            <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                        </button>
                    </div>
                    <div class="o-sheet__body">
                        <div class="ph">
                            <div class="ph__img">
                                <img v-if="editing.image_url" :src="editing.image_url" alt="" />
                                <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 8.5h.01" /></svg>
                            </div>
                            <div class="ph__acts">
                                <button type="button" class="btn bs xl" :disabled="photoBusy" @click="pickPhoto">
                                    {{ photoBusy ? t('website.photos.uploading') : editing.image_url ? t('website.photos.change') : t('website.products.addPhoto') }}
                                </button>
                                <button v-if="editing.image_url" type="button" class="btn bg xl" @click="(editing.media_id = null), (editing.image_url = null)">{{ t('website.products.noPhoto') }}</button>
                            </div>
                        </div>
                        <label class="o-field">
                            <span>{{ t('website.products.name') }}</span>
                            <input v-model="editing.name" class="o-input" maxlength="120" required :placeholder="t('website.products.namePh')" />
                        </label>
                        <div class="o-form"><div class="row">
                            <label class="o-field">
                                <span>{{ t('website.products.price') }}</span>
                                <input v-model="editing.price" class="o-input" inputmode="decimal" placeholder="₹ 1,499" />
                            </label>
                            <label class="o-field">
                                <span>{{ t('website.products.mrp') }}</span>
                                <input v-model="editing.mrp" class="o-input" inputmode="decimal" placeholder="₹ 1,999" />
                            </label>
                        </div></div>
                        <label class="o-field">
                            <span>{{ t('website.products.description') }}</span>
                            <textarea v-model="editing.description" class="o-input" rows="3" maxlength="500" :placeholder="t('website.products.descriptionPh')"></textarea>
                        </label>
                        <details class="lb" :open="Object.values(editing.label).some(Boolean)">
                            <summary>{{ t('website.products.label') }}</summary>
                            <p class="o-small">{{ t('website.products.labelHint') }}</p>
                            <label v-for="k in LABEL" :key="k" class="o-field">
                                <span>{{ t(`website.products.label_${k}`) }}</span>
                                <input v-model="editing.label[k]" class="o-input" maxlength="160" :placeholder="t(`website.products.label_${k}_ph`)" />
                            </label>
                        </details>
                    </div>
                    <div class="o-sheet__foot">
                        <button v-if="editing.id" type="button" class="btn bdg xl" style="margin-right: auto" @click="removeProduct(products.find((p) => p.id === editing!.id)!)">{{ t('website.products.remove') }}</button>
                        <button type="submit" class="btn bp xl" :disabled="busy || photoBusy">{{ busy ? t('website.edit.saving') : t('website.edit.save') }}</button>
                    </div>
                </form>
            </div>
        </Teleport>
    </WebsiteSection>
</template>

<style scoped>
.lb { display: grid; border: 1px solid var(--line); border-radius: 12px; padding: 0 14px; }
.lb summary { min-height: 48px; padding: 13px 0; font-weight: 600; cursor: pointer; }
.lb .o-field { margin: 10px 0; }
.pl { overflow: hidden; }
.pl__row { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-top: 1px solid var(--line); }
.pl__row:first-child { border-top: 0; }
.pl__img { width: 56px; height: 56px; border-radius: 12px; overflow: hidden; flex-shrink: 0; display: grid; place-items: center; background: var(--acc-soft); color: var(--acc-ink); font: 650 20px/1 var(--fp); }
.pl__img img { width: 100%; height: 100%; object-fit: cover; }
.pl__main { flex: 1; min-width: 0; min-height: 56px; display: flex; flex-direction: column; justify-content: center; gap: 3px; background: none; border: 0; padding: 0; text-align: left; font: inherit; color: inherit; cursor: pointer; }
.pl__main s { color: var(--ink-4); }
.pl__side { display: flex; gap: 2px; }
.pl__side .btn { width: 44px; height: 44px; }
.pl__side .btn:disabled { opacity: .3; }
.add { align-self: flex-start; }
.sv { display: grid; grid-template-columns: 1fr 1.4fr 120px 44px; gap: 8px; align-items: center; }
.ph { display: flex; gap: 14px; align-items: center; }
.ph__img { width: 96px; height: 96px; border-radius: 14px; overflow: hidden; background: var(--sunk); display: grid; place-items: center; color: var(--ink-4); flex-shrink: 0; }
.ph__img img { width: 100%; height: 100%; object-fit: cover; }
.ph__img svg { width: 30px; height: 30px; fill: none; stroke: currentColor; stroke-width: 1.6; }
.ph__acts { display: flex; flex-direction: column; gap: 8px; flex: 1; }
@container step (max-width: 560px) {
    .add { width: 100%; }
    .sv { grid-template-columns: 1fr 48px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; }
    .sv .o-input { grid-column: 1; }
    .sv .btn { grid-column: 2; grid-row: 1; }
    .sv__price { max-width: none; }
    .pl__row { padding: 10px; gap: 10px; }
    .pl__side { flex-direction: column; }
}
</style>
