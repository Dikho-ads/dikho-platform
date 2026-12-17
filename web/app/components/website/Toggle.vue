<script setup lang="ts">
// A big on/off row: label + hint on the left, a switch on the right. The whole row is tappable.
const model = defineModel<boolean>({ required: true });
defineProps<{ label: string; hint?: string }>();
</script>

<template>
    <label class="tg">
        <span class="tg__txt">
            <b class="o-h3">{{ label }}</b>
            <span v-if="hint" class="o-small">{{ hint }}</span>
        </span>
        <input v-model="model" type="checkbox" role="switch" class="tg__in" />
        <span class="tg__sw" aria-hidden="true"></span>
    </label>
</template>

<style scoped>
.tg { display: flex; align-items: center; gap: 14px; min-height: 64px; padding: 12px 14px; border: 1px solid var(--line); border-radius: 14px; cursor: pointer; position: relative; }
.tg__txt { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.tg__in { position: absolute; opacity: 0; width: 1px; height: 1px; }
.tg__sw { width: 52px; height: 32px; border-radius: 99px; background: var(--line-2); position: relative; flex-shrink: 0; transition: background .15s; }
.tg__sw::after { content: ""; position: absolute; top: 3px; left: 3px; width: 26px; height: 26px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .25); transition: transform .2s var(--ease); }
.tg__in:checked + .tg__sw { background: var(--o-green); }
.tg__in:checked + .tg__sw::after { transform: translateX(20px); }
.tg__in:focus-visible + .tg__sw { box-shadow: 0 0 0 3px rgba(15, 23, 42, .25); }
</style>
