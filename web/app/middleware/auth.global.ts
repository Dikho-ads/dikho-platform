// Who can open what: marketing pages, the blog and business websites are open; /login and /signup are for signed-out
// people; /setup needs an account; /app/** needs an account whose shop has finished setup; /admin/** needs an account
// (the page itself checks the admin flag).
const PUBLIC = ['/', '/pricing', '/terms', '/privacy'];
const GUEST = ['/login', '/signup'];

export default defineNuxtRouteMiddleware(async (to) => {
    // Business websites (/business/{slug}, its feedback page) are for the public; no account lookup.
    if (to.path.startsWith('/business/') || to.path.startsWith('/preview/')) return;

    const auth = useAuth();
    await auth.load();

    if (PUBLIC.includes(to.path) || to.path === '/blog' || to.path.startsWith('/blog/')) return;

    if (GUEST.includes(to.path)) {
        if (!auth.signedIn) return;
        if (typeof to.query.next === 'string' && to.query.next.startsWith('/admin')) return navigateTo(to.query.next);
        if (!auth.setupDone) return navigateTo('/setup');
        const next = typeof to.query.next === 'string' && to.query.next.startsWith('/app') ? to.query.next : '/app';
        return navigateTo(next);
    }

    if (!auth.signedIn) return navigateTo({ path: '/login', query: { next: to.fullPath } });

    if (to.path === '/setup' || to.path.startsWith('/admin')) return;

    if (to.path.startsWith('/app') && !auth.setupDone) return navigateTo('/setup');
});
