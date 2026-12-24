<script setup lang="ts">
// One design in the picker: its picture with the owner's kind of business, its name, who it was made for, and
// "Use this" (or "In use").
type Tpl = { key: string; name: string; for: string; type?: string };
const props = defineProps<{
    tpl: Tpl;
    picture: string | null;
    swatch?: [string, string, string];
    madeFor: string;
    recommended: boolean;
    current: boolean;
    busy: string | null;
    other?: boolean;
}>();
const emit = defineEmits<{ apply: []; failed: [] }>();
const { t } = useI18n();
const loaded = ref(false);
</script>

<template>
    <div class="tc" :class="{ on: props.current }">
        <div class="tc__thumb" :style="{ background: props.swatch?.[2] }">
            <div v-if="!loaded" class="tc__swatch" aria-hidden="true">
                <i :style="{ background: props.swatch?.[0] }"><b :style="{ background: props.swatch?.[1] }"></b></i>
                <span :style="{ background: props.swatch?.[0] }"></span>
                <span class="s" :style="{ background: props.swatch?.[1] }"></span>
            </div>
            <img
                v-if="props.picture"
                :src="props.picture"
                :alt="t(props.tpl.type ? 'website.design.pictureAltType' : 'website.design.pictureAlt', { name: props.tpl.name })"
                loading="lazy"
                decoding="async"
                width="312"
                height="416"
                :class="{ ready: loaded }"
                @load="loaded = true"
                @error="emit('failed')"
            />
        </div>
        <div class="tc__meta">
            <b class="o-h3">{{ props.tpl.name }}</b>
            <span v-if="props.recommended" class="tc__rec">{{ t('website.design.recommended') }}</span>
            <span v-else-if="props.madeFor" class="o-small">{{ props.other ? t('website.design.madeFor', { group: props.madeFor }) : props.madeFor }}</span>
        </div>
        <span v-if="props.current" class="o-pill green dot tc__act">{{ t('website.design.inUse') }}</span>
        <button v-else type="button" class="btn bs xl tc__act" :disabled="!!props.busy" @click="emit('apply')">
            {{ props.busy === props.tpl.key ? t('website.edit.saving') : t('website.design.use') }}
        </button>
    </div>
</template>

<style scoped>
.tc { display: flex; flex-direction: column; gap: 10px; padding: 10px; border: 1.5px solid var(--line); border-radius: 16px; background: var(--card); min-width: 0; }
.tc.on { border-color: var(--ink); box-shadow: inset 0 0 0 1px var(--ink); }
.tc__thumb { position: relative; aspect-ratio: 3 / 4; border-radius: 12px; overflow: hidden; }
.tc__thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: top; opacity: 0; transition: opacity 0.2s; }
.tc__thumb img.ready { opacity: 1; }
.tc__swatch { position: absolute; inset: 0; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
.tc__swatch i { display: block; height: 46%; border-radius: 8px; position: relative; }
.tc__swatch i b { position: absolute; left: 10px; bottom: 10px; width: 40%; height: 12px; border-radius: 6px; }
.tc__swatch span { display: block; height: 8px; width: 70%; border-radius: 4px; opacity: 0.8; }
.tc__swatch span.s { width: 40%; }
.tc__rec { font: 600 13px/1.35 var(--f); color: #15803d; }
.tc__meta { flex: 1; display: flex; flex-direction: column; gap: 2px; padding: 0 2px; }
.tc__meta b { font-size: 15px; line-height: 1.3; }
.tc__act { width: 100%; justify-content: center; }
.btn.tc__act { height: 44px; min-height: 44px; }
.o-pill.tc__act { height: 44px; border-radius: 12px; font-size: 14px; }
@media (prefers-reduced-motion: reduce) {
    .tc__thumb img { transition: none; }
}
@media (max-width: 899px) {
    .tc { padding: 8px; }
    .tc__act.btn { padding: 0 8px; }
}
</style>
