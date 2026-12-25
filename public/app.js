// The opening page (templates/opening.php). Each part of it is a module in
// opening-page/, started here in page order.
import { recentOpenings } from './opening-page/recent.js';
import { exportMenu, copyLink, nativeShare, copyMoves, copyCitation } from './opening-page/share.js';
import { repertoireButtons } from './opening-page/repertoire.js';
import { openSuggestForm, suggestForm } from './opening-page/suggest-form.js';
import { linePositions, openingBoard } from './opening-page/board.js';
import { statsPanel } from './opening-page/stats.js';

// Sync aria-expanded with native <details> open state. Screen readers
// understand the attribute even when the underlying element is HTML5
// <details>, which by default doesn't expose expansion state via ARIA.
function syncExpanded() {
    document.querySelectorAll('details').forEach((d) => {
        const summary = d.querySelector('summary');
        if (!summary) return;
        const sync = () => summary.setAttribute('aria-expanded', d.open ? 'true' : 'false');
        sync();
        d.addEventListener('toggle', sync);
    });
}

// "Back to top" floating button — appears after the user scrolls ~600 px
// down. Useful on long opening pages where the subtree expands to thousands
// of pixels and there's no quick way back to the board.
function backToTopButton() {
    const btn = document.getElementById('back-to-top');
    if (!btn) return;
    const SHOW_AFTER_PX = 600;
    // On a phone the button sits on the ends of the lines: there it shows
    // on the way up only, when going back is what the reader wants.
    const narrow = window.matchMedia('(max-width: 720px)');
    let lastY = window.scrollY;
    function onScroll() {
        const y = window.scrollY;
        btn.hidden = y <= SHOW_AFTER_PX || (narrow.matches && y > lastY);
        lastY = y;
    }
    // passive listener — we don't preventDefault, so let the browser optimise.
    window.addEventListener('scroll', onScroll, { passive: true });
    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    onScroll();
}

// Variations toggle — independent of board init, runs on every opening page.
function variationsToggle() {
    const toggle = document.querySelector('.children-toggle');
    if (!toggle) return;
    const section = toggle.closest('.opening-children');
    toggle.addEventListener('click', () => {
        const wasCollapsed = section.dataset.childrenCollapsed === '1';
        const willHide = !wasCollapsed; // toggle the state
        section.querySelectorAll('.child-list li.is-overflow').forEach((li) => {
            li.hidden = willHide;
        });
        section.dataset.childrenCollapsed = willHide ? '1' : '0';
        toggle.textContent = willHide ? toggle.dataset.showText : toggle.dataset.hideText;
    });
}

recentOpenings();
syncExpanded();
backToTopButton();
copyCitation();
copyLink();
repertoireButtons();
exportMenu();
nativeShare();
openSuggestForm();
variationsToggle();
suggestForm();

const dataNode = document.getElementById('opening-data');
if (dataNode) {
    const page = JSON.parse(dataNode.textContent);
    const positions = linePositions(page.pgn);
    openingBoard(positions, page);
    copyMoves(positions);
    statsPanel(page);
}
