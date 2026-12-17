import { baseFixture } from './base';

export default baseFixture({
    slug: 'sai-mobile-point',
    name: 'Sai Mobile Point',
    template: 'circuit',
    type: { key: 'mobile_shop', label: 'Mobile shop & repair centre', group: 'electronics', group_label: 'Mobile & electronics', schema: 'MobilePhoneStore' },
    tagline: 'New phones, genuine accessories and same-day repairs.',
    about: 'Authorised retailer for the major brands since 2011, with an in-house repair bench. Most screen and battery jobs are done while you wait.',
    services: [
        { name: 'Screen replacement', detail: 'Most models, 1–2 hours', price: 'from ₹1,499' },
        { name: 'Battery replacement', detail: 'With health test', price: 'from ₹899' },
        { name: 'Charging port', detail: 'Cleaning or replacement', price: 'from ₹499' },
        { name: 'Water damage', detail: 'Diagnosis', price: 'Free check' },
        { name: 'Software & data', detail: 'Flashing, backup, transfer', price: 'from ₹299' },
    ],
    brands: ['Samsung', 'Apple', 'Vivo', 'Oppo', 'Xiaomi', 'Realme', 'OnePlus'],
    products: [
        { id: 1, name: 'Samsung Galaxy A35 5G · 8/128', description: null, price: '₹30,999', mrp: null, offer: 'EMI', image_url: null, category: 'Phones' },
        { id: 2, name: 'Vivo Y28s 5G · 6/128', description: null, price: '₹13,999', mrp: null, offer: null, image_url: null, category: 'Phones' },
        { id: 3, name: 'Redmi Note 13 · 8/256', description: null, price: '₹19,999', mrp: null, offer: 'EMI', image_url: null, category: 'Phones' },
        { id: 4, name: 'iPhone 15 · 128 GB', description: null, price: '₹69,900', mrp: null, offer: 'Exchange', image_url: null, category: 'Phones' },
        { id: 5, name: '20W USB-C fast charger', description: null, price: '₹1,099', mrp: null, offer: null, image_url: null, category: 'Accessories' },
        { id: 6, name: 'Tempered glass, fitted free', description: null, price: '₹199', mrp: null, offer: null, image_url: null, category: 'Accessories' },
        { id: 7, name: 'Wireless earbuds, ANC', description: null, price: '₹2,499', mrp: null, offer: null, image_url: null, category: 'Audio' },
        { id: 8, name: '10,000 mAh power bank', description: null, price: '₹1,399', mrp: null, offer: null, image_url: null, category: 'Accessories' },
    ],
    steps: [
        { title: 'Free check', text: 'Walk in or WhatsApp a photo. We diagnose the problem at the counter, at no cost.' },
        { title: 'Fixed quote', text: 'You get a written price and time before any work starts. No surprises at billing.' },
        { title: 'Repair', text: 'Most screen and battery jobs are done in 1–2 hours while you wait.' },
        { title: 'Warranty', text: '90 days on the replaced part, with a GST bill.' },
    ],
    reviews: [
        { name: 'Ketan Bhamare', rating: 5, text: 'Screen replaced in about an hour, and they showed me the old part. Fair price and a proper bill.', when: '1 week ago', source: 'Google' },
        { name: 'Ashwini Wagh', rating: 5, text: 'Bought my phone on EMI. They explained everything clearly and set up the phone with my data.', when: '3 weeks ago', source: 'Google' },
        { name: 'Faizan Shaikh', rating: 4, text: 'Good service, but the repair took a day longer than promised because the part was out of stock.', when: '1 month ago', source: 'Google' },
    ],
    faqs: [
        { q: 'Do you use original parts?', a: 'We offer original and high-grade compatible parts. The price list shows both before we start.' },
        { q: 'Is my data safe during a repair?', a: 'Repairs are done at the counter where possible. We never need your password for hardware jobs.' },
        { q: 'Do you buy old phones?', a: 'Yes, for exchange against a new phone. Bring the phone and its bill if you have it.' },
        { q: 'Is there a warranty on repairs?', a: '90 days on replaced parts, as long as there’s no physical or water damage after the repair.' },
    ],
});
