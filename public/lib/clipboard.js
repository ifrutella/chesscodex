// Copies `text`; throws when the browser allows neither way.
export async function copyToClipboard(text) {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        // No clipboard API (not HTTPS) or denied (an embedded browser, a page
        // without focus): the old way.
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.cssText = 'position:fixed;opacity:0;pointer-events:none;';
        document.body.appendChild(ta);
        ta.select();
        const ok = document.execCommand('copy');
        ta.remove();
        if (!ok) throw new Error('copy failed');
    }
}
