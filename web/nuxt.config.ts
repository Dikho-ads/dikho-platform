import tailwindcss from '@tailwindcss/vite';

// Dikho web: server-rendered Vue that talks to the Laravel JSON API (see docs/work/real-platform-build/API.md).
export default defineNuxtConfig({
    compatibilityDate: '2026-11-01',
    devtools: { enabled: false },
    modules: ['@pinia/nuxt', '@nuxtjs/i18n'],
    i18n: {
        strategy: 'no_prefix',
        defaultLocale: 'en',
        langDir: 'locales',
        locales: (
            [
                ['en', 'en-IN', 'English'],
                ['hi', 'hi-IN', 'हिन्दी'],
                ['mr', 'mr-IN', 'मराठी'],
            ] as const
        ).map(([code, language, name]) => ({
            code,
            language,
            name,
            files: ['common', 'auth', 'public', 'setup', 'home', 'calendar', 'create', 'customers', 'studio', 'plan', 'messaging', 'settings', 'website', 'reviews', 'posts'].map(
                (area) => `${code}/${area}.json`,
            ),
        })),
        detectBrowserLanguage: { useCookie: true, cookieKey: 'dikho_lang', cookieCrossOrigin: false, redirectOn: 'root', fallbackLocale: 'en' },
    },
    css: ['~/assets/css/app.css'],
    vite: { plugins: [tailwindcss()] },
    hooks: {
        // /signup reuses the login page so switching between them keeps the screen mounted.
        'pages:extend'(pages) {
            const login = pages.find((page) => page.path === '/login');
            if (login) {
                pages.push({ ...login, name: 'signup', path: '/signup' });
            }
        },
    },
    runtimeConfig: {
        // Laravel API, called only from the Nuxt server (browser calls go through /api/*, which adds the
        // token from the httpOnly cookie). Override with NUXT_API_BASE.
        apiBase: 'http://127.0.0.1:8100/api/v1',
        // IndexNow key, served at /indexnow-key.txt (same value as INDEXNOW_KEY in the Laravel API). Set NUXT_INDEXNOW_KEY.
        indexnowKey: '',
        public: {
            // Google Maps Embed API key for the map on business websites (free; limit it to your domain). Works without one too.
            // Set NUXT_PUBLIC_GOOGLE_MAPS_KEY.
            googleMapsKey: '',
            // Map pictures for choosing the shop's location in the Website editor. OpenStreetMap's own are free for light use
            // (https://operations.osmfoundation.org/policies/tiles/); as Dikho grows, set the address of a map company
            // here with NUXT_PUBLIC_MAP_TILES.
            mapTiles: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        },
    },
    app: {
        head: {
            htmlAttrs: { lang: 'en' },
            title: 'Dikho',
            titleTemplate: '%s · Dikho',
            meta: [
                { name: 'viewport', content: 'width=device-width, initial-scale=1, viewport-fit=cover' },
                { name: 'theme-color', content: '#0D1129' },
                { name: 'description', content: 'Plan the month, make posts and reels in your language, and run WhatsApp and Meta from one place.' },
            ],
            link: [
                { rel: 'icon', type: 'image/png', href: '/images/logo_with_blue_Background.png' },
                { rel: 'apple-touch-icon', href: '/images/logo_with_blue_Background.png' },
                { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
                { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
                {
                    rel: 'stylesheet',
                    href: 'https://fonts.googleapis.com/css2?family=Anek+Devanagari:wdth,wght@75..125,400..800&family=Anek+Latin:wdth,wght@75..125,400..800&family=Geist+Mono:wght@400..600&family=Geist:wght@300..700&display=swap',
                },
            ],
        },
    },
});
