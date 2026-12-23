/**
 * On every page (deferred, after the markup): the name search with
 * suggestions, and the "/" and Ctrl/Cmd+K shortcuts that focus it.
 *
 * A name search is an <input data-name-search="<id of its result list>">
 * (templates/partials/name_search.php). Enter follows the highlighted
 * suggestion; with none highlighted, moves ("1.e4 e5", a PGN) and a FEN go to
 * the identifier on /search and a name goes to its first suggestion.
 */
import { looksLikeFen, movesIn, movesLabel } from './lib/helpers.js';

(function () {
    // Every page script carries the same data-base; a module has no document.currentScript.
    const script = document.querySelector('script[data-base]');
    const base = (script && script.dataset.base) || '';
    const apiUrl = base + '/api/search';
    const openingPath = base + '/openings/';
    const searchPath = base + '/search';

    // Where a search made of moves or a FEN is answered; null for a name.
    function identifyUrl(q) {
        if (looksLikeFen(q)) return searchPath + '?fen=' + encodeURIComponent(q);
        const moves = movesIn(q);
        return moves === '' ? null : searchPath + '?moves=' + encodeURIComponent(moves);
    }

    function setUp(input) {
        const list = document.getElementById(input.dataset.nameSearch);
        if (!list) return;
        let timer = null;
        let ctrl = null;
        let cursor = -1;
        let lastQuery = '';

        // "Nothing matches" is a status line after the list: a listbox may
        // hold options only.
        const emptyEl = list.nextElementSibling;

        function close() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        }
        function clear() {
            emptyEl.hidden = true;
            list.innerHTML = '';
            cursor = -1;
            input.removeAttribute('aria-activedescendant');
            close();
        }
        function open() {
            if (!list.children.length) return;
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        // One suggestion. The link itself is the option (an option wrapping a
        // link would be two controls in one); the arrow keys choose it and the
        // input announces it (aria-activedescendant), so it stays out of the
        // tab order.
        function addOption(a) {
            const li = document.createElement('li');
            li.setAttribute('role', 'none');
            a.setAttribute('role', 'option');
            a.id = list.id + '-opt-' + list.children.length;
            a.tabIndex = -1;
            li.appendChild(a);
            list.appendChild(li);
        }

        function render(matches, q, total) {
            list.innerHTML = '';
            cursor = -1;
            input.removeAttribute('aria-activedescendant');
            const identify = identifyUrl(q);
            if (identify) {
                const a = document.createElement('a');
                a.href = identify;
                a.className = 'search-by-name-moves';
                const moves = movesIn(q).split(' ');
                a.textContent = looksLikeFen(q) ? 'Find the opening of this position'
                    : 'Identify the opening after ' + moves.slice(0, 12).join(' ') + (moves.length > 12 ? '…' : '');
                addOption(a);
            }
            matches.forEach(function (m) {
                const a = document.createElement('a');
                a.href = openingPath + encodeURIComponent(m.slug);
                const tag = document.createElement('span');
                tag.className = 'eco-tag';
                tag.textContent = m.eco;
                const name = document.createElement('span');
                name.className = 'search-by-name-result-name';
                name.textContent = m.name;
                const plies = document.createElement('span');
                plies.className = 'search-by-name-result-plies';
                plies.textContent = movesLabel(m.plies);
                a.appendChild(tag);
                a.appendChild(name);
                a.appendChild(plies);
                addOption(a);
            });
            if (total > matches.length) {
                const a = document.createElement('a');
                a.href = searchPath + '?q=' + encodeURIComponent(q);
                a.className = 'search-by-name-all';
                a.textContent = 'See all ' + total + ' matches';
                addOption(a);
            }
            emptyEl.hidden = list.children.length > 0;
            emptyEl.textContent = emptyEl.hidden ? '' : 'No openings match that name. Try fewer words, or paste the moves.';
            if (emptyEl.hidden) open(); else close();
        }

        function lookup(q) {
            if (ctrl) ctrl.abort();
            ctrl = typeof AbortController === 'function' ? new AbortController() : null;
            lastQuery = q;
            fetch(apiUrl + '?name=' + encodeURIComponent(q), {
                headers: { Accept: 'application/json' },
                signal: ctrl ? ctrl.signal : undefined,
            }).then(function (res) {
                return res.ok ? res.json() : { matches: [] };
            }).then(function (data) {
                if (q === lastQuery) render(data.matches || [], q, data.total || 0);
            }).catch(function (e) {
                if (e.name !== 'AbortError') clear();
            });
        }

        function move(delta) {
            const items = list.querySelectorAll('[role="option"]');
            if (!items.length) return;
            cursor = (cursor + delta + items.length) % items.length;
            items.forEach(function (a, i) {
                a.parentNode.classList.toggle('is-active', i === cursor);
                a.setAttribute('aria-selected', i === cursor ? 'true' : 'false');
            });
            input.setAttribute('aria-activedescendant', items[cursor].id);
            items[cursor].scrollIntoView({ block: 'nearest' });
        }

        input.addEventListener('input', function () {
            const q = input.value.trim();
            clearTimeout(timer);
            if (q.length < 2) { clear(); return; }
            timer = setTimeout(function () { lookup(q); }, 150);
        });
        input.addEventListener('focus', open);
        document.addEventListener('click', function (e) {
            if (!list.contains(e.target) && e.target !== input) close();
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { close(); return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); open(); move(1); return; }
            if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); return; }
            if (e.key !== 'Enter') return;
            const q = input.value.trim();
            if (q === '') return;
            let target = list.querySelector('li.is-active a');
            const identify = identifyUrl(q);
            if (!target && identify) {
                e.preventDefault();
                location.href = identify;
                return;
            }
            if (!target && q === lastQuery) target = list.querySelector('[role="option"]');
            if (target) {
                e.preventDefault();
                location.href = target.href;
            } else if (!input.form) {
                // No suggestions yet: look them up now.
                e.preventDefault();
                lookup(q);
            }
        });

        // A field of one line drops line breaks, which would join "a6" and "4. Ba4".
        input.addEventListener('paste', function (e) {
            const text = e.clipboardData ? e.clipboardData.getData('text') : '';
            if (!/[\r\n]/.test(text)) return;
            e.preventDefault();
            input.setRangeText(text.replace(/\s+/g, ' ').trim(), input.selectionStart, input.selectionEnd, 'end');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
        // Sent without the Enter key: a phone keyboard, a browser's own search.
        if (input.form) input.form.addEventListener('submit', function (e) {
            const identify = identifyUrl(input.value.trim());
            if (identify) { e.preventDefault(); location.href = identify; }
        });

        // A prefilled field suggests at once (the 404 page), except on
        // /search?q=…, where the page itself lists every match.
        const listedByPage = !input.form && new URLSearchParams(location.search).has('q');
        if (!listedByPage && input.hasAttribute('data-name-search-prefilled') && input.value.trim().length >= 2) {
            lookup(input.value.trim());
        }
    }

    // /search?q=… with moves or a FEN in it (an old link, a form sent without JavaScript).
    const asked = location.pathname === searchPath ? new URLSearchParams(location.search).get('q') : null;
    const answeredAt = asked ? identifyUrl(asked.trim()) : null;
    if (answeredAt) location.replace(answeredAt);

    const inputs = document.querySelectorAll('input[data-name-search]');
    inputs.forEach(setUp);

    // "/" or Ctrl/Cmd+K: focus the page's search field, or open /search.
    // "/" is ignored while typing in a field; Ctrl/Cmd+K always works.
    function focusSearch() {
        const input = inputs[0];
        if (input) {
            input.focus();
            input.select();
        } else {
            location.href = searchPath + '#search';
        }
    }
    document.addEventListener('keydown', function (e) {
        const t = e.target;
        const typing = t && t.matches && t.matches('input, textarea, select, [contenteditable]');
        if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            focusSearch();
        } else if (!typing && e.key === '/' && !e.metaKey && !e.ctrlKey && !e.altKey) {
            e.preventDefault();
            focusSearch();
        }
    });
    if (location.hash === '#search' && inputs[0]) inputs[0].focus();

    // On a phone the row of ranking links scrolls sideways: start it at the
    // current page's link, which could be three screens to the right.
    document.querySelectorAll('.ranking-nav strong').forEach(function (cur) {
        const nav = cur.closest('.ranking-nav');
        nav.scrollLeft += cur.getBoundingClientRect().left - nav.getBoundingClientRect().left
            - (nav.clientWidth - cur.offsetWidth) / 2;
    });
})();
