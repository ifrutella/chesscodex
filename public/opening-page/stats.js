// The statistics panel: Lichess numbers for the opening's final position, one
// request to /api/stats at most.
import { updatedLabel, barLabel, compactCount } from '../lib/helpers.js';

// The server prints cached numbers into the page (data-stats="fresh" or
// "stale"); fetch only when there are none yet or they're more than a week
// old. A failed refresh keeps the printed numbers.
export function statsPanel({ id, statsApiUrl, plies, nextLines }) {
    const statsEl = document.getElementById('opening-stats');
    if (!statsEl || !statsApiUrl) return;
    if (plies === 0) {
        renderStatsError(statsEl, 'No moves to query.');
        return;
    }
    const shown = statsEl.dataset.stats || 'none';
    if (shown === 'fresh') return;
    // What the table needs from the page: the number in front of the next
    // move ("3…"), and which next moves reach a named line.
    const page = { id, statsApiUrl, moveNo: (Math.floor(plies / 2) + 1) + (plies % 2 === 0 ? '. ' : '…'), nextLines: nextLines || {} };
    loadStats(statsEl, page).catch((err) => {
        console.error('stats fetch failed', err);
        if (shown === 'none') renderStatsError(statsEl, 'Statistics could not be loaded.');
    });
}

// The server derives the moves from the opening id. It fetches from Lichess
// one request at a time and answers 503 + Retry-After while another one is
// in flight, so retry a couple of times before giving up.
async function loadStats(rootEl, page, attempt = 1) {
    const url = page.statsApiUrl + '?id=' + encodeURIComponent(page.id);
    const res = await fetch(url, { headers: { Accept: 'application/json' } });
    const retryAfter = Number(res.headers.get('Retry-After'));
    if (res.status === 503 && retryAfter > 0 && retryAfter <= 5 && attempt < 4) {
        await new Promise((resolve) => setTimeout(resolve, retryAfter * 1000));
        return loadStats(rootEl, page, attempt + 1);
    }
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    if (data.error) {
        renderStatsError(rootEl, data.error);
        return;
    }
    renderStats(rootEl, page, data);
}

function renderStats(rootEl, page, data) {
    // Mark the section as no-longer-busy so screen readers stop announcing it.
    rootEl.setAttribute('aria-busy', 'false');
    const total = data.white + data.black + data.draws;
    const status = rootEl.querySelector('.stats-status');
    if (total === 0) {
        status.textContent = 'No games found in Lichess for this exact position.';
        // Switch off the loading state so the spinner-via-CSS goes away.
        status.dataset.state = 'empty';
        return;
    }
    status.dataset.state = 'done';
    status.hidden = true;

    const pct = (n) => (total > 0 ? (n * 100 / total) : 0);
    const wPct = pct(data.white), dPct = pct(data.draws), bPct = pct(data.black);

    const bar = rootEl.querySelector('.stats-bar');
    bar.setAttribute('aria-label', barLabel(wPct, dPct, bPct));
    bar.title = barLabel(wPct, dPct, bPct);
    bar.querySelector('.stats-bar-w').style.width = wPct.toFixed(1) + '%';
    bar.querySelector('.stats-bar-d').style.width = dPct.toFixed(1) + '%';
    bar.querySelector('.stats-bar-b').style.width = bPct.toFixed(1) + '%';
    bar.hidden = false;

    const totals = rootEl.querySelector('.stats-totals');
    totals.textContent = `${total.toLocaleString('en-US')} games: White ${wPct.toFixed(1)}% / Draw ${dPct.toFixed(1)}% / Black ${bPct.toFixed(1)}%`;
    totals.hidden = false;

    const tbody = rootEl.querySelector('.stats-moves tbody');
    tbody.innerHTML = '';
    data.top_moves.forEach((m) => {
        const moveTotal = m.white + m.black + m.draws;
        if (moveTotal === 0) return;
        const [w, d, b] = [m.white * 100 / moveTotal, m.draws * 100 / moveTotal, m.black * 100 / moveTotal];
        const tr = document.createElement('tr');
        const td1 = document.createElement('td');
        td1.className = 'stats-move';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'stats-move-btn';
        btn.dataset.san = m.san;
        btn.textContent = page.moveNo + m.san;
        btn.title = 'Show ' + btn.textContent + ' on the board';
        td1.appendChild(btn);
        const next = page.nextLines[m.san];
        if (next) {
            const a = document.createElement('a');
            a.className = 'stats-move-line';
            a.href = next.url;
            a.textContent = next.name;
            td1.appendChild(document.createTextNode(' '));
            td1.appendChild(a);
        }
        tr.appendChild(td1);
        const td2 = document.createElement('td');
        td2.innerHTML = `<span class="n-long">${moveTotal.toLocaleString('en-US')}</span><span class="n-short">${compactCount(moveTotal)}</span>`;
        tr.appendChild(td2);
        const td3 = document.createElement('td');
        const inner = document.createElement('div');
        inner.className = 'stats-bar inline';
        inner.setAttribute('role', 'img');
        inner.setAttribute('aria-label', barLabel(w, d, b));
        inner.title = barLabel(w, d, b);
        inner.innerHTML =
            `<span class="stats-bar-w" style="width:${w.toFixed(1)}%"></span>` +
            `<span class="stats-bar-d" style="width:${d.toFixed(1)}%"></span>` +
            `<span class="stats-bar-b" style="width:${b.toFixed(1)}%"></span>`;
        const pcts = document.createElement('span');
        pcts.className = 'stats-pcts';
        pcts.setAttribute('aria-hidden', 'true');
        pcts.textContent = `${Math.round(w)} / ${Math.round(d)} / ${Math.round(b)}`;
        td3.appendChild(inner);
        td3.appendChild(document.createTextNode(' '));
        td3.appendChild(pcts);
        tr.appendChild(td3);
        tbody.appendChild(tr);
    });
    if (tbody.children.length > 0) {
        rootEl.querySelector('.stats-moves').hidden = false;
    }

    const attribution = rootEl.querySelector('.stats-attribution');
    rootEl.querySelector('.stats-cached-at').textContent = updatedLabel(data.cached_at);
    attribution.hidden = false;
}

function renderStatsError(rootEl, message) {
    rootEl.setAttribute('aria-busy', 'false');
    const status = rootEl.querySelector('.stats-status');
    status.textContent = message;
    status.dataset.state = 'error';
}
