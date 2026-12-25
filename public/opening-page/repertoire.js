import { store } from '../lib/store.js';
import { showToast } from './toast.js';

// "My repertoire: + White / + Black" on opening pages: saves the line to
// localStorage ("codex-repertoire": { white: [line], black: [line] }) for the
// side you play; /repertoire lists, drills and downloads them.
export function repertoireButtons() {
    const box = document.querySelector('.repertoire-toggle');
    if (!box) return;
    const KEY = 'codex-repertoire';
    const read = () => store.get(KEY);
    const { slug, name, eco, pgn } = box.dataset;
    box.querySelectorAll('[data-repertoire-side]').forEach((btn) => {
        const side = btn.dataset.repertoireSide;
        const sideName = side === 'white' ? 'White' : 'Black';
        const has = () => (read()[side] || []).some((l) => l.slug === slug);
        const label = () => {
            btn.textContent = (has() ? '✓ ' : '+ ') + sideName;
            btn.setAttribute('aria-pressed', has() ? 'true' : 'false');
        };
        label();
        btn.addEventListener('click', () => {
            const rep = read();
            const list = rep[side] || [];
            rep[side] = has() ? list.filter((l) => l.slug !== slug) : list.concat([{ slug, name, eco, pgn }]);
            if (store.set(KEY, rep)) {
                showToast((has() ? 'Added to your ' : 'Removed from your ') + sideName + ' repertoire');
            } else {
                showToast('Your browser blocked local storage', 'error');
            }
            label();
        });
    });
}
