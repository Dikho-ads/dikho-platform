<script setup lang="ts">
// A clinic's rate list, every service in English, Hindi and Marathi, as the Maharashtra Clinical Establishments Bill 2026
// (clause 11) asks. All three languages always show, whatever the site's language is.
const props = defineProps<{ tone?: 'soft' | 'night' }>();
const { s, t } = useSitePage();
</script>

<template>
    <section v-if="s.rates.length" id="rates" class="sx-sec sxc" :class="props.tone && `sx-${props.tone}`">
        <div class="sx-in">
            <div class="sx-head">
                <h2 class="sx-h2">{{ t('ratesTitle') }}</h2>
                <p>{{ t('ratesNote') }}<template v-if="s.rates_updated_on"><br />{{ t('ratesUpdated', { date: s.rates_updated_on }) }}</template></p>
            </div>
            <table>
                <thead><tr><th scope="col" lang="en">Service</th><th scope="col" lang="hi">सेवा</th><th scope="col" lang="mr">सेवा (मराठी)</th><th scope="col">{{ t('charge') }}</th></tr></thead>
                <tbody>
                    <tr v-for="r in s.rates" :key="r.en + r.price"><th scope="row" lang="en">{{ r.en }}</th><td lang="hi">{{ r.hi }}</td><td lang="mr">{{ r.mr }}</td><td>{{ r.price }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</template>

<style>
.sxc table {
    width: 100%;
    border-collapse: collapse;
    font-size: 17px;
    line-height: 1.45;
}
.sxc :is(th, td) {
    padding: 15px 18px 15px 0;
    border-bottom: 1px solid var(--line);
    text-align: left;
    vertical-align: baseline;
}
.sxc thead th {
    border-color: color-mix(in srgb, var(--ink) 55%, transparent);
    font-size: 15px;
    font-weight: 500;
    color: var(--muted);
}
.sxc tbody th {
    font-weight: 600;
    color: var(--ink);
}
.sxc :is(th, td):last-child {
    padding-right: 0;
    text-align: right;
    white-space: nowrap;
}
.sxc td:last-child {
    font-weight: 600;
    color: var(--ink);
}
@media (max-width: 719px) {
    .sxc thead {
        display: none;
    }
    .sxc tr {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 0 16px;
        padding-block: 13px;
        border-bottom: 1px solid var(--line);
    }
    .sxc :is(th, td) {
        grid-column: 1;
        padding: 0;
        border: 0;
    }
    .sxc td:not(:last-child) {
        font-size: 15.5px;
        color: var(--muted);
    }
    .sxc td:last-child {
        grid-column: 2;
        grid-row: 1;
    }
}
</style>
