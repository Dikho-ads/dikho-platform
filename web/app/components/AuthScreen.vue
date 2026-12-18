<script setup lang="ts">
// Sign in and sign up share this screen: email (plus name and WhatsApp for sign-up) → 6-digit
// code by email → verify. The code step lives in the URL (?step=code) so Back returns to the form.
// In local mode the API returns debug_code, shown as "Demo code" with a one-tap fill.
const props = defineProps<{ mode: 'login' | 'signup' }>();

const auth = useAuth();
const toast = useToast();
const route = useRoute();
const router = useRouter();


// The sample account the demo shortcut signs in to (seeded locally; see API.md "Demo accounts").
const DEMO_EMAIL = 'ramesh@saimobile.test';
// Dev builds talk to a local API that returns debug codes; production never shows the shortcut.
const showDemo = import.meta.dev;

const isSignup = computed(() => props.mode === 'signup');
// Form values survive the ?step=code navigation (same component instance on the same route).
const name = useState('auth-name', () => '');
const email = useState('auth-email', () => '');
const phone = useState('auth-phone', () => '');
const loginId = useState('auth-login-id', () => '');
const agree = ref(false);
const code = ref('');
const secs = ref(30);
const tried = ref(false);
const codeTried = ref(false);
const busy = ref(false);
const resending = ref(false);
const demoBusy = ref(false);
const debugCode = ref<string | null>(null);
// The art panel shows /images/login-billboard.jpg only once it has loaded; until then the branded backdrop stands alone.
const artPhoto = ref(false);
const ART_PHOTO_SRC = '/images/login-billboard.jpg';
// Purpose used for the last code request (the demo shortcut always signs in).
const purpose = ref<'login' | 'signup'>(props.mode);
const serverErr = ref<Record<string, string>>({});
const codeErr = ref('');

const { t, locale } = useI18n();
const emailOk = computed(() => /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(email.value.trim()));
const nameOk = computed(() => name.value.trim().length >= 2);
const phoneOk = computed(() => /^[6-9]\d{9}$/.test(phone.value));
const loginChannel = computed<'email' | 'phone'>(() => (/^\d+$/.test(loginId.value) ? 'phone' : 'email'));
const loginOk = computed(() =>
    loginChannel.value === 'phone' ? /^[6-9]\d{9}$/.test(loginId.value) : /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(loginId.value.trim()),
);
const codeTarget = computed(() => {
    if (purpose.value === 'signup') return email.value.trim();
    return loginChannel.value === 'phone' ? `+91 ${loginId.value.slice(0, 5)} ${loginId.value.slice(5)}` : loginId.value.trim();
});
const step = computed(() => (route.query.step === 'code' && (purpose.value === 'signup' ? emailOk.value : loginOk.value) ? 'code' : 'form'));
const errs = computed(() => {
    const e: Record<string, string> = {};
    if (tried.value) {
        if (isSignup.value && !nameOk.value) e.name = t('auth.errName');
        if (isSignup.value && !emailOk.value) e.email = t('auth.errEmail');
        if (!isSignup.value && !loginOk.value) e.login = t('auth.errLogin');
        if (isSignup.value && !phoneOk.value) e.phone = t('auth.errPhone');
        if (isSignup.value && !agree.value) e.agree = t('auth.errAgree');
    }
    for (const [k, v] of Object.entries(serverErr.value)) if (!e[k]) e[k] = v;
    return e;
});
const cells = computed(() => [0, 1, 2, 3, 4, 5].map((i) => ({ d: code.value[i] || '', cls: 'c' + (i === code.value.length ? ' on' : '') })));
const codeBad = computed(() => (codeTried.value && code.value.length !== 6) || !!codeErr.value);
const switchQuery = computed(() => (typeof route.query.next === 'string' ? { next: route.query.next } : {}));

watch([name, email, phone, loginId], () => (serverErr.value = {}));

watch(
    () => props.mode,
    (mode) => {
        purpose.value = mode;
        tried.value = false;
        serverErr.value = {};
    },
);

let bv: ReturnType<typeof setInterval> | null = null;
onMounted(() => {
    bv = setInterval(() => {
        if (step.value === 'code' && secs.value > 0) secs.value -= 1;
    }, 1000);
});
onBeforeUnmount(() => {
    if (bv) clearInterval(bv);
});

function message(e: ApiError) {
    return e.status === 429 ? t('auth.errMany') : e.message;
}

function onCode(e: Event) {
    const el = e.target as HTMLInputElement;
    code.value = el.value.replace(/\D/g, '').slice(0, 6);
    el.value = code.value;
    codeErr.value = '';
    if (code.value.length === 6) verify();
}
function onPhone(e: Event) {
    const el = e.target as HTMLInputElement;
    phone.value = el.value.replace(/\D/g, '').slice(0, 10);
    el.value = phone.value;
}

