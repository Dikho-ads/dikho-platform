<script setup lang="ts">
// What the business does, each with a picture, so it can be understood without reading. `look` is the shape:
// rows (picture beside the words) or tiles (picture above them). Colours come from the template (--sa-1, --sa-2, --sk-price).
defineProps<{ items: { name: string; detail: string | null; price: string | null }[]; arts: string[]; look?: 'rows' | 'tiles' }>();

/** "₹549" stands at the end of the row; "from ₹1,500 / month" goes under the words. */
const isShort = (price: string) => price.length <= 11;
</script>

<template>
    <ul class="sv" :class="`sv--${look ?? 'rows'}`">
        <li v-for="(row, i) in items" :key="row.name">
            <span class="sv__pic"><SiteArt :art="arts[i]!" :name="row.name" /></span>
            <div class="sv__txt">
                <h3>{{ row.name }}</h3>
                <p v-if="row.detail">{{ row.detail }}</p>
                <b v-if="row.price && !isShort(row.price)" class="sv__price">{{ row.price }}</b>
            </div>
            <b v-if="row.price && isShort(row.price)" class="sv__price">{{ row.price }}</b>
        </li>
    </ul>
</template>

<style>
.sv.sv {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 28px 56px;
}
.sv li {
    display: flex;
    align-items: center;
    gap: 20px;
    min-width: 0;
    margin: 0;
}
.sv .sv__pic {
    flex: none;
    width: 104px;
    height: 104px;
    border-radius: var(--sv-radius, 22px);
    overflow: hidden;
    background: var(--sa-1);
}
.sv li:nth-child(4n + 2) .sv__pic,
.sv li:nth-child(4n + 3) .sv__pic {
    background: var(--sa-2);
}
.sv__txt {
    min-width: 0;
}
.sv.sv h3 {
    margin: 0;
    overflow-wrap: anywhere;
    font-family: var(--sk-head, inherit);
    font-size: 19px;
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: 0;
    text-transform: none;
}
.sv.sv p {
    margin: 4px 0 0;
    font-size: 15px;
    line-height: 1.4;
    opacity: var(--sk-soft, 0.82);
}
.sv .sv__price {
    margin-left: auto;
    font-family: var(--sk-head, inherit);
    font-size: 19px;
    font-weight: 700;
    line-height: 1.2;
    color: var(--sk-price, inherit);
    text-align: right;
}
.sv .sv__txt .sv__price {
    display: block;
    margin: 6px 0 0;
    font-size: 17px;
    text-align: left;
}
.sv.sv--tiles {
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 32px 20px;
}
.sv--tiles li {
    flex-direction: column;
    align-items: stretch;
    gap: 0;
}
.sv--tiles .sv__pic {
    width: 100%;
    height: auto;
    aspect-ratio: 1.15;
    margin-bottom: 14px;
}
.sv--tiles .sv__price {
    margin: 8px 0 0;
    text-align: left;
}
@media (max-width: 1023px) {
    .sv.sv--rows {
        grid-template-columns: minmax(0, 1fr);
        gap: 24px;
    }
}
@media (max-width: 760px) {
    .sv.sv {
        grid-template-columns: minmax(0, 1fr);
        gap: 18px;
    }
    .sv li {
        gap: 16px;
    }
    .sv .sv__pic {
        width: 78px;
        height: 78px;
        border-radius: var(--sv-radius-s, 18px);
    }
    .sv.sv--tiles {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 12px;
    }
    .sv--tiles .sv__pic {
        width: 100%;
        height: auto;
        margin-bottom: 10px;
    }
    .sv--tiles.sv--tiles h3 {
        font-size: 17px;
    }
    .sv.sv--tiles p {
        font-size: 14px;
    }
}
</style>
