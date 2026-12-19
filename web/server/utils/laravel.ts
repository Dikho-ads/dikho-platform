import type { H3Event } from 'h3';

export const TOKEN_COOKIE = 'dikho_token';
export const DEVICE_COOKIE = 'dikho_device';

/**
 * A random id for this browser, kept for two years. Laravel uses it (one-way hashed) so the
 * Free plan's 7 free posts are not claimed again from the same device with another account.
 */
function deviceId(event: H3Event): string {
    const current = getCookie(event, DEVICE_COOKIE);
    if (current && /^[0-9a-f-]{36}$/.test(current)) return current;
    const id = crypto.randomUUID();
    setCookie(event, DEVICE_COOKIE, id, { httpOnly: true, sameSite: 'lax', secure: !import.meta.dev, path: '/', maxAge: 60 * 60 * 24 * 730 });
    return id;
}

/** Calls the Laravel API from the Nuxt server, adding the bearer token from the httpOnly cookie. */
export function laravel(event: H3Event) {
    const config = useRuntimeConfig(event);
    const token = getCookie(event, TOKEN_COOKIE);

    return $fetch.create({
        baseURL: config.apiBase,
        // Nothing the app asks Laravel should hang the page: give up after a minute.
        timeout: 60000,
        headers: {
            Accept: 'application/json',
            'Accept-Language': getCookie(event, 'dikho_lang') || 'en',
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
            'X-Forwarded-For': getRequestIP(event, { xForwardedFor: true }) || '',
            'X-Device-Id': deviceId(event),
        },
    });
}

export function setToken(event: H3Event, token: string | null) {
    if (token) {
        setCookie(event, TOKEN_COOKIE, token, {
            httpOnly: true,
            sameSite: 'lax',
            secure: !import.meta.dev,
            path: '/',
            maxAge: 60 * 60 * 24 * 30,
        });
    } else {
        deleteCookie(event, TOKEN_COOKIE, { path: '/' });
    }
}

/** Passes Laravel's status and JSON body through unchanged, so pages see the real message. */
export async function relay<T>(event: H3Event, call: () => Promise<T>): Promise<T> {
    try {
        return await call();
    } catch (error: any) {
        const status = error?.response?.status ?? 502;
        if (status === 401) setToken(event, null);
        setResponseStatus(event, status);
        return (error?.data ?? { message: 'The server could not be reached. Try again in a moment.' }) as T;
    }
}