/** Digits (with optional +, spaces or dashes) mean a mobile number shown after a fixed +91; anything else is an email. */
function onLoginId(e: Event) {
    const el = e.target as HTMLInputElement;
    const raw = el.value;
    if (/^[+\d\s-]+$/.test(raw) && /\d/.test(raw)) {
        let digits = raw.replace(/\D/g, '');
        if (digits.length > 10 && digits.startsWith('91')) digits = digits.slice(2);
        else if (digits.length > 10 && digits.startsWith('0')) digits = digits.slice(1);
        loginId.value = digits.slice(0, 10);
        el.value = loginId.value;
    } else {
        loginId.value = raw;
    }
}

function identityPayload(p: 'login' | 'signup') {
    if (p === 'signup') return { email: email.value.trim(), name: name.value.trim(), phone: phone.value };
    return loginChannel.value === 'phone' ? { phone: loginId.value } : { email: loginId.value.trim() };
}

function focusCode() {
    nextTick(() => document.getElementById('cd')?.focus());
}

async function sendCode(p: 'login' | 'signup') {
    const res = await auth.requestCode({ ...identityPayload(p), purpose: p });
    purpose.value = p;
    debugCode.value = res.debug_code ?? null;
    secs.value = 30;
    code.value = '';
    codeTried.value = false;
    codeErr.value = '';
    return res;
}

async function submitForm() {
    tried.value = true;
    serverErr.value = {};
    if (Object.keys(errs.value).length || busy.value) return;
    busy.value = true;
    try {
        await sendCode(props.mode);
        toast.ok(`${t('auth.sent')} ${codeTarget.value}`);
        await router.push({ query: { ...route.query, step: 'code' } });
        focusCode();
    } catch (err) {
        const e = toApiError(err);
        const fe: Record<string, string> = {};
        for (const k of ['name', 'email', 'phone']) if (e.field(k)) fe[isSignup.value ? k : 'login'] = e.field(k)!;
        if (Object.keys(fe).length) serverErr.value = fe;
        else toast.error(message(e));
    } finally {
        busy.value = false;
    }
}

function leave() {
    if (import.meta.client && window.history.state?.back) router.back();
    else router.push('/');
}

function goBack() {
    if (import.meta.client && window.history.state?.back) router.back();
    else router.replace({ query: { ...route.query, step: undefined } });
}

async function resend() {
    if (resending.value) return;
    resending.value = true;
    try {
        await sendCode(purpose.value);
        toast.ok(t('auth.resent'));
        focusCode();
    } catch (err) {
        toast.error(message(toApiError(err)));
    } finally {
        resending.value = false;
    }
}

function fillDemoCode() {
    if (!debugCode.value) return;
    code.value = debugCode.value;
    codeErr.value = '';
    verify();
}

async function verify() {
    codeTried.value = true;
    if (code.value.length !== 6 || busy.value) return;
    busy.value = true;
    codeErr.value = '';
    try {
        const account = await auth.verify({ ...identityPayload(purpose.value), code: code.value, purpose: purpose.value });
        name.value = '';
        phone.value = '';
        loginId.value = '';
        await goNext(account);
    } catch (err) {
        const e = toApiError(err);
        codeErr.value = e.field('code') || message(e);
        code.value = '';
        focusCode();
    } finally {
        busy.value = false;
    }
}

async function demo() {
    if (demoBusy.value) return;
    demoBusy.value = true;
    try {
        loginId.value = DEMO_EMAIL;
        serverErr.value = {};
        const res = await sendCode('login');
        await router.push({ query: { ...route.query, step: 'code' } });
        if (res.debug_code) {
            code.value = res.debug_code;
            await verify();
        } else {
            focusCode();
        }
    } catch (err) {
        toast.error(message(toApiError(err)));
    } finally {
        demoBusy.value = false;
    }
}

async function goNext(account: any) {
    const setupDone = !!account?.shop?.setup_complete;
    const next = route.query.next;
    // Admin pages (e.g. the blog editor) do not need a shop.
    if (purpose.value === 'login' && typeof next === 'string' && next.startsWith('/admin')) return navigateTo(next, { replace: true });
    if (purpose.value === 'signup' || !setupDone) return navigateTo('/setup', { replace: true });
    return navigateTo(typeof next === 'string' && next.startsWith('/app') ? next : '/app', { replace: true });
}
</script>

