<script setup lang="ts">
// Import many people at once: paste a list (or upload a CSV with name, phone, birthday), check what will be
// added, then confirm. Consent is a separate, unticked box. POST customers/import.
const emit = defineEmits<{ close: []; imported: [] }>();
const api = useApi();
const toast = useToast();
const { t } = useI18n();

type Row = { name: string; phone: string | null; birthday: string | null; ok: boolean; dup: boolean };

const text = ref('');
const step = ref<'paste' | 'check'>('paste');
const kind = ref<'won' | 'new'>('won');
const consent = ref(false);
const sending = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const PHONE = /(?:\+?91[\s-]*|\b0)?([6-9]\d{4})[\s-]*(\d{5})(?!\d)/;
const DMY = /\b(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})\b/;
const YMD = /\b(\d{4})-(\d{1,2})-(\d{1,2})\b/;
const pad = (n: string) => n.padStart(2, '0');

function parseLine(line: string): Omit<Row, 'dup'> {
    let rest = line;
    let phone: string | null = null;
    let birthday: string | null = null;
    const ymd = rest.match(YMD);
    if (ymd) {
        birthday = `${ymd[1]}-${pad(ymd[2]!)}-${pad(ymd[3]!)}`;
        rest = rest.replace(ymd[0], ' ');
    } else {
        const dmy = rest.match(DMY);
        if (dmy) {
            birthday = `${dmy[3]}-${pad(dmy[2]!)}-${pad(dmy[1]!)}`;
            rest = rest.replace(dmy[0], ' ');
        }
    }
    const p = rest.match(PHONE);
    if (p) {
        phone = p[1]! + p[2]!;
        rest = rest.replace(p[0], ' ');
    }
    const name = rest
        .replace(/["']/g, '')
        .replace(/[,;\t|]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .slice(0, 80);
    if (birthday && Number.isNaN(Date.parse(birthday))) birthday = null;
    return { name, phone, birthday, ok: !!phone };
}

const rows = computed<Row[]>(() => {
    const lines = text.value
        .split(/\r?\n/)
        .map((l) => l.trim())
        .filter(Boolean);
    // A header line ("name, phone, birthday") has no number; drop it quietly.
    if (lines.length && !/\d/.test(lines[0]!) && /name|phone|mobile|नाम|नाव|फ़ोन|फोन/i.test(lines[0]!)) lines.shift();
    const seen = new Set<string>();
    return lines.slice(0, 1000).map((l) => {
        const r = parseLine(l);
        const dup = !!r.phone && seen.has(r.phone);
        if (r.phone) seen.add(r.phone);
        return { ...r, dup, ok: r.ok && !dup };
    });
});
const good = computed(() => rows.value.filter((r) => r.ok));
const bad = computed(() => rows.value.length - good.value.length);
const SHOW = 50;

function check() {
    if (!good.value.length) {
        toast.error(t('customers.imp.empty'));
        return;
    }
    step.value = 'check';
}

async function onFile(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    try {
        text.value = (await file.text()).replace(/^﻿/, '');
        check();
    } catch {
        toast.error(t('customers.imp.fileBad'));
    } finally {
        if (fileInput.value) fileInput.value.value = '';
    }
}

async function send() {
    sending.value = true;
    try {
        const res = await api<{ created: number; updated: number; skipped: number }>('customers/import', {
            method: 'POST',
            body: { rows: good.value.map((r) => ({ name: r.name, phone: r.phone, birthday: r.birthday })), consent: consent.value, status: kind.value },
        });
        toast.ok(t('customers.imp.done', { created: num(res.created), updated: num(res.updated), skipped: num(res.skipped + bad.value) }));
        emit('imported');
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        sending.value = false;
    }
}
const phoneText = (p: string | null) => (p ? `${p.slice(0, 5)} ${p.slice(5)}` : '—');
</script>

<template>
    <div class="o-sheet-bg" @click.self="emit('close')">
        <div class="o-sheet wide" role="dialog" aria-modal="true" :aria-label="t('customers.imp.title')">
            <div class="o-sheet__head">
                <b class="o-h2" style="flex: 1">{{ step === 'paste' ? t('customers.imp.title') : t('customers.imp.preview') }}</b>
                <button type="button" class="im__x" :aria-label="t('customers.sheet.close')" @click="emit('close')">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                </button>
            </div>

            <div v-if="step === 'paste'" class="o-sheet__body">
                <p class="o-text">{{ t('customers.imp.how') }}</p>
                <code class="im__ex">{{ t('customers.imp.example') }}</code>
                <label class="o-field">
                    <span>{{ t('customers.imp.paste') }}</span>
                    <textarea v-model="text" class="o-input im__ta" rows="8" spellcheck="false"></textarea>
                </label>
                <div class="im__or"><span>{{ t('customers.imp.or') }}</span></div>
                <label class="im__file">
                    <input ref="fileInput" type="file" accept=".csv,text/csv,text/plain" @change="onFile" />
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>
                    <span>
                        <b>{{ t('customers.imp.upload') }}</b>
                        <small>{{ t('customers.imp.uploadHint') }}</small>
                    </span>
                </label>
            </div>

            <div v-else class="o-sheet__body">
                <div class="im__sum">
                    <span class="o-pill green">{{ t('customers.imp.ok', { n: num(good.length) }) }}</span>
                    <span v-if="bad" class="o-pill rose">{{ t('customers.imp.bad', { n: num(bad) }) }}</span>
                </div>
                <div class="im__table" role="table">
                    <div class="im__tr im__th" role="row">
                        <span role="columnheader">{{ t('customers.imp.colName') }}</span>
                        <span role="columnheader">{{ t('customers.imp.colPhone') }}</span>
                        <span role="columnheader">{{ t('customers.imp.colBirthday') }}</span>
                    </div>
                    <div v-for="(r, i) in rows.slice(0, SHOW)" :key="i" class="im__tr" :class="{ off: !r.ok }" role="row">
                        <span role="cell">{{ r.name || '—' }}</span>
                        <span role="cell">{{ phoneText(r.phone) }}<em v-if="!r.ok"> · {{ r.dup ? t('customers.imp.dup') : t('customers.imp.skip') }}</em></span>
                        <span role="cell">{{ r.birthday ? day(r.birthday) : '—' }}</span>
                    </div>
                    <div v-if="rows.length > SHOW" class="im__tr im__moreRows">{{ t('customers.imp.moreRows', { n: num(rows.length - SHOW) }) }}</div>
                </div>
                <div class="o-field">
                    <span>{{ t('customers.imp.kind') }}</span>
                    <div class="im__chips">
                        <button type="button" class="im__chip" :class="{ on: kind === 'won' }" @click="kind = 'won'">{{ t('customers.imp.kindWon') }}</button>
                        <button type="button" class="im__chip" :class="{ on: kind === 'new' }" @click="kind = 'new'">{{ t('customers.imp.kindNew') }}</button>
                    </div>
                </div>
                <label class="im__consent">
                    <input v-model="consent" type="checkbox" />
                    <span>
                        <b>{{ t('customers.imp.consent') }}</b>
                        <small>{{ t('customers.imp.consentHint') }}</small>
                    </span>
                </label>
            </div>

            <div class="o-sheet__foot">
                <template v-if="step === 'paste'">
                    <button type="button" class="btn xl bp im__main" :disabled="!text.trim()" @click="check">{{ t('customers.imp.next') }}</button>
                </template>
                <template v-else>
                    <button type="button" class="btn xl soft" @click="step = 'paste'">{{ t('customers.imp.back') }}</button>
                    <button type="button" class="btn xl bp im__main" :disabled="sending || !good.length" @click="send">
                        {{ sending ? t('customers.imp.importing') : t('customers.imp.confirm', { n: num(good.length) }) }}
                    </button>
                </template>
            </div>
        </div>
    </div>
</template>

<style scoped>
.im__x { width: 44px; height: 44px; border-radius: 12px; border: 0; background: var(--sunk); color: var(--ink-2); display: grid; place-items: center; cursor: pointer; }
.im__x svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
.im__ex { display: block; padding: 10px 14px; border-radius: 10px; background: var(--sunk); font: 500 14px/1.4 var(--f); color: var(--ink-2); }
.im__ta { font: 400 15px/1.55 var(--f); min-height: 170px; }
.im__or { display: flex; align-items: center; gap: 12px; color: var(--ink-4); font: 500 13px/1 var(--f); }
.im__or::before, .im__or::after { content: ''; flex: 1; height: 1px; background: var(--line); }
.im__file { position: relative; display: flex; align-items: center; gap: 14px; min-height: 64px; padding: 12px 16px; border: 1.5px dashed var(--line-2); border-radius: 14px; cursor: pointer; }
.im__file:hover { border-color: var(--ink-4); background: #fafbfc; }
.im__file input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
.im__file svg { width: 24px; height: 24px; fill: none; stroke: var(--ink-2); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
.im__file span { display: flex; flex-direction: column; gap: 3px; font: 600 15px/1.3 var(--f); color: var(--ink); }
.im__file small, .im__consent small { font: 400 13px/1.4 var(--f); color: var(--ink-3); }
.im__sum { display: flex; flex-wrap: wrap; gap: 8px; }
.im__table { border: 1px solid var(--line); border-radius: 12px; overflow: auto; max-height: 320px; }
.im__tr { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, .8fr); gap: 10px; padding: 10px 14px; border-top: 1px solid var(--line); font: 400 14px/1.35 var(--f); color: var(--ink); }
.im__tr span { overflow: hidden; text-overflow: ellipsis; }
.im__th { position: sticky; top: 0; background: var(--sunk); border-top: 0; font-weight: 600; color: var(--ink-3); font-size: 13px; }
.im__tr.off { color: var(--ink-4); text-decoration: line-through; text-decoration-color: rgba(148, 163, 184, .6); }
.im__tr.off em { font-style: normal; color: var(--o-rose); text-decoration: none; display: inline-block; }
.im__moreRows { display: block; color: var(--ink-3); font-size: 13px; }
.im__chips { display: flex; flex-wrap: wrap; gap: 8px; }
.im__chip { height: 44px; padding: 0 16px; border-radius: 99px; border: 1.5px solid var(--line-2); background: var(--card); color: var(--ink-2); font: 600 14px/1 var(--f); cursor: pointer; }
.im__chip.on { background: var(--ink); border-color: var(--ink); color: #fff; }
.im__consent { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border-radius: 12px; background: var(--o-wa-bg); cursor: pointer; }
.im__consent input { width: 22px; height: 22px; margin: 0; flex-shrink: 0; accent-color: var(--o-wa); }
.im__consent span { display: flex; flex-direction: column; gap: 3px; font: 600 14px/1.4 var(--f); color: #14532d; }
.im__main { flex: 1; }
@media (max-width: 560px) {
    .im__tr { grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); }
    .im__tr > span:nth-child(3) { display: none; }
}
</style>
