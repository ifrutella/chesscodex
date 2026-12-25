import { showToast } from './toast.js';

// Suggest-form anchor — when the Overview's "suggest one yourself" link is
// clicked (href="#suggest-form-details"), the targeted <details> needs to be
// programmatically opened, since browsers don't auto-open closed details
// even when the URL hash matches their id.
export function openSuggestForm() {
    function openTargetedDetails() {
        if (location.hash !== '#suggest-form-details') return;
        const el = document.getElementById('suggest-form-details');
        if (!el) return;
        el.open = true;
        // Slight delay lets the browser finish its own anchor scroll first.
        setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
    }
    window.addEventListener('hashchange', openTargetedDetails);
    if (location.hash === '#suggest-form-details') openTargetedDetails();
}

// Suggest form — a description or a problem report (the "kind" radios switch
// the hints, the label and the minimum length). AJAX submit so we can show
// inline status instead of dumping JSON onto the page.
export function suggestForm() {
    const form = document.getElementById('suggest-form');
    if (!form) return;
    const status = form.querySelector('.suggest-status');
    const button = form.querySelector('button[type="submit"]');
    const text = form.querySelector('textarea[name="markdown"]');
    const syncKind = () => {
        const checked = form.querySelector('input[name="kind"]:checked');
        const kind = checked ? checked.value : 'description';
        form.querySelectorAll('[data-kind-hint]').forEach((el) => { el.hidden = el.dataset.kindHint !== kind; });
        text.minLength = kind === 'report' ? 10 : 30;
        text.placeholder = kind === 'report' ? text.dataset.placeholderReport : text.dataset.placeholderDescription;
    };
    form.querySelectorAll('input[name="kind"]').forEach((r) => r.addEventListener('change', syncKind));
    syncKind();
    // Cloudflare Turnstile (only when the page has its box): the script loads
    // the first time the form is opened, not on every opening page.
    const box = form.querySelector('.suggest-turnstile');
    const panel = form.closest('details');
    let widgetId = null;
    const loadTurnstile = () => {
        if (!box || !panel.open || box.dataset.loaded) return;
        box.dataset.loaded = '1';
        const s = document.createElement('script');
        s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        s.onload = () => {
            widgetId = window.turnstile.render(box, {
                sitekey: box.dataset.sitekey,
                theme: document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light',
                size: 'flexible',
            });
        };
        document.head.appendChild(s);
    };
    if (panel) {
        panel.addEventListener('toggle', loadTurnstile);
        loadTurnstile();
    }
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        status.textContent = 'Sending…';
        status.dataset.state = 'sending';
        button.disabled = true;
        try {
            const fd = new FormData(form);
            const res = await fetch(form.action, { method: 'POST', body: fd });
            const data = await res.json();
            if (res.ok && data.ok) {
                const wasReport = new FormData(form).get('kind') === 'report';
                form.reset();
                syncKind();
                status.textContent = wasReport ? 'Thanks! Your report will be read.' : 'Thanks! Your suggestion will be reviewed.';
                status.dataset.state = 'ok';
                // Collapse the form so the page doesn't look "open" forever;
                // the thanks goes into a toast, since the status line folds away with it.
                const details = form.closest('details');
                if (details) details.open = false;
                showToast(status.textContent);
            } else {
                status.textContent = (data && data.error) || 'Something went wrong.';
                status.dataset.state = 'error';
            }
        } catch {
            status.textContent = 'Network error. Please try again.';
            status.dataset.state = 'error';
        } finally {
            button.disabled = false;
            // A token is good for one send: a fresh check for the next one.
            if (widgetId !== null) window.turnstile.reset(widgetId);
        }
    });
}
