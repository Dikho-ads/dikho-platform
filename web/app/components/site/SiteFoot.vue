<script setup lang="ts">
// Footer of a business website: who it is, every section, what it offers, how to reach it, and the details the law asks for.
const { s, t, phone, tap } = useSitePage();
const links = useSiteLinks();
const offers = computed(() => (s.value.services.length ? s.value.services : s.value.products).slice(0, 6));
const socials = computed(() =>
    (['instagram', 'facebook', 'youtube', 'website'] as const).flatMap((k) => (s.value.socials[k] ? [{ href: s.value.socials[k]!, text: k === 'website' ? t('website') : k === 'youtube' ? 'YouTube' : k[0]!.toUpperCase() + k.slice(1) }] : [])),
);
const email = computed(() => s.value.legal.company?.email || s.value.legal.grievance?.email);
const year = new Date().getFullYear();
</script>

<template>
    <footer class="sxb sx-night">
        <div class="sx-in">
            <div class="sxb__cols">
                <div class="sxb__who">
                    <b class="sxb__name">{{ s.name }}</b>
                    <span v-if="s.name_local && s.name_local !== s.name" class="sxb__local">{{ s.name_local }}</span>
                    <p>{{ s.tagline || s.type.label }}</p>
                    <ul v-if="socials.length" class="sxb__soc">
                        <li v-for="x in socials" :key="x.text"><a :href="x.href" target="_blank" rel="noopener">{{ x.text }}</a></li>
                    </ul>
                </div>
                <nav :aria-label="t('sections')">
                    <h2>{{ t('explore') }}</h2>
                    <a v-for="l in links" :key="l.id" :href="`#${l.id}`">{{ l.text }}</a>
                </nav>
                <div v-if="offers.length">
                    <h2>{{ t(s.services.length ? 'servicesNav' : 'productsNav') }}</h2>
                    <a v-for="(x, i) in offers" :key="i" :href="s.services.length ? '#services' : '#products'">{{ x.name }}</a>
                </div>
                <div class="sxb__reach">
                    <h2>{{ t('visitTitle') }}</h2>
                    <a v-if="s.address.line" :href="s.address.directions_url || '#visit'" target="_blank" rel="noopener" @click="tap('directions')">{{ s.address.line }}</a>
                    <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="sxb__tel" @click="tap('call')">+91 {{ phone }}</a>
                    <a v-if="email" :href="`mailto:${email}`">{{ email }}</a>
                    <p v-for="h in s.hours" :key="h.days">{{ h.days }}: {{ h.time }}</p>
                </div>
            </div>
            <SiteLegal />
            <div class="sxb__end">
                <span>{{ t('allRights', { year, name: s.legal.company?.name || s.name }) }}</span>
                <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                <a href="/">{{ t('madeWith') }}</a>
            </div>
        </div>
    </footer>
</template>

<style>
.sxb {
    padding-top: clamp(52px, 6vw, 84px);
    font-size: 15.5px;
    line-height: 1.5;
}
.sxb__cols {
    display: grid;
    grid-template-columns: 1.5fr 0.8fr 1.1fr 1.3fr;
    gap: 40px clamp(28px, 4vw, 64px);
    padding-bottom: clamp(40px, 4.6vw, 64px);
}
.sxb__cols > * {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 9px;
    min-width: 0;
}
.sxb h2 {
    margin-bottom: 7px;
    font: 600 16px/1.3 var(--body);
    letter-spacing: 0;
    text-transform: none;
    color: #fff;
}
.sxb a:hover {
    color: #fff;
}
.sxb__name {
    font-family: var(--head);
    font-size: clamp(27px, 2.5vw, 36px);
    font-weight: var(--hw);
    line-height: 1.12;
    text-transform: var(--case);
    color: #fff;
}
.sxb__local {
    font-size: 17px;
    color: var(--dark-text);
}
.sxb__who p {
    max-width: 34ch;
}
.sxb__soc {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 20px;
    margin-top: 12px;
}
.sxb__soc a {
    color: #fff;
    text-decoration: underline;
    text-decoration-color: var(--dark-line);
    text-underline-offset: 5px;
}
.sxb .sxb__tel {
    font-size: 21px;
    font-weight: 600;
    color: #fff;
}
.sxb__end {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 28px;
    padding-block: 22px 26px;
    border-top: 1px solid var(--dark-line);
    font-size: 14px;
    color: var(--dark-muted);
}
.sxb__end span {
    margin-right: auto;
}
@media (max-width: 999px) {
    .sxb__cols {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 599px) {
    .sxb__who,
    .sxb__reach {
        grid-column: 1 / -1;
    }
    .sxb__cols nav a,
    .sxb__cols > div:not(.sxb__reach) > a {
        padding-block: 3px;
    }
    .sxb {
        padding-bottom: 76px;
    }
}
</style>
