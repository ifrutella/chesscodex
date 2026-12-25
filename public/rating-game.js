import { Chess } from '../vendor/chess.min.js';
import { Chessground } from '../vendor/chessground.min.js';
import { ratingPoints, signed, speedLabel } from './lib/games.js';
import { renderSummary, backToTop } from './lib/game-ui.js';
import { store } from './lib/store.js';

// Guess the rating (/games/guess-the-rating): five Lichess games a day. The
// visitor steps through a game, guesses the players' average rating and scores
// by how close the guess was (Games::RATING_POINTS). Each day's guesses are
// kept in localStorage, so a reload goes on where it stopped.

const node = document.getElementById('rg-data');
if (node) {
    const cfg = JSON.parse(node.textContent);
    const $ = (id) => document.getElementById(id);
    const KEY = 'codex-rating-game';
    const saved = store.get(KEY);
    const results = saved[cfg.day] || [];
    const board = Chessground($('rg-board'), { viewOnly: true, coordinates: true });
    const slider = $('rg-guess');
    let index = 0, sans = [], fens = [], moves = [], ply = 0, timer = null;

    function load(i) {
        stop();
        index = i;
        const chess = new Chess();
        sans = []; moves = []; fens = [chess.fen()];
        for (const san of cfg.games[i].moves.split(' ')) {
            const m = chess.move(san, { sloppy: true });
            if (!m) break;
            sans.push(m.san);
            moves.push([m.from, m.to]);
            fens.push(chess.fen());
        }
        const g = cfg.games[i];
        $('rg-meta').textContent = `Game ${i + 1} of ${cfg.games.length} · ${speedLabel(g.speed, g.tc)}`;
        $('rg-form').hidden = false;
        $('rg-reveal').hidden = true;
        slider.value = 1500;
        sync();
        go(0);
    }

    function go(p) {
        ply = Math.max(0, Math.min(p, sans.length));
        board.set({ fen: fens[ply], lastMove: ply ? moves[ply - 1] : undefined });
        const total = Math.ceil(sans.length / 2);
        // A move every 0.7 s would flood a screen reader: silent while the game plays itself.
        $('rg-move').setAttribute('aria-live', timer ? 'off' : 'polite');
        // "Move 12 of 40: Nf3", or ": …Nf6" for Black's move.
        $('rg-move').textContent = ply
            ? `Move ${Math.ceil(ply / 2)} of ${total}: ${ply % 2 ? '' : '…'}${sans[ply - 1]}`
            : `Start: ${total} moves to watch`;
    }

    function stop() {
        clearInterval(timer);
        timer = null;
        $('rg-play').textContent = 'Play';
    }
    $('rg-start').addEventListener('click', () => { stop(); go(0); });
    $('rg-back').addEventListener('click', () => { stop(); go(ply - 1); });
    $('rg-forward').addEventListener('click', () => { stop(); go(ply + 1); });
    $('rg-end').addEventListener('click', () => { stop(); go(sans.length); });
    $('rg-play').addEventListener('click', () => {
        if (timer) { stop(); return; }
        if (ply >= sans.length) go(0);
        timer = setInterval(() => { if (ply >= sans.length) stop(); else go(ply + 1); }, 700);
        $('rg-play').textContent = 'Pause';
    });
    // Arrow keys step through the game, except where they move a control (the slider).
    document.addEventListener('keydown', (e) => {
        if (e.altKey || e.ctrlKey || e.metaKey || e.target.closest('input, textarea, select, [contenteditable]')) return;
        const to = { ArrowLeft: ply - 1, ArrowRight: ply + 1, Home: 0, End: sans.length }[e.key];
        if (to === undefined) return;
        e.preventDefault();
        stop();
        go(to);
    });

    const out = $('rg-guess-out');
    function sync() {
        out.textContent = slider.value;
        slider.setAttribute('aria-valuetext', slider.value);
    }
    slider.addEventListener('input', sync);
    $('rg-minus').addEventListener('click', () => { slider.stepDown(); sync(); });
    $('rg-plus').addEventListener('click', () => { slider.stepUp(); sync(); });

    $('rg-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const guess = Number(slider.value);
        results[index] = { guess, points: ratingPoints(guess, cfg.games[index].avg, cfg.points).points };
        saved[cfg.day] = results;
        store.set(KEY, saved);
        stop();
        go(sans.length);
        show(index);
        $('rg-next').focus();
    });

    function show(i) {
        const g = cfg.games[i], r = results[i];
        $('rg-form').hidden = true;
        $('rg-actual').textContent = `White ${g.white}, Black ${g.black}: ${g.avg} on average.`;
        const verdict = $('rg-verdict');
        verdict.textContent = `You said ${r.guess}, ${Math.abs(r.guess - g.avg)} off: ${signed(r.points)} points.`;
        verdict.dataset.sign = String(Math.sign(r.points));
        $('rg-lichess').href = `https://lichess.org/${g.id}`;
        const last = i === cfg.games.length - 1;
        $('rg-next').textContent = last ? 'See your score' : 'Next game';
        $('rg-reveal').hidden = false;
    }

    function summary() {
        $('rg-next').hidden = true;
        renderSummary($('rg-summary'), {
            title: cfg.title, day: cfg.day, url: cfg.url, saved, perDay: cfg.games.length,
            rows: cfg.games.map((g, i) => ({
                points: results[i].points,
                text: `Game ${i + 1}: you said ${results[i].guess}, it was ${g.avg} (${signed(results[i].points)})`,
            })),
        });
        $('rg-summary-title').focus();
    }

    $('rg-next').addEventListener('click', () => {
        if (index < cfg.games.length - 1) { load(index + 1); backToTop($('rg-meta')); } else summary();
    });

    if (results.length >= cfg.games.length) {
        load(cfg.games.length - 1);
        go(sans.length);
        show(cfg.games.length - 1);
        summary();
    } else {
        load(results.length);
    }
}
