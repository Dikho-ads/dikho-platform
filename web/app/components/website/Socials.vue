<script setup lang="ts">
// Editor step "Social links": Instagram, Facebook, YouTube, another website and the Google review link.
const props = defineProps<{ settings: any; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();

const KEYS = ['instagram', 'facebook', 'youtube', 'website'] as const;
const PH: Record<string, string> = {
    instagram: 'https://instagram.com/yourshop',
    facebook: 'https://facebook.com/yourshop',
    youtube: 'https://youtube.com/@yourshop',
    website: 'https://…',
};
const initial = () => {
    const s = props.settings?.socials ?? {};
    return { ...Object.fromEntries(KEYS.map((k) => [k, s[k] ?? ''])), google_review_url: props.settings?.google_review_url ?? '' } as Record<string, string>;
};
const form = ref(initial());
const base = ref(JSON.stringify(form.value));
const dirty = computed(() => JSON.stringify(form.value) !== base.value);
watch(
    () => props.settings,
    () => {
        if (dirty.value) return;
        form.value = initial();
        base.value = JSON.stringify(form.value);
    },
);

// People paste "instagram.com/x" or "@x"; make them full links.
function link(key: string, v: string): string | null {
    const s = v.trim();
    if (!s) return null;
    if (/^https?:\/\//i.test(s)) return s;
    if (s.startsWith('@') && key === 'instagram') return `https://instagram.com/${s.slice(1)}`;
    if (s.startsWith('@') && key === 'youtube') return `https://youtube.com/${s}`;
    return `https://${s}`;
}

const saving = ref(false);
async function save() {
    const f = form.value;
    saving.value = true;
    const ok = await props.save({
        socials: Object.fromEntries(KEYS.map((k) => [k, link(k, f[k] ?? '')])),
        google_review_url: link('google', f.google_review_url ?? ''),
    });
    saving.value = false;
    if (ok) {
        form.value = initial();
        base.value = JSON.stringify(form.value);
    }
}
const filled = computed(() => Object.values(form.value).filter((v) => v.trim()).length);
</script>

<template>
    <WebsiteSection
        :title="t('website.socials.title')"
        :sub="filled ? t('website.socials.subN', { n: filled }, filled) : t('website.socials.sub')"
        icon="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"
        :open="props.open"
        :done="filled > 0"
        :dirty="dirty"
        :saving="saving"
        @toggle="emit('toggle')"
        @save="save"
    >
        <label v-for="k in KEYS" :key="k" class="o-field">
            <span>{{ t(`website.socials.${k}`) }}</span>
            <input v-model="form[k]" class="o-input" inputmode="url" autocapitalize="off" :placeholder="PH[k]" />
        </label>
        <label class="o-field">
            <span>{{ t('website.socials.google') }}</span>
            <input v-model="form.google_review_url" class="o-input" inputmode="url" autocapitalize="off" placeholder="https://g.page/r/…/review" />
            <span class="o-small hint">{{ t('website.socials.googleHint') }}</span>
        </label>
    </WebsiteSection>
</template>
