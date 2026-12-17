<script setup lang="ts">
const { t } = useI18n();
useHead(() => ({ title: t('common.legal.terms') }));
</script>

<template>
    <LegalPage
        :title="t('common.legal.terms')"
        :updated="LEGAL_UPDATED"
        summary="These terms govern your use of Dikho. By creating an account or signing in, you agree to them. Please read them carefully."
    >
        <h2>1. About these terms</h2>
        <p>These Terms of Service ("Terms") form an agreement between you and Dikho ("Dikho", "we", "us") for the use of the Dikho website, web application and related services (together, the "Service"). If you use the Service on behalf of a shop or business, you confirm that you are authorised to accept these Terms for it.</p>

        <h2>2. Eligibility</h2>
        <p>You must be at least 18 years old and capable of entering into a binding contract under Indian law. The Service is intended for business use by shop owners and their staff.</p>

        <h2>3. Your account</h2>
        <ul>
            <li>You sign in with a one-time code sent to your email address. Keep access to that email account secure.</li>
            <li>The information you provide, including your name, email address, WhatsApp number and shop details, must be accurate and kept up to date.</li>
            <li>You are responsible for all activity under your account and for anyone you allow to use it.</li>
            <li>Tell us promptly if you believe your account has been accessed without permission.</li>
        </ul>

        <h2>4. The Service</h2>
        <p>Dikho helps you plan, create and publish marketing content for your shop, send messages to your customers, run advertising and view results. Features may be added, changed or withdrawn over time. Some features depend on third-party platforms such as WhatsApp, Instagram, Facebook and Google, and are subject to their availability and terms.</p>

        <h2>5. Plans, credits and wallet</h2>
        <ul>
            <li>Paid plans are billed monthly at the price shown on the <NuxtLink to="/pricing">Pricing</NuxtLink> page at the time of purchase, inclusive of applicable taxes unless stated otherwise.</li>
            <li>Each plan includes a monthly allowance of credits used to create content. Unused plan credits do not carry over to the next month.</li>
            <li>Credits have no cash value and cannot be transferred, exchanged or withdrawn.</li>
            <li>The prepaid wallet is used to pay for advertising and message delivery at cost. Wallet amounts are spent only on your instruction.</li>
            <li>Except where required by law, payments, credits and wallet top-ups are non-refundable.</li>
            <li>We may change prices with at least 30 days' notice. Changes apply from your next billing period.</li>
        </ul>

        <h2>6. Your content</h2>
        <p>You keep ownership of the content you provide or create with the Service, including text, photographs, logos and customer information ("Your Content"). You grant us a limited, non-exclusive licence to host, process, adapt and publish Your Content only as needed to operate the Service for you.</p>
        <p>You confirm that you hold all rights needed for Your Content and that it does not infringe anyone else's rights. Content suggested by the Service is provided as a draft; please review offers, prices and claims before publishing.</p>

        <h2>7. Messaging your customers</h2>
        <p>You are responsible for having your customers' consent before contacting them through WhatsApp, SMS or other channels, and for complying with applicable law, including telecom regulations on commercial communication and the policies of each messaging platform. Honour every request to stop receiving messages.</p>

        <h2>8. Acceptable use</h2>
        <p>You agree not to use the Service to:</p>
        <ul>
            <li>publish false, misleading, defamatory, obscene or unlawful content;</li>
            <li>send spam or unsolicited bulk messages;</li>
            <li>promote goods or services that are prohibited or restricted by law;</li>
            <li>infringe intellectual property, privacy or other rights of any person;</li>
            <li>interfere with, disrupt or attempt to gain unauthorised access to the Service or its systems.</li>
        </ul>

        <h2>9. Third-party platforms</h2>
        <p>When you connect or publish to third-party platforms, your use of those platforms is governed by their own terms and policies. We are not responsible for their actions, availability, or decisions such as rejecting an advertisement or restricting an account.</p>

        <h2>10. Suspension and termination</h2>
        <p>You may stop using the Service and close your account at any time. We may suspend or terminate access if you breach these Terms, if required by law, or to protect the Service or other users. Where reasonable, we will give notice first.</p>

        <h2>11. Disclaimers</h2>
        <p>The Service is provided on an "as is" and "as available" basis. We do not guarantee any particular number of views, enquiries, sales or other business results, or that the Service will be uninterrupted or error-free.</p>

        <h2>12. Limitation of liability</h2>
        <p>To the extent permitted by law, Dikho is not liable for any indirect, incidental or consequential loss, or for loss of profits, revenue or data. Our total liability for any claim relating to the Service is limited to the amount you paid us in the three months before the claim arose.</p>

        <h2>13. Changes to these terms</h2>
        <p>We may update these Terms from time to time. If a change is material, we will notify you by email or in the app before it takes effect. Continuing to use the Service after that date means you accept the updated Terms.</p>

        <h2>14. Governing law</h2>
        <p>These Terms are governed by the laws of India. Any dispute will be subject to the exclusive jurisdiction of the competent courts in India.</p>

        <h2>15. Contact</h2>
        <p>Questions about these Terms can be sent to <a :href="`mailto:${LEGAL_EMAIL}`">{{ LEGAL_EMAIL }}</a>. Our <NuxtLink to="/privacy">Privacy Policy</NuxtLink> explains how we handle personal data.</p>
    </LegalPage>
</template>
