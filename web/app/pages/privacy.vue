<script setup lang="ts">
const { t } = useI18n();
useHead(() => ({ title: t('common.legal.privacy') }));
</script>

<template>
    <LegalPage
        :title="t('common.legal.privacy')"
        :updated="LEGAL_UPDATED"
        summary="We collect only what we need to run Dikho for your shop. We do not sell your data or your customers' data, and we do not use advertising trackers."
    >
        <h2>1. Scope</h2>
        <p>This Privacy Policy explains how Dikho ("we", "us") collects, uses and protects personal data when you use the Dikho website and application (the "Service"). It is written with reference to the Digital Personal Data Protection Act, 2023 and the Information Technology Act, 2000.</p>

        <h2>2. Data we collect</h2>
        <ul>
            <li><b>Account details:</b> your name, email address and WhatsApp number.</li>
            <li><b>Shop details:</b> shop name, category, address and area, languages, opening days, brand colours, tagline and photos you add.</li>
            <li><b>Customer data you add:</b> names, phone numbers, visit history and notes for the customers of your shop.</li>
            <li><b>Content and activity:</b> posts, messages, campaigns and plans you create, and results such as views, chats and calls.</li>
            <li><b>Billing records:</b> plan, credits, wallet transactions and payment references. Card and bank details are handled by our payment partner and are not stored by us.</li>
            <li><b>Technical data:</b> IP address, browser type and request logs, used for security and to keep the Service running.</li>
        </ul>

        <h2>3. How we use it</h2>
        <ul>
            <li>to create and secure your account, including sending one-time sign-in codes;</li>
            <li>to provide the Service, such as preparing content in your shop's name and language and sending messages you approve;</li>
            <li>to process payments and keep records required by law;</li>
            <li>to send service notices, such as reminders and changes to our terms;</li>
            <li>to prevent misuse and to maintain and improve the Service.</li>
        </ul>
        <p>We do not sell personal data, and we do not use it for third-party advertising.</p>

        <h2>4. Your customers' data</h2>
        <p>When you add your customers' details, you decide why and how they are used, and we process them on your behalf only to provide the Service. You are responsible for informing your customers and obtaining any consent required before contacting them.</p>

        <h2>5. Sharing</h2>
        <p>We share personal data only with:</p>
        <ul>
            <li>service providers who host our systems, deliver email and process payments, under obligations of confidentiality;</li>
            <li>platforms you connect or publish to, such as WhatsApp, Instagram, Facebook and Google, to the extent needed to carry out your instructions;</li>
            <li>authorities, where required by law or to protect rights, safety and security.</li>
        </ul>

        <h2>6. Cookies</h2>
        <p>We use a single essential cookie to keep you signed in. It cannot be read by scripts on the page and is removed when you sign out. We do not use advertising or cross-site tracking cookies.</p>

        <h2>7. Storage and security</h2>
        <p>Data is stored on secured servers with access limited to people who need it to run the Service. Sign-in codes are stored only in hashed form and expire within minutes. No system is completely secure, but we take reasonable measures to protect your data and will notify you and the relevant authority of a personal data breach as required by law.</p>

        <h2>8. Retention</h2>
        <p>We keep personal data for as long as your account is active. When you close your account, we delete or anonymise it within a reasonable period, except records we must keep by law, such as billing and tax records.</p>

        <h2>9. Your rights</h2>
        <p>You may ask to access, correct or erase your personal data, withdraw consent, or nominate another person to exercise these rights on your behalf. Most account and shop details can be updated directly in Settings. For anything else, write to us at the address below.</p>

        <h2>10. Children</h2>
        <p>The Service is meant for businesses and is not directed at anyone under 18. We do not knowingly collect personal data from children.</p>

        <h2>11. Changes to this policy</h2>
        <p>We may update this policy from time to time. If a change is material, we will notify you by email or in the app before it takes effect.</p>

        <h2>12. Contact and grievances</h2>
        <p>For privacy questions, requests or complaints, contact our Grievance Officer at <a :href="`mailto:${LEGAL_EMAIL}`">{{ LEGAL_EMAIL }}</a>. We aim to respond within 30 days. Please also read our <NuxtLink to="/terms">Terms of Service</NuxtLink>.</p>
    </LegalPage>
</template>
