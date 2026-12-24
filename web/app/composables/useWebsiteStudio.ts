// The Website module's shared state: which step is open, what each step reports for the menu (done, not saved, a line of text),
// and the look an owner is trying out before saving it, which the preview shows at once.
import type { SiteCustom } from '~/utils/site-sections';

export interface StepState {
    done: boolean;
    dirty: boolean;
    sub: string;
}
export interface WebsiteStudio {
    state: Record<string, StepState>;
    /** changes to the look that are not saved yet, per step */
    drafts: Record<string, Partial<SiteCustom>>;
    /** the section of the website the owner is working on; the preview scrolls to it */
    show: Ref<string | null>;
    /** opens a step, or the menu */
    go: (key: string | null) => void;
    /** opens the big preview */
    see: () => void;
}
const STUDIO: InjectionKey<WebsiteStudio> = Symbol('website-studio');
const STEP: InjectionKey<string> = Symbol('website-step');

export function provideWebsiteStudio(go: WebsiteStudio['go'], see: WebsiteStudio['see']): WebsiteStudio {
    const studio: WebsiteStudio = { state: reactive({}), drafts: reactive({}), show: ref(null), go, see };
    provide(STUDIO, studio);
    return studio;
}
export const useWebsiteStudio = () => inject(STUDIO)!;
export const provideWebsiteStep = (key: string) => provide(STEP, key);
export const useWebsiteStep = () => inject(STEP, '');

/** Keeps the preview in step with a form that changes the look. */
export function useLookDraft(key: string, look: () => Partial<SiteCustom>) {
    const { drafts } = useWebsiteStudio();
    watch(() => JSON.stringify(look()), () => (drafts[key] = look()), { immediate: import.meta.client });
}
