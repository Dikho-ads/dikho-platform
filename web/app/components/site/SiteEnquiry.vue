<script setup lang="ts">
// The enquiry form every template uses. A template colours it with CSS variables on a parent:
// --se-bg, --se-fg, --se-muted, --se-line, --se-acc, --se-acc-fg, --se-radius, --se-font.
// Saves the visitor as a contact (lead) of the shop; consent to offers is a separate, unticked box.
import type { PublicSite, SiteCopy } from '~/utils/site';

const props = defineProps<{ site: PublicSite; t: SiteCopy; source?: 'website' | 'offer' | 'qr'; productId?: number | null; compact?: boolean; prefill?: string | null }>();

const route = useRoute();
const form = reactive({ name: '', phone: '', message: props.prefill ?? '', birthday: '', consent: false, website: '' });
const state = ref<'idle' | 'sending' | 'done' | 'error'>('idle');
const error = ref('');

/** a birthday is for shops that send a wish or a small gift, not for a clinic, an advocate or a factory */
const asksBirthday = computed(() => ['food', 'grocery', 'retail', 'beauty', 'fitness', 'electronics'].includes(props.site.type.group));
const phoneOk = computed(() => /^[6-9]\d{9}$/.test(form.phone.replace(/\D/g, '').slice(-10)));
const canSend = computed(() => form.name.trim().length >= 2 && phoneOk.value && state.value !== 'sending');

async function send() {
    if (!canSend.value) return;
    state.value = 'sending';
    error.value = '';
    try {
        await $fetch(`/api/public/sites/${encodeURIComponent(props.site.slug)}/enquiries`, {
            method: 'POST',
            body: {
                name: form.name.trim(),
                phone: form.phone.replace(/\D/g, '').slice(-10),
                message: form.message.trim() || null,
                birthday: form.birthday || null,
                consent: form.consent,
                product_id: props.productId ?? null,
                source: props.source ?? (route.query.src === 'qr' ? 'qr' : 'website'),
                page: route.fullPath,
                website: form.website,
            },
        });
        state.value = 'done';
    } catch (e: any) {
        state.value = 'error';
        error.value = e?.data?.message || props.t('tryAgain');
    }
}
</script>

<template>
    <div class="se" :class="{ compact }">
        <p v-if="state === 'done'" class="se__done" role="status">
            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
            {{ t('thanks') }}
        </p>
        <form v-else class="se__form" novalidate @submit.prevent="send">
            <div class="se__row">
                <label class="se__f">
                    <span>{{ t('name') }}</span>
                    <input v-model="form.name" autocomplete="name" required maxlength="80" />
                </label>
                <label class="se__f">
                    <span>{{ t('phone') }}</span>
                    <input v-model="form.phone" type="tel" inputmode="numeric" autocomplete="tel-national" required maxlength="14" placeholder="98765 43210" />
                </label>
            </div>
            <label v-if="!compact" class="se__f">
                <span>{{ site.enquiry_prompt || t('message') }}</span>
                <textarea v-model="form.message" rows="2" maxlength="500"></textarea>
            </label>
            <label v-if="!compact && asksBirthday" class="se__f se__bday">
                <span>{{ t('birthday') }}</span>
                <input v-model="form.birthday" type="date" />
            </label>
            <label class="se__consent">
                <input v-model="form.consent" type="checkbox" />
                <span>{{ site.consent_text }}</span>
            </label>
            <!-- Honeypot: people never see or fill this. -->
            <input v-model="form.website" class="se__hp" tabindex="-1" autocomplete="off" aria-hidden="true" name="website" />
            <p v-if="state === 'error'" class="se__err" role="alert">{{ error }}</p>
            <button class="se__btn" type="submit" :disabled="!canSend">{{ state === 'sending' ? t('sending') : t('send') }}</button>
        </form>
    </div>
</template>

<style scoped>
.se {
    --_bg: var(--se-bg, var(--paper, #fff));
    --_fg: var(--se-fg, var(--ink, #18181b));
    --_muted: var(--se-muted, var(--muted, #52525b));
    --_line: var(--se-line, var(--line, #d4d4d8));
    --_acc: var(--se-acc, var(--acc, #18181b));
    --_acc-fg: var(--se-acc-fg, var(--on-acc, #fff));
    --_r: var(--se-radius, var(--r, 10px));
    color: var(--_fg);
    font-family: var(--se-font, inherit);
}
.se__form,
.se__f {
    display: flex;
    flex-direction: column;
}
.se__form {
    gap: 18px;
}
.se__row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr));
    gap: 18px;
}
.se__f {
    gap: 7px;
    font-size: 15px;
    font-weight: 500;
    line-height: 1.35;
    color: var(--_fg);
}
.se__f input,
.se__f textarea {
    width: 100%;
    box-sizing: border-box;
    min-height: 50px;
    padding: 12px 14px;
    border: 1px solid color-mix(in srgb, var(--_fg) 30%, transparent);
    border-radius: min(var(--_r), 10px);
    outline: none;
    background: var(--_bg);
    color: var(--_fg);
    font: inherit;
    font-size: 16px;
    font-weight: 400;
}
.se__f textarea {
    resize: vertical;
}
.se__f input::placeholder {
    color: var(--_muted);
    opacity: 0.75;
}
.se__f input:focus,
.se__f textarea:focus {
    border-color: var(--_fg);
    box-shadow: 0 0 0 1px var(--_fg);
}
.se__bday {
    max-width: 280px;
}
.se__consent {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    font-size: 14px;
    line-height: 1.5;
    color: var(--_muted);
    cursor: pointer;
}
.se__consent input {
    flex: none;
    width: 19px;
    height: 19px;
    margin: 1px 0 0;
    accent-color: var(--_acc);
}
.se__hp {
    position: absolute;
    left: -9999px;
    width: 1px;
    height: 1px;
    opacity: 0;
}
.se__btn {
    min-height: 54px;
    border: 0;
    border-radius: var(--_r);
    background: var(--_acc);
    color: var(--_acc-fg);
    font: inherit;
    font-size: 16.5px;
    font-weight: 600;
    cursor: pointer;
}
.se__btn:disabled {
    cursor: not-allowed;
    opacity: 0.62;
}
.se__err {
    margin: 0;
    font-size: 15px;
    color: #b91c1c;
}
.se__done {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0;
    font-size: 18px;
    font-weight: 500;
    line-height: 1.45;
}
.se__done svg {
    flex: none;
    color: #22a35a;
}
</style>
