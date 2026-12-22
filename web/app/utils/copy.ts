// Copies text to the clipboard. The Clipboard API only works on secure pages (https or localhost); on a LAN address
// like http://192.168.x.x it is missing or refused, so this falls back to a hidden text box and the browser's copy
// command. Returns false only when both fail.
export async function copyText(text: string): Promise<boolean> {
    if (!import.meta.client || !text) return false;
    try {
        if (window.isSecureContext && navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch {
        // fall through to the old way
    }
    const box = document.createElement('textarea');
    box.value = text;
    box.setAttribute('readonly', '');
    box.style.cssText = 'position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;pointer-events:none';
    const active = document.activeElement as HTMLElement | null;
    document.body.appendChild(box);
    box.select();
    box.setSelectionRange(0, text.length);
    let ok = false;
    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }
    box.remove();
    active?.focus?.();
    return ok;
}
