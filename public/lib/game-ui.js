// Shared by the games pages: their results in localStorage, the day's summary
// and its "Copy result" button.
import { resultText, signed } from './games.js';

export const store = {
    get(key) { try { return JSON.parse(localStorage.getItem(key)) || {}; } catch { return {}; } },
    set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* private mode */ } },
};

// Copies `text`, then says "Copied" (or "Copy failed") in `status`, a role="status"
// element next to the button, for two seconds. The button is never disabled:
// copying again is harmless, and a failed copy can be retried.
let lastMessage = '';
const timers = new WeakMap();
export async function copyText(button, status, text) {
    let message;
    try {
        await navigator.clipboard.writeText(text);
        message = 'Copied';
    } catch {
        message = 'Copy failed';
    }
    // VoiceOver skips a message equal to the previous one; a no-break space makes it differ.
    if (message === lastMessage) message += ' ';
    lastMessage = message;
    clearTimeout(timers.get(button));
    status.textContent = '';
    requestAnimationFrame(() => { status.textContent = message; });
    timers.set(button, setTimeout(() => { status.textContent = ''; }, 2000));
}

// After "Next": on a phone the answer scrolled the view down to that button, so the next
// question would start out of sight. Brings `top` (the line above the board, or the board)
// back into view when it is out of it, and moves the focus to `focus` (tabindex="-1"),
// which the hidden button would otherwise drop to the page.
export function backToTop(top, focus = top) {
    focus.focus({ preventScroll: true });
    top.scrollIntoView({ block: 'nearest' });
}

// The day's summary: total, one row per question, the all-time numbers and the copy button.
// `saved` maps day → [{ points }, …] for every day played.
export function renderSummary(root, { title, day, url, rows, saved, perDay }) {
    const points = rows.map((r) => r.points);
    const total = points.reduce((a, b) => a + b, 0);
    const days = Object.values(saved).filter((d) => d.length === perDay);
    const totals = days.map((d) => d.reduce((a, r) => a + r.points, 0));
    root.querySelector('[data-summary="total"]').textContent = signed(total);
    const list = root.querySelector('[data-summary="rows"]');
    list.replaceChildren(...rows.map((r) => Object.assign(document.createElement('li'), { textContent: r.text })));
    root.querySelector('[data-summary="alltime"]').textContent = days.length > 1
        ? `${days.length} days played, ${totals.reduce((a, b) => a + b, 0)} points in all, best day ${Math.max(...totals)}.`
        : 'That was your first full day.';
    const button = root.querySelector('[data-summary="copy"]');
    const status = root.querySelector('[data-summary="copied"]');
    const text = resultText(title, day, points, url);
    // Phones and tablets open their share sheet; elsewhere the button copies.
    if (navigator.share && matchMedia('(pointer: coarse)').matches) {
        button.textContent = 'Share result';
        button.onclick = () => navigator.share({ text }).catch(() => { /* sheet closed */ });
    } else {
        button.onclick = () => copyText(button, status, text);
    }
    root.hidden = false;
}