<template>
    <div class="app auth-screen">
        <!-- One canvas behind both halves: grid + soft glows. The marigold glow sits on the seam so the panel's light spills into the form side. -->
        <div class="auth-canvas" aria-hidden="true">
            <div class="auth-grid"></div>
            <span class="glow glow--indigo"></span>
            <span class="glow glow--acc"></span>
            <span class="glow glow--sky"></span>
        </div>

        <aside class="login-art">
            <ClientOnly>
                <img v-show="artPhoto" class="login-photo" :src="ART_PHOTO_SRC" alt="" @load="artPhoto = true"
                    @error="artPhoto = false" />
            </ClientOnly>
            <div class="login-art__grid" aria-hidden="true"></div>
            <Logo class="login-art__mark" variant="square_transparent" :width="460" :height="460" aria-hidden="true" />
            <div class="login-top">
                <span class="login-top__dot"></span>{{ t('auth.artTop') }}
            </div>
            <ul class="login-chips" aria-hidden="true">
                <li class="chip-card">
                    <span class="chip-card__ic chip-card__ic--acc"><svg class="i s" viewBox="0 0 24 24">
                            <path d="M4 5h16v14H4zM4 15l4.5-4.5 4 4 2.5-2.5L20 17"></path>
                        </svg></span>
                    <span class="chip-card__tx"><b>{{ t('auth.chip1Title') }}</b><span>{{ t('auth.chip1Sub') }}</span></span>
                </li>
                <li class="chip-card chip-card--shift">
                    <span class="chip-card__ic chip-card__ic--ok"><svg class="i s" viewBox="0 0 24 24">
                            <path d="M4 12.5l5 5L20 6.5"></path>
                        </svg></span>
                    <span class="chip-card__tx"><b>{{ t('auth.chip2Title') }}</b><span>{{ t('auth.chip2Sub') }}</span></span>
                </li>
                <li class="chip-card">
                    <span class="chip-card__ic chip-card__ic--sky"><svg class="i s" viewBox="0 0 24 24">
                            <path d="M4 19h16M7 16V10M12 16V6M17 16v-4"></path>
                        </svg></span>
                    <span class="chip-card__tx"><b>{{ t('auth.chip3Title') }}</b><span>{{ t('auth.chip3Sub') }}</span></span>
                </li>
            </ul>
            <div class="login-copy">
                <span class="login-copy__title">{{ t('auth.tagline') }}</span>
                <span class="login-copy__sub">{{ t('auth.artSub') }}</span>
            </div>
        </aside>

        <div class="login-form">
            <div class="login-form__top">
                <NuxtLink class="brand login-form__brand" style="padding: 0" to="/" :aria-label="t('common.layout.homeAria')">
                    <Logo variant="rectangle" width="auto" :height="28" />
                </NuxtLink>
                <span class="sp"></span>
                <LanguageSwitch />
            </div>
            <!-- Phones only: the art panel is hidden, this short brand moment replaces it. -->
            <div class="m-hero">
                <NuxtLink class="m-hero__logo" to="/" :aria-label="t('common.layout.homeAria')">
                    <Logo variant="square" :width="60" :height="60" radius="24%" />
                </NuxtLink>
                <p class="m-hero__title">{{ t('auth.tagline') }}</p>
                <p class="m-hero__sub">{{ t('auth.heroSub') }}</p>
            </div>
            <div class="login-form__center">
                <div class="auth" :lang="locale">
                    <!-- step 1: form -->
                    <form v-if="step === 'form'" :key="'f' + isSignup" class="rise auth__body" novalidate
                        @submit.prevent="submitForm">
                        <button type="button" class="auth__back" @click="leave"><svg class="i s" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M19 12H5M11 6l-6 6 6 6"></path>
                            </svg>{{ t('auth.back') }}</button>
                        <div class="auth__head">
                            <h1 class="h-lg">{{ isSignup ? t('auth.upTitle') : t('auth.inTitle') }}</h1>
                            <p class="ts muted">{{ isSignup ? t('auth.upSub') : t('auth.inSub') }}</p>
                        </div>
                        <div v-if="isSignup" class="fld">
                            <label class="lab" for="nm">{{ t('auth.name') }}</label>
                            <input id="nm" v-model="name" class="in lg" :class="{ bad: errs.name }" type="text"
                                autocomplete="name" :placeholder="t('auth.namePh')" :aria-invalid="!!errs.name" />
                            <span v-if="errs.name" class="err">{{ errs.name }}</span>
                        </div>
                        <div v-if="isSignup" class="fld">
                            <label class="lab" for="em">{{ t('auth.email') }}</label>
                            <input id="em" v-model="email" class="in lg" :class="{ bad: errs.email }" type="email"
                                autocomplete="email" inputmode="email" :placeholder="t('auth.emailPh')"
                                :aria-invalid="!!errs.email" />
                            <span v-if="errs.email" class="err">
                                {{ errs.email }}
                                <NuxtLink v-if="serverErr.email && /sign in/i.test(serverErr.email)"
                                    class="lnk" :to="{ path: '/login', query: switchQuery }">{{ t('auth.signIn') }}</NuxtLink>
                            </span>
                        </div>
                        <div v-else class="fld">
                            <label class="lab" for="lid">{{ t('auth.loginLabel') }}</label>
                            <div class="iw">
                                <span v-if="loginChannel === 'phone'" class="pre">+91</span>
                                <input id="lid" class="in lg" :class="{ bad: errs.login }" type="text"
                                    autocomplete="username" autocapitalize="off" spellcheck="false"
                                    :inputmode="loginChannel === 'phone' ? 'numeric' : 'email'"
                                    :placeholder="t('auth.loginPh')" :value="loginId" :aria-invalid="!!errs.login"
                                    @input="onLoginId" />
                            </div>
                            <span v-if="errs.login" class="err">
                                {{ errs.login }}
                                <NuxtLink v-if="serverErr.login && /create/i.test(serverErr.login)" class="lnk"
                                    :to="{ path: '/signup', query: switchQuery }">{{ t('auth.signUp') }}</NuxtLink>
                            </span>
                        </div>
                        <div v-if="isSignup" class="fld">
                            <label class="lab" for="ph">{{ t('auth.phone') }}</label>
                            <div class="iw"><span class="pre">+91</span><input id="ph" class="in lg"
                                    :class="{ bad: errs.phone }" type="tel" inputmode="numeric"
                                    autocomplete="tel-national" placeholder="98765 43210" :value="phone"
                                    :aria-invalid="!!errs.phone" @input="onPhone" /></div>
                            <span v-if="errs.phone" class="err">{{ errs.phone }}</span>
                            <span v-else class="hint">{{ t('auth.phoneHint') }}</span>
                        </div>
                        <div v-if="isSignup" class="fld">
                            <label class="agree"><input v-model="agree" type="checkbox" /><i18n-t keypath="auth.agree" tag="span" scope="global">
                                    <template #terms><NuxtLink to="/terms" target="_blank">{{ t('auth.terms') }}</NuxtLink></template>
                                    <template #privacy><NuxtLink to="/privacy" target="_blank">{{ t('auth.privacy') }}</NuxtLink></template>
                                </i18n-t></label>
                            <span v-if="errs.agree" class="err">{{ errs.agree }}</span>
                        </div>
                        <button type="submit" class="btn bp lg full" :disabled="busy || demoBusy" :aria-busy="busy">
                            <span v-if="busy" class="spinner" aria-hidden="true"></span>{{ busy ? t('auth.sending') : t('auth.cont') }}
                        </button>
                        <p v-if="isSignup" class="ts muted auth__switch">{{ t('auth.haveAcc') }} <NuxtLink class="lnk"
                                :to="{ path: '/login', query: switchQuery }">{{ t('auth.signIn') }}</NuxtLink>
                        </p>
                        <p v-else class="ts muted auth__switch">{{ t('auth.noAcc') }} <NuxtLink class="lnk"
                                :to="{ path: '/signup', query: switchQuery }">{{ t('auth.signUp') }}</NuxtLink>
                        </p>
                        <i18n-t v-if="!isSignup" keypath="auth.inAgree" tag="p" class="auth__legal" scope="global">
                            <template #terms><NuxtLink to="/terms" target="_blank">{{ t('auth.terms') }}</NuxtLink></template>
                            <template #privacy><NuxtLink to="/privacy" target="_blank">{{ t('auth.privacy') }}</NuxtLink></template>
                        </i18n-t>
                        <div v-if="showDemo" class="demo">
                            <button type="button" class="btn bs full" :disabled="busy || demoBusy" @click="demo">
                                <span v-if="demoBusy" class="spinner dark-spin"
                                    aria-hidden="true"></span>{{ demoBusy ? t('auth.sending') : t('auth.demo') }}
                            </button>
                            <span class="hint">{{ t('auth.demoHint') }}</span>
                        </div>
                    </form>

                    <!-- step 2: email code -->
                    <form v-else class="rise auth__body" novalidate @submit.prevent="verify">
                        <button type="button" class="auth__back" @click="goBack"><svg class="i s" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path d="M19 12H5M11 6l-6 6 6 6"></path>
                            </svg>{{ t('auth.back') }}</button>
                        <div class="auth__head">
                            <h1 class="h-lg">{{ t('auth.codeTitle') }}</h1>
                            <p class="ts muted">{{ t('auth.codeSub') }} <b
                                    style="color: #0f172a; overflow-wrap: anywhere">{{ codeTarget }}</b></p>
                        </div>
                        <button v-if="debugCode" type="button" class="democode" :disabled="busy" @click="fillDemoCode">
                            <span class="lm" style="font-family: var(--f)">{{ t('auth.demoCode') }}:</span>
                            <b class="mono" style="font-size: 15px; letter-spacing: 0.12em">{{ debugCode }}</b>
                            <span class="sp"></span>
                            <span class="tx" style="font-weight: 500">{{ t('auth.fill') }}</span>
                        </button>
                        <div class="fld">
                            <label class="lab" for="cd">{{ t('auth.codeLabel') }}</label>
                            <div class="otp" :class="{ bad: codeBad }">
                                <span v-for="(c, i) in cells" :key="i" :class="c.cls">{{ c.d }}</span>
                                <input id="cd" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                                    :value="code" :aria-invalid="codeBad" @input="onCode" />
                            </div>
                            <span v-if="codeErr" class="err">{{ codeErr }}</span>
                            <span v-else-if="codeTried && code.length !== 6" class="err">{{ t('auth.errCode') }}</span>
                        </div>
                        <button type="submit" class="btn bp lg full" :disabled="busy" :aria-busy="busy">
                            <span v-if="busy" class="spinner"
                                aria-hidden="true"></span>{{ busy ? t('auth.verifying') : t('auth.verify') }}
                        </button>
                        <div class="auth__row">
                            <span v-if="secs > 0" class="ts muted">{{ t('auth.resendIn') }}
                                0:{{ String(secs).padStart(2, '0') }}</span>
                            <button v-else type="button" class="lnk ts" :disabled="resending"
                                @click="resend">{{ resending ? t('auth.resending') : t('auth.resend') }}</button>
                            <button type="button" class="lnk ts" @click="goBack">{{ t('auth.otherEmail') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* ---------- shared canvas ---------- */
.auth-screen {
    --art-w: 640px;
    --gap: 16px;
    --grid: 44px;
    --navy: #0d1129;
    overflow: hidden;
    background: #fbfaf7;
}

.auth-canvas {
    position: absolute;
    inset: 0;
    pointer-events: none;
}

/* Both grids are pinned to the viewport, so the light grid and the panel's grid line up across the seam. */
.auth-grid,
.login-art__grid {
    position: absolute;
    inset: 0;
    background-size: var(--grid) var(--grid);
    background-attachment: fixed;
}

.auth-grid {
    background-image: linear-gradient(to right, rgba(15, 23, 42, 0.055) 1px, transparent 1px), linear-gradient(to bottom, rgba(15, 23, 42, 0.055) 1px, transparent 1px);
    mask-image: radial-gradient(ellipse 60% 75% at calc(var(--gap) + var(--art-w)) 55%, #000 25%, transparent 80%);
}

.glow {
    position: absolute;
    border-radius: 50%;
    filter: blur(40px);
    translate: -50% -50%;
    animation: drift 18s var(--ease) infinite alternate;
}

.glow--acc {
    left: calc(var(--gap) + var(--art-w));
    top: 78%;
    width: 760px;
    height: 560px;
    background: radial-gradient(closest-side, rgba(252, 181, 46, 0.55), transparent);
}

.glow--indigo {
    left: calc(var(--gap) + var(--art-w) - 40px);
    top: 12%;
    width: 620px;
    height: 460px;
    background: radial-gradient(closest-side, rgba(99, 102, 241, 0.28), transparent);
    animation-delay: -6s;
}

.glow--sky {
    left: 88%;
    top: 30%;
    width: 520px;
    height: 420px;
    background: radial-gradient(closest-side, rgba(56, 189, 248, 0.2), transparent);
    animation-delay: -12s;
}

@keyframes drift {
    to {
        transform: translate(24px, -18px) scale(1.06);
    }
}

/* ---------- art panel: a navy card floating on the canvas, lit from the seam ---------- */
.login-art {
    position: relative;
    flex: 0 0 var(--art-w);
    min-width: 0;
    min-height: 560px;
    margin: var(--gap) 0 var(--gap) var(--gap);
    display: flex;
    flex-direction: column;
    padding: 36px 40px 34px;
    border-radius: 28px;
    overflow: hidden;
    isolation: isolate;
    color: #fff;
    background:
        radial-gradient(90% 60% at 100% 88%, rgba(252, 181, 46, 0.34), transparent 62%),
        radial-gradient(80% 55% at 100% 0%, rgba(99, 102, 241, 0.38), transparent 60%),
        radial-gradient(70% 50% at 0% 100%, rgba(56, 189, 248, 0.12), transparent 60%),
        var(--navy);
    box-shadow:
        0 0 0 1px rgba(255, 255, 255, 0.06) inset,
        0 30px 80px -30px rgba(13, 17, 41, 0.55),
        24px 0 90px -40px rgba(252, 181, 46, 0.5);
}

.login-photo {
    position: absolute;
    inset: 0;
    z-index: -1;
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0.35;
    mix-blend-mode: luminosity;
}

.login-art__grid {
    z-index: -1;
    background-image: linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px), linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
    mask-image: linear-gradient(115deg, transparent 10%, #000 55%, #000 100%);
}

.login-art__mark {
    position: absolute;
    right: -90px;
    bottom: -80px;
    z-index: -1;
    opacity: 0.07;
    pointer-events: none;
}

.login-top {
    display: flex;
    align-items: center;
    gap: 8px;
    font: 500 11px/1 var(--fm);
    color: #cbd5e1;
    letter-spacing: 0.08em;
}

.login-top__dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #fcb52e;
    box-shadow: 0 0 0 4px rgba(252, 181, 46, 0.18);
}

.login-chips {
    list-style: none;
    margin: auto 0;
    padding: 32px 0;
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-width: 360px;
}

.chip-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    box-shadow: 0 12px 30px -18px rgba(0, 0, 0, 0.6);
    animation: rise 0.6s var(--ease) both;
}

.chip-card:nth-child(2) {
    animation-delay: 0.08s;
}

.chip-card:nth-child(3) {
    animation-delay: 0.16s;
}

.chip-card--shift {
    margin-left: 40px;
}

.chip-card__ic {
    flex-shrink: 0;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
}

.chip-card__ic svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.chip-card__ic--acc {
    background: rgba(252, 181, 46, 0.16);
    color: #fcb52e;
}

.chip-card__ic--ok {
    background: rgba(74, 222, 128, 0.14);
    color: #4ade80;
}

.chip-card__ic--sky {
    background: rgba(56, 189, 248, 0.14);
    color: #7dd3fc;
}

.chip-card__tx {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}

.chip-card__tx b {
    font: 600 13.5px/1.25 var(--f);
    color: #f8fafc;
}

.chip-card__tx span {
    font: 500 11.5px/1.3 var(--fm);
    color: #94a3b8;
}

.login-copy {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-width: 460px;
}

.login-copy__title {
    font: 600 26px/1.2 var(--f);
    color: #f8fafc;
    letter-spacing: -0.025em;
}

.login-copy__sub {
    font: 500 12.5px/1.55 var(--fm);
    color: #cbd5e1;
}

/* ---------- form side: transparent, the card floats on the same canvas ---------- */
.login-form {
    position: relative;
    flex: 1 1 520px;
    min-width: 0;
    display: flex;
    flex-direction: column;
    padding: 32px 48px;
}

.login-form__center {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 32px 0;
}

.login-form .seg {
    background: rgba(255, 255, 255, 0.6);
    backdrop-filter: blur(8px);
}

@media (min-width: 900px) {
    .auth-screen {
        height: 100vh;
        height: 100dvh;
        flex-wrap: nowrap;
    }

    .login-art {
        min-height: 0;
    }

    .login-form {
        overflow-y: auto;
        overscroll-behavior: contain;
    }
}

@media (max-width: 1279px) {
    .auth-screen {
        --art-w: 520px;
    }

    .login-form {
        padding: 28px 32px;
    }
}

@media (max-width: 1099px) {
    .auth-screen {
        --art-w: 420px;
    }

    .login-art {
        padding: 28px 28px 26px;
    }

    .chip-card--shift {
        margin-left: 20px;
    }
}

.login-form__top {
    display: flex;
    align-items: center;
    gap: 12px;
}

.m-hero {
    display: none;
}

/* ---------- phones: no art panel. Language switch, a short brand moment, then the form as a bottom sheet ---------- */
@media (max-width: 899px) {
    .login-art {
        display: none;
    }

    .login-form {
        flex-basis: 100%;
        min-height: 100vh;
        min-height: 100dvh;
        padding: 0;
    }

    .login-form__top {
        justify-content: flex-end;
        padding: calc(12px + env(safe-area-inset-top)) 16px 0;
    }

    .login-form__brand {
        display: none;
    }

    .login-form .seg button {
        height: 26px;
        padding: 0 10px;
        font-size: 12px;
    }

    .m-hero {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        flex: 1 1 auto;
        min-height: 230px;
        gap: 8px;
        padding: 12px 28px 28px;
        text-align: center;
    }

    .m-hero__logo {
        position: relative;
        display: grid;
        place-items: center;
        margin-bottom: 10px;
        border-radius: 24%;
    }

    /* Two marigold rings ripple out of the logo, half a beat apart. */
    .m-hero__logo::before,
    .m-hero__logo::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 24%;
        border: 2px solid rgba(252, 181, 46, 0.55);
        pointer-events: none;
        animation: halo 2.8s ease-out infinite;
    }

    .m-hero__logo::after {
        animation-delay: 1.4s;
    }

    .m-hero__title {
        font: 700 22px/1.2 var(--f);
        letter-spacing: -0.03em;
        color: var(--ink);
    }

    .m-hero__sub {
        max-width: 300px;
        font: 400 13.5px/1.5 var(--f);
        color: var(--ink-3);
    }

    .login-form__center {
        flex: 0 0 auto;
        flex-direction: column;
        align-items: stretch;
        padding: 0;
    }

    a.auth__back {
        display: none;
    }

    .glow--acc {
        left: 50%;
        /* Centred on the hero, which fills the space above a sheet of about 380px. */
        top: max(130px, calc(50% - 190px));
        width: 420px;
        height: 340px;
    }

    .glow--indigo {
        left: 12%;
        top: 30px;
        width: 360px;
        height: 300px;
    }

    .glow--sky {
        left: 92%;
        top: 220px;
        width: 320px;
        height: 280px;
    }

    .auth-grid {
        mask-image: radial-gradient(ellipse 85% 42% at 50% max(130px, calc(50% - 190px)), #000 15%, transparent 75%);
    }
}

/* Short phones: keep the brand moment compact so the form (sign-up has four fields) stays in reach. */
@media (max-width: 899px) and (max-height: 720px) {
    .m-hero {
        min-height: 0;
        padding: 0 28px 20px;
    }

    .m-hero__sub {
        display: none;
    }
}

@media (max-height: 700px) and (min-width: 900px) {
    .login-chips {
        display: none;
    }

    .login-art {
        justify-content: space-between;
    }
}

/* ---------- auth card ---------- */
.auth {
    width: 100%;
    max-width: 420px;
    padding: 32px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.74);
    border: 1px solid rgba(226, 232, 240, 0.9);
    backdrop-filter: blur(16px) saturate(1.2);
    box-shadow:
        0 1px 2px rgba(15, 23, 42, 0.04),
        0 30px 60px -30px rgba(15, 23, 42, 0.22);
}

