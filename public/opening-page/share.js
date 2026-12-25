// The "Copy & export" menu of an opening page, and "Copy citation" under it.
import { copyToClipboard } from '../lib/clipboard.js';
import { showToast } from './toast.js';

// "Copy & export" menu: closes on a click outside it, on Escape, and after
// one of its actions.
export function exportMenu() {
    const menu = document.querySelector('.opening-more');
    if (!menu) return;
    document.addEventListener('click', (e) => { if (menu.open && !menu.contains(e.target)) menu.open = false; });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
    });
    menu.querySelectorAll('.opening-more-menu button, .opening-more-menu a').forEach((el) => {
        el.addEventListener('click', () => { setTimeout(() => { menu.open = false; }, 0); });
    });
}

// "Copy link" in the "Copy & export" menu.
export function copyLink() {
    const btn = document.querySelector('[data-share-copy]');
    if (!btn) return;
    const container = btn.closest('.opening-share');
    const url = container && container.dataset.shareUrl ? container.dataset.shareUrl : location.href;
    btn.addEventListener('click', async () => {
        try {
            await copyToClipboard(url);
            showToast('Link copied');
        } catch {
            showToast('Copy failed: your browser blocked clipboard access', 'error');
        }
    });
}

// "Share…" — the device's own share sheet (Web Share API), shown only where
// the browser has one (mostly phones).
export function nativeShare() {
    const btn = document.querySelector('[data-share-native]');
    if (!btn || typeof navigator.share !== 'function') return;
    const box = btn.closest('.opening-share');
    btn.hidden = false;
    btn.addEventListener('click', () => {
        navigator.share({
            title: (box && box.dataset.shareTitle) || document.title,
            url: (box && box.dataset.shareUrl) || location.href,
        }).catch(() => {});   // the user closed the sheet
    });
}

// "Copy PGN", "Copy FEN" and the Lichess link, from the line's positions (board.js).
export function copyMoves(positions) {
    const tools = document.querySelector('[data-opening-tools]');
    if (!tools) return;
    const finalFen = positions[positions.length - 1].fen;
    const pgn      = tools.dataset.pgn || '';

    // "Open in Lichess analysis" — direct deep link with FEN preloaded.
    const lichessLink = tools.querySelector('[data-tool-lichess]');
    if (lichessLink) {
        // The moves, not only the final position, so Lichess shows the line.
        lichessLink.href = 'https://lichess.org/analysis/pgn/'
            + positions.slice(1).map((p) => encodeURIComponent(p.san)).join('_');
    }

    // Enable Copy FEN now that we have it computed.
    const fenBtn = tools.querySelector('[data-tool-copy-fen]');
    if (fenBtn) {
        fenBtn.disabled = false;
        fenBtn.title = 'Copy: ' + finalFen;
    }

    async function copyAndToast(text, label) {
        try {
            await copyToClipboard(text);
            showToast(label + ' copied');
        } catch {
            showToast('Copy failed', 'error');
        }
    }
    const pgnBtn = tools.querySelector('[data-tool-copy-pgn]');
    if (pgnBtn) pgnBtn.addEventListener('click', () => copyAndToast(pgn, 'PGN'));
    if (fenBtn) fenBtn.addEventListener('click', () => copyAndToast(finalFen, 'FEN'));
}

// "Copy citation" under the opening page.
export function copyCitation() {
    const btn = document.querySelector('[data-cite-copy]');
    const text = document.getElementById('opening-cite-text');
    if (!btn || !text) return;
    btn.addEventListener('click', async () => {
        try {
            await copyToClipboard(text.textContent.trim());
            showToast('Citation copied');
        } catch {
            showToast('Copy failed: your browser blocked clipboard access', 'error');
        }
    });
}
