// Recently viewed openings: the last few the visitor opened, kept in
// localStorage only. The homepage's "Pick up where you left off" reads the
// same list (public/home.js).
import { store } from '../lib/store.js';

const KEY = 'codex-recent';
const MAX = 8;

// Records this visit and fills the "Recently viewed" strip with the others.
export function recentOpenings() {
    const meta = document.querySelector('meta[name="codex-current-opening"]');
    if (!meta) return;
    const { slug, name, eco } = meta.dataset;
    const saved = store.get(KEY);
    const seen = (Array.isArray(saved) ? saved : []).filter((x) => x && x.slug && x.slug !== slug);
    store.set(KEY, [{ slug, name, eco, ts: Date.now() }, ...seen].slice(0, MAX));
    showStrip(seen.slice(0, 4));
}

function showStrip(items) {
    const strip = document.getElementById('recent-strip');
    if (!strip) return;
    const list = document.getElementById('recent-strip-list');
    if (items.length === 0) return;
    items.forEach((it) => {
        const li = document.createElement('li');
        const a  = document.createElement('a');
        a.href = '/openings/' + encodeURIComponent(it.slug);
        a.title = it.name + ' (' + it.eco + ')';
        const tag = document.createElement('span');
        tag.className = 'eco-tag';
        tag.textContent = it.eco || '?';
        a.appendChild(tag);
        const span = document.createElement('span');
        span.className = 'recent-strip-name';
        span.textContent = it.name || it.slug;
        a.appendChild(span);
        li.appendChild(a);
        list.appendChild(li);
    });
    strip.hidden = false;
}
