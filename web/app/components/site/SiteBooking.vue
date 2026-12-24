<script setup lang="ts">
// Dates and guests for a hotel, homestay or hall: the button opens WhatsApp with the request already written.
import type { SiteLang } from '~/utils/site';

const { s, t, main, tap } = useSitePage();
const WORDS: Record<string, Record<SiteLang, string>> = {
    checkIn: { en: 'Check-in', hi: 'चेक-इन', mr: 'चेक-इन' },
    checkOut: { en: 'Check-out', hi: 'चेक-आउट', mr: 'चेक-आउट' },
    date: { en: 'Date', hi: 'तारीख़', mr: 'तारीख' },
    guests: { en: 'Guests', hi: 'मेहमान', mr: 'पाहुणे' },
    ask: { en: 'Check availability', hi: 'उपलब्धता पूछें', mr: 'उपलब्धता विचारा' },
    msgStay: {
        en: 'Hello, I would like to book a stay from {from} to {to} for {n} guests. Is a room available?',
        hi: 'नमस्ते, मुझे {from} से {to} तक {n} लोगों के लिए कमरा चाहिए। क्या कमरा उपलब्ध है?',
        mr: 'नमस्कार, मला {from} ते {to} या काळात {n} जणांसाठी खोली हवी आहे. खोली उपलब्ध आहे का?',
    },
    msgHall: {
        en: 'Hello, I would like to ask about {from} for {n} people. Is it available?',
        hi: 'नमस्ते, मुझे {from} के लिए {n} लोगों की जानकारी चाहिए। क्या उपलब्ध है?',
        mr: 'नमस्कार, मला {from} साठी {n} जणांबद्दल विचारायचं आहे. उपलब्ध आहे का?',
    },
};
const w = (key: string) => WORDS[key]![s.value.locale] ?? WORDS[key]!.en;
const hall = computed(() => s.value.type.key === 'banquet');
const form = reactive({ from: '', to: '', n: hall.value ? 200 : 2 });
const nice = (d: string) => (d ? new Date(`${d}T00:00:00`).toLocaleDateString(`${s.value.locale}-IN`, { day: 'numeric', month: 'short' }) : '…');
const href = computed(() => {
    if (main.value.kind !== 'whatsapp' || !form.from) return main.value.href;
    const text = w(hall.value ? 'msgHall' : 'msgStay').replace('{from}', nice(form.from)).replace('{to}', nice(form.to)).replace('{n}', String(form.n));
    return `${main.value.href.split('?')[0]}?text=${encodeURIComponent(text)}`;
});
</script>

<template>
    <div class="sxk" :class="{ hall }">
        <label><span>{{ w(hall ? 'date' : 'checkIn') }}</span><input v-model="form.from" type="date" /></label>
        <label v-if="!hall"><span>{{ w('checkOut') }}</span><input v-model="form.to" type="date" :min="form.from || undefined" /></label>
        <label><span>{{ w('guests') }}</span><input v-model.number="form.n" type="number" inputmode="numeric" min="1" :max="hall ? 5000 : 40" /></label>
        <a class="sx-btn" :href="href" @click="tap(main.kind)"><SiteIcon v-if="main.kind === 'whatsapp'" name="whatsapp" />{{ main.kind === 'whatsapp' ? w('ask') : main.text }}</a>
    </div>
</template>

<style>
.sxk {
    display: grid;
    grid-template-columns: 1fr 1fr 0.8fr auto;
    align-items: stretch;
    border-radius: var(--r);
    background: var(--paper);
    box-shadow: 0 18px 50px -20px rgb(0 0 0 / 0.38);
}
.sxk.hall {
    grid-template-columns: 1fr 1fr auto;
}
.sxk label {
    display: grid;
    gap: 2px;
    padding: 18px 26px;
    border-right: 1px solid var(--line);
    font-size: 14.5px;
    line-height: 1.4;
    color: var(--muted);
}
.sxk input {
    width: 100%;
    min-height: 34px;
    padding: 0;
    border: 0;
    outline-offset: 6px;
    background: none;
    font: 600 18px/1.4 var(--body);
    color: var(--ink);
}
.sxk .sx-btn {
    margin: 14px;
    padding-inline: 30px;
}
@media (max-width: 899px) {
    .sxk,
    .sxk.hall {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .sxk label {
        min-width: 0;
        padding: 13px 14px;
        border-bottom: 1px solid var(--line);
    }
    .sxk input {
        min-width: 0;
        font-size: 16px;
    }
    .sxk .sx-btn {
        grid-column: 1 / -1;
    }
}
</style>
