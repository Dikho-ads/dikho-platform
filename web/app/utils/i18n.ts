const DATE_LOCALES: Record<string, string> = { en: 'en-IN', hi: 'hi-IN-u-nu-latn', mr: 'mr-IN-u-nu-latn' };

export function currentLocale(): string {
    return (tryUseNuxtApp()?.$i18n?.locale?.value as string | undefined) ?? 'en';
}

/** Translate outside components (utils, composables, stores). */
export function tr(key: string, params?: Record<string, unknown>): string {
    const i18n = tryUseNuxtApp()?.$i18n;
    return i18n ? (i18n.t(key, params ?? {}) as string) : key;
}

/** Intl locale for dates and numbers; Hindi and Marathi keep Latin digits. */
export function dateLocale(): string {
    return DATE_LOCALES[currentLocale()] ?? 'en-IN';
}
