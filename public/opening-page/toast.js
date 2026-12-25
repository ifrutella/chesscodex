// A short message at the edge of the screen for two seconds: showToast('PGN copied'),
// showToast('Copy failed', 'error').
export function showToast(message, variant) {
    const r = document.getElementById('toast-region');
    if (!r) return;
    const el = document.createElement('div');
    el.className = 'toast' + (variant ? ' toast-' + variant : '');
    el.setAttribute('role', variant === 'error' ? 'alert' : 'status');
    el.textContent = message;
    r.appendChild(el);
    // Trigger CSS transition by deferring the "in" class one frame.
    requestAnimationFrame(() => el.classList.add('is-in'));
    setTimeout(() => {
        el.classList.remove('is-in');
        el.addEventListener('transitionend', () => el.remove(), { once: true });
        // Safety: if transitionend never fires, force-remove after 600 ms.
        setTimeout(() => el.remove(), 600);
    }, 2200);
}