/* Phones: the card becomes a sheet anchored to the bottom edge, with a grab handle. */
@media (max-width: 899px) {
    .auth {
        max-width: none;
        padding: 14px 20px calc(28px + env(safe-area-inset-bottom));
        border-width: 1px 0 0;
        border-radius: 28px 28px 0 0;
        background: rgba(255, 255, 255, 0.94);
        box-shadow: 0 -20px 40px -28px rgba(15, 23, 42, 0.35);
        animation: sheet-up 0.7s var(--ease) 0.15s both;
    }

    .auth::before {
        content: '';
        display: block;
        width: 40px;
        height: 4px;
        margin: 0 auto 22px;
        border-radius: 2px;
        background: var(--line-2);
    }
}

.auth__body {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.auth__head {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.auth__back {
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 32px;
    padding: 0 10px 0 6px;
    margin-left: -6px;
    border: 0;
    border-radius: 8px;
    background: none;
    color: var(--ink-2);
    font: 500 13.5px/1 var(--f);
    text-decoration: none;
    cursor: pointer;
}

.auth__back:hover {
    background: var(--sunk);
    color: var(--ink);
}

.auth__switch {
    text-align: center;
}

.auth__row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.demo {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding-top: 14px;
    border-top: 1px dashed var(--line-2);
}

.democode {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 10px 14px;
    border: 1px dashed #f2a007;
    border-radius: 10px;
    background: #fff8e7;
    color: var(--ink);
    cursor: pointer;
    text-align: left;
}

.democode:hover {
    background: #fdefc8;
}

.in.bad {
    border-color: #f87171;
}

.agree {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    font: 400 13px/1.45 var(--f);
    color: var(--ink-2);
    cursor: pointer;
}

.agree a,
.auth__legal a {
    font-weight: 500;
    color: var(--ink);
    text-decoration: underline;
    text-decoration-color: var(--line-2);
    text-underline-offset: 3px;
}

.auth__legal {
    margin: 0;
    font: 400 12px/1.5 var(--f);
    color: var(--ink-3);
    text-align: center;
}

.agree input {
    width: 16px;
    height: 16px;
    margin: 2px 0 0;
    accent-color: var(--ink);
    flex-shrink: 0;
}

.spinner {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 2px solid rgba(255, 255, 255, 0.35);
    border-top-color: #fff;
    animation: spin 0.8s linear infinite;
}

.spinner.dark-spin {
    border-color: rgba(15, 23, 42, 0.2);
    border-top-color: #0f172a;
}

.btn:disabled {
    opacity: 0.75;
    cursor: progress;
}

/* Short laptop screens (e.g. 1366 x 657): keep the sign-up form close to one screen. */
@media (min-width: 900px) and (max-height: 760px) {
    .login-form {
        padding-top: 20px;
        padding-bottom: 16px;
    }

    .login-form__center {
        padding: 16px 0;
    }

    .auth {
        padding: 24px 28px;
    }

    .auth__body {
        gap: 13px;
    }

    .auth__head h1 {
        font-size: 24px;
    }
}

/* ---------- motion: entrances once, then a few slow ambient loops ---------- */
/* `backwards` (not `both`) so no transform lingers on the panel: a transformed parent would unpin its fixed grid. */
.login-art {
    animation: art-in 0.9s var(--ease) backwards;
}

/* A soft light sweep crosses the panel every few seconds. */
.login-art::after {
    content: '';
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background: linear-gradient(105deg, transparent 35%, rgba(255, 255, 255, 0.07) 50%, transparent 65%);
    transform: translateX(-100%);
    animation: sheen 9s ease-in-out 1.4s infinite;
}

.login-art__mark {
    animation: mark-drift 16s ease-in-out infinite alternate;
}

.login-top {
    animation: rise 0.6s var(--ease) 0.2s both;
}

.login-top__dot {
    animation: dot-pulse 2.4s ease-out infinite;
}

/* Cards rise in one after another, then bob gently out of step with each other. */
.chip-card {
    animation:
        rise 0.6s var(--ease) both,
        chip-float 6s ease-in-out infinite alternate;
    animation-delay: 0.35s, 1s;
}

.chip-card:nth-child(2) {
    animation-delay: 0.47s, 2.2s;
}

.chip-card:nth-child(3) {
    animation-delay: 0.59s, 3.4s;
}

.login-copy>* {
    animation: rise 0.7s var(--ease) 0.55s both;
}

.login-copy>*+* {
    animation-delay: 0.65s;
}

.login-form__top {
    animation: fade-in 0.6s ease 0.1s both;
}

.auth {
    animation: card-in 0.8s var(--ease) 0.15s both;
}

.auth .btn.bp {
    transition:
        transform 0.2s var(--ease),
        box-shadow 0.2s var(--ease),
        background 0.15s;
}

.auth .btn.bp:not(:disabled):hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 22px -12px rgba(15, 23, 42, 0.6);
}

.auth .btn.bp:not(:disabled):active {
    transform: translateY(0);
}

@media (max-width: 899px) {
    .auth {
        animation: sheet-up 0.7s var(--ease) 0.15s both;
    }

    .m-hero__logo {
        animation: logo-pop 0.7s var(--ease) both;
    }

    .m-hero__title {
        animation: rise 0.6s var(--ease) 0.12s both;
    }

    .m-hero__sub {
        animation: rise 0.6s var(--ease) 0.2s both;
    }
}

@keyframes art-in {
    from {
        opacity: 0;
        transform: translateY(18px) scale(0.985);
    }
}

@keyframes card-in {
    from {
        opacity: 0;
        transform: translateY(16px) scale(0.98);
    }
}

@keyframes sheet-up {
    from {
        opacity: 0;
        transform: translateY(48px);
    }
}

@keyframes fade-in {
    from {
        opacity: 0;
    }
}

@keyframes sheen {
    0% {
        transform: translateX(-100%);
    }

    35%,
    100% {
        transform: translateX(100%);
    }
}

@keyframes mark-drift {
    to {
        transform: translate(-10px, -8px) scale(1.04);
    }
}

@keyframes dot-pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(252, 181, 46, 0.55);
    }

    100% {
        box-shadow: 0 0 0 9px rgba(252, 181, 46, 0);
    }
}

@keyframes chip-float {
    to {
        transform: translateY(-6px);
    }
}

@keyframes logo-pop {
    from {
        opacity: 0;
        transform: scale(0.6) rotate(-8deg);
    }
}

@keyframes halo {
    from {
        opacity: 0.8;
        transform: scale(1);
    }

    to {
        opacity: 0;
        transform: scale(1.75);
    }
}

@media (prefers-reduced-motion: reduce) {

    .auth-screen *,
    .auth-screen *::before,
    .auth-screen *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>
