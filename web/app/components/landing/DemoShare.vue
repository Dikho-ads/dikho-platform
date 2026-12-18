<script setup lang="ts">
// Landing step 3: the owner shares the website link on WhatsApp, and a customer's question comes
// into Dikho.  0 link sent · 1 read · 2 enquiry arrives · 3 chat clears
const { t } = useI18n();
const root = ref<HTMLElement | null>(null);
const { beat } = useBeats([1200, 900, 2700, 700], { el: root, loop: true, still: 2 });
const TICKS = 'M2 12.5l4 4L14 8.5M9 15l1.5 1.5L18.5 8.5';
const GLOBE = 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z';
</script>

<template>
    <div ref="root" class="sh" aria-hidden="true">
        <div class="sh__chat">
            <div class="sh__msg" :class="{ 'is-in': beat !== 3 }">
                <span class="sh__link">
                    <span class="sh__thumb"><svg viewBox="0 0 24 24"><path :d="GLOBE" /></svg></span>
                    <span><b>{{ t('public.landing.demo.signName') }}</b><i>/business/sai-mobile-point</i></span>
                </span>
                <span class="sh__txt">{{ t('public.landing.screen.share.msg') }}</span>
                <span class="sh__meta">10:16 <svg viewBox="0 0 24 24" :class="{ read: beat === 1 || beat === 2 }"><path :d="TICKS" /></svg></span>
            </div>
        </div>
        <div class="sh__toast" :class="{ 'is-in': beat === 2 }">
            <Logo variant="square" :width="26" :height="26" radius="26%" />
            <span class="sh__ttxt"><b>{{ t('public.landing.demo.toast') }}</b><span>{{ t('public.landing.screen.enq.priya') }}: {{ t('public.landing.demo.enqMsg') }}</span></span>
        </div>
    </div>
</template>

<style scoped>
.sh {
    position: relative;
    width: 100%;
    min-height: 236px;
    padding: 14px;
    border-radius: 16px;
    background:
        radial-gradient(circle at 20% 20%, rgba(22, 163, 74, 0.06), transparent 60%),
        #efeae2;
    box-shadow: 0 0 0 1px #e2e8f0;
    font: 400 13px/1.4 var(--f);
    color: #0f172a;
    overflow: hidden;
}
svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.sh__chat {
    display: flex;
    justify-content: flex-end;
}
.sh__msg {
    max-width: 88%;
    padding: 5px 5px 6px;
    border-radius: 12px 3px 12px 12px;
    background: #d9fdd3;
    box-shadow: 0 1px 1px rgba(15, 23, 42, 0.1);
    opacity: 0;
    transform: translateY(8px);
    transition:
        opacity 0.35s,
        transform 0.45s var(--ease);
}
.sh__msg.is-in {
    opacity: 1;
    transform: none;
}
.sh__link {
    display: flex;
    gap: 8px;
    align-items: center;
    padding: 7px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.6);
}
.sh__link > span:last-child {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
}
.sh__link b {
    font-weight: 650;
    font-size: 12.5px;
}
.sh__link i {
    font-style: normal;
    font-size: 11px;
    color: #475569;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.sh__thumb {
    flex: 0 0 34px;
    height: 34px;
    border-radius: 7px;
    display: grid;
    place-items: center;
    background: #1d3a8a;
    color: #ffd23f;
}
.sh__thumb svg {
    width: 18px;
    height: 18px;
}
.sh__txt {
    display: block;
    padding: 6px 5px 0;
}
.sh__meta {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 3px;
    padding: 2px 4px 0;
    font-size: 10.5px;
    color: #64748b;
}
.sh__meta svg {
    width: 16px;
    height: 16px;
    stroke-width: 2;
    color: #94a3b8;
    transition: color 0.3s;
}
.sh__meta svg.read {
    color: #2563eb;
}
.sh__toast {
    position: absolute;
    left: 12px;
    right: 12px;
    bottom: 12px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding: 10px 12px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.96);
    box-shadow:
        0 0 0 1px rgba(15, 23, 42, 0.06),
        0 16px 30px -14px rgba(15, 23, 42, 0.45);
    opacity: 0;
    transform: translateY(20px);
    transition:
        opacity 0.35s,
        transform 0.5s var(--ease);
}
.sh__toast.is-in {
    opacity: 1;
    transform: none;
}
.sh__ttxt {
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 12.5px;
    color: #334155;
}
.sh__ttxt b {
    font-weight: 650;
    color: #0f172a;
}
@media (prefers-reduced-motion: reduce) {
    .sh__msg,
    .sh__toast {
        transition: none;
    }
}
</style>
