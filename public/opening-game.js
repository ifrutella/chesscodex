import { Chess } from '../vendor/chess.min.js';
import { Chessground } from '../vendor/chessground.min.js';
import { gamePgn } from './lib/helpers.js';
import { openingPoints, family, signed } from './lib/games.js';
import { renderSummary, backToTop } from './lib/game-ui.js';
import { store } from './lib/store.js';

// Guess the opening (/games/guess-the-opening): five lines a day. The moves
// play out on the board and the visitor picks the line's name from four
// (Games::buildOpeningQuiz); points by Games::OPENING_POINTS. Each day's
// answers are kept in localStorage.

const node = document.getElementById('og-data');
if (node) {
    const cfg = JSON.parse(node.textContent);
    const $ = (id) => document.getElementById(id);
    const KEY = 'codex-opening-game';
    const saved = store.get(KEY);
    const results = saved[cfg.day] || [];
    const board = Chessground($('og-board'), { viewOnly: true, coordinates: true });
    let index = 0, timer = null;

    function load(i) {
        index = i;
        const q = cfg.questions[i];
        $('og-meta').textContent = `Opening ${i + 1} of ${cfg.questions.length}`;
        $('og-options').replaceChildren(...q.options.map((name, k) => {
            const li = document.createElement('li');
            const b = Object.assign(document.createElement('button'), { type: 'button', textContent: name });
            b.addEventListener('click', () => choose(k));
            li.append(b);
            return li;
        }));
        $('og-reveal').hidden = true;
        replay();
    }

    // Plays the line's moves from the start, one every 0.65 s.
    function replay() {
        clearTimeout(timer);
        const chess = new Chess();
        const steps = cfg.questions[index].uci.split(' ');
        const sans = [];
        board.set({ fen: chess.fen(), lastMove: undefined });
        $('og-moves').textContent = '';
        let k = 0;
        const step = () => {
            const u = steps[k++];
            const m = u && chess.move({ from: u.slice(0, 2), to: u.slice(2, 4), promotion: u[4] });
            if (!m) return;
            sans.push(m.san);
            board.set({ fen: chess.fen(), lastMove: [m.from, m.to] });
            $('og-moves').textContent = gamePgn(sans);
            timer = setTimeout(step, 650);
        };
        timer = setTimeout(step, 400);
    }
    $('og-replay').addEventListener('click', replay);

    function choose(k) {
        if (results[index]) return;
        const q = cfg.questions[index];
        const chosen = q.options[k];
        results[index] = { choice: chosen, points: openingPoints(chosen, q.options[q.answer], cfg.points) };
        saved[cfg.day] = results;
        store.set(KEY, saved);
        show(index);
        $('og-next').focus();
    }

    function show(i) {
        const q = cfg.questions[i], r = results[i];
        const answer = q.options[q.answer];
        $('og-options').querySelectorAll('button').forEach((b, k) => {
            b.disabled = true;
            if (k === q.answer) b.classList.add('is-right');
            else if (q.options[k] === r.choice) b.classList.add('is-wrong');
        });
        // The points in the words of the Points table, then the right name, which links
        // to its page. The pick itself is marked in the list above.
        const verdict = $('og-verdict');
        const kind = r.choice === answer ? 'the right name'
            : family(r.choice) === family(answer) ? 'another line of the same opening' : 'a different opening';
        verdict.textContent = `${signed(r.points)} points: ${kind}.`;
        verdict.dataset.sign = String(Math.sign(r.points));
        const link = Object.assign(document.createElement('a'), { href: `${cfg.base}/openings/${q.slug}`, textContent: answer });
        $('og-answer').replaceChildren('It\'s the ', link, ` (${q.eco}).`);
        $('og-next').textContent = i === cfg.questions.length - 1 ? 'See your score' : 'Next opening';
        $('og-reveal').hidden = false;
    }

    function summary() {
        $('og-next').hidden = true;
        renderSummary($('og-summary'), {
            title: cfg.title, day: cfg.day, url: cfg.url, saved, perDay: cfg.questions.length,
            rows: cfg.questions.map((q, i) => ({
                points: results[i].points,
                text: `${q.options[q.answer]} (${signed(results[i].points)})`,
            })),
        });
        $('og-summary-title').focus();
    }

    $('og-next').addEventListener('click', () => {
        if (index < cfg.questions.length - 1) { load(index + 1); backToTop($('og-meta')); } else summary();
    });

    if (results.length >= cfg.questions.length) {
        load(cfg.questions.length - 1);
        show(cfg.questions.length - 1);
        summary();
    } else {
        load(results.length);
    }
}
