import { defineStore } from 'pinia';

// The signed-in account as the API's AccountSummary returns it (GET /me): user, shop, package,
// credits, wallet and nav counts. Any API response that carries `account` refreshes it via set().
export type Account = {
    user: { id: number; name: string; first_name: string; initials: string; email: string; phone: string | null; role: string | null; role_label: string | null; is_admin?: boolean };
    shop: any | null;
    package: { id: string; name: string; price_paise: number; credits: number } | null;
    credits: { left: number; used: number; total: number; percent_left: number; resets_on: string } | null;
    wallet_paise: number;
    counts: { auto_pending: number; workflows_active: number; campaigns_live: number; notifications_unread: number } | null;
    /** The account's role in the current business and what it may change (see App\\Models\\ShopRole). */
    role: 'owner' | 'manager' | 'staff' | null;
    abilities: Ability[];
    /** Free plan: view-only, with 7 free posts per account. free_taken: another owned business already uses Free. */
    plan: { is_free: boolean; free_posts: { total: number; left: number } | null; free_taken: boolean } | null;
    /** How many businesses this account can open. */
    businesses: number;
};

export type Ability = 'customers' | 'posts' | 'messages' | 'website' | 'business' | 'team' | 'billing';

export type Business = {
    id: number;
    name: string;
    initials: string;
    place: string | null;
    logo_url: string | null;
    package: { id: string; name: string; is_free: boolean } | null;
    role: string | null;
    role_label: string | null;
    setup_complete: boolean;
    current: boolean;
};

export const useAuth = defineStore('auth', {
    state: () => ({ account: null as Account | null, loaded: false }),

    getters: {
        signedIn: (s) => !!s.account,
        user: (s) => s.account?.user ?? null,
        shop: (s) => s.account?.shop ?? null,
        setupDone: (s) => !!s.account?.shop?.setup_complete,
        isFree: (s) => !!s.account?.plan?.is_free,
        freePostsLeft: (s) => s.account?.plan?.free_posts?.left ?? 0,
        /** Whether the account's role in this business may change things of this kind. */
        can: (s) => (ability: Ability) => !!s.account?.abilities?.includes(ability),
    },

    actions: {
        set(account: Account | null | undefined) {
            if (account) this.account = account;
        },
        clear() {
            this.account = null;
        },
        async load(force = false) {
            if (this.loaded && !force) return this.account;
            try {
                this.account = await useApi()<Account>('me');
            } catch {
                this.account = null;
            }
            this.loaded = true;
            return this.account;
        },
        async requestCode(payload: { email?: string; phone?: string; purpose: 'login' | 'signup'; name?: string }) {
            return useApi()<{ sent: boolean; channel: 'email' | 'phone'; email?: string; phone?: string; expires_in: number; debug_code?: string }>('auth/request-code', {
                method: 'POST',
                body: payload,
            });
        },
        async verify(payload: { email?: string; phone?: string; code: string; purpose: 'login' | 'signup'; name?: string }) {
            const res = await useApi()<{ account: Account }>('auth/verify', { method: 'POST', body: payload });
            this.account = res.account;
            this.loaded = true;
            return res.account;
        },
        /**
         * Opens another business. Every screen's data belongs to one business, so the app reloads
         * fully rather than risk showing the previous business's cached data. It opens on Today, or on
         * `stayOn` (e.g. the settings tab the switch was made from).
         */
        async switchBusiness(id: number, stayOn = '/app') {
            const res = await useApi()<{ account: Account }>(`businesses/${id}/switch`, { method: 'POST' });
            this.account = res.account;
            await reloadNuxtApp({ path: res.account.shop?.setup_complete ? stayOn : '/setup', force: true });
        },
        async addBusiness(name: string) {
            const res = await useApi()<{ account: Account }>('businesses', { method: 'POST', body: { name } });
            this.account = res.account;
            await reloadNuxtApp({ path: '/setup', force: true });
        },
        async logout() {
            await useApi()('auth/logout', { method: 'POST' }).catch(() => null);
            this.account = null;
            await navigateTo('/login');
        },
    },
});
