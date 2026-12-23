import { Chess } from '../vendor/chess.min.js';
import { Chessground } from '../vendor/chessground.min.js';
import { plain, label } from './lib/helpers.js';
import { moveInput, boardText, describeBoard } from './lib/move-input.js';

// Opening trainer (/train/<slug>): the user plays one side of a line, the
// other side's moves are played for them. Lines come from the page (this
// opening and its named continuations) or, with ?from=repertoire&side=…, from
// the repertoire saved in localStorage. Results feed a Leitner-style review
// schedule, also in localStorage — nothing leaves the browser.

const node = document.getElementById('train-data');
if (node) {
    const cfg = JSON.parse(node.textContent);
    const $ = (id) => document.getElementById(id);
    const store = {
        get(key) { try { return JSON.parse(localStorage.getItem(key)) || {}; } catch { return {}; } },
        set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* private mode */ } },
    };

    const params = new URLSearchParams(location.search);
    const fromRepertoire = params.get('from') === 'repertoire';
    let color = cfg.color;
    let lines = cfg.lines;
    if (fromRepertoire) {
        color = params.get('side') === 'black' ? 'black' : 'white';
        const saved = store.get('codex-repertoire')[color] || [];
        if (saved.length) lines = saved;
    }
    let drillAll = fromRepertoire;
    const allBox = $('train-all');
    // From the repertoire the lines are the saved ones, not this opening's.
    if (fromRepertoire && allBox) {
        if (lines.length < 2) allBox.closest('label').hidden = true;
        else $('train-all-label').textContent = 'Drill all ' + lines.length + ' lines of your '
            + (color === 'white' ? 'White' : 'Black') + ' repertoire, lines due for review first';
    }
    if (allBox) {
        allBox.checked = drillAll;
        allBox.addEventListener('change', () => { drillAll = allBox.checked; start(); });
    }

    // Review schedule: box 1–5, due again after these many days.
    const DAYS = [0, 1, 3, 7, 16, 35];
    function record(slug, clean) {
        const all = store.get('codex-train');
        const r = all[slug] || { box: 0, runs: 0 };
        r.box = clean ? Math.min(r.box + 1, 5) : 1;
        r.due = Date.now() + DAYS[r.box] * 86400000;
        r.runs += 1;
        all[slug] = r;
        store.set('codex-train', all);
    }
    const isDue = (slug) => { const r = store.get('codex-train')[slug]; return !r || r.due <= Date.now(); };

    // Lines due for review first, then new ones in the page's order (most played
    // first), then the rest; "Next line" goes on to one not offered on this visit.
    const offered = new Set();
    function pickLine(previous) {
        if (!drillAll) return lines[0];
        const seen = store.get('codex-train');
        const rank = (l) => (!isDue(l.slug) ? 2 : seen[l.slug] ? 0 : 1);
        const pool = lines.filter((l) => l !== previous).sort((a, b) => rank(a) - rank(b));
        let next = pool.find((l) => !offered.has(l));
        if (!next) { offered.clear(); next = pool[0] || lines[0]; }
        offered.add(next);
        return next;
    }

    const sansOf = (pgn) => { const c = new Chess(); c.load_pgn(pgn, { sloppy: true }); return c.history(); };
    const status = (text) => { $('train-status').textContent = text; };

    const chess = new Chess();
    let line = null, sans = [], ply = 0, mistakes = 0, wrongHere = 0, busy = false;

    function dests() {
        const map = new Map();
        for (const m of chess.moves({ verbose: true })) {
            if (!map.has(m.from)) map.set(m.from, []);
            map.get(m.from).push(m.to);
        }
        return map;
    }

    const board = Chessground($('train-board'), {
        orientation: color,
        coordinates: true,
        movable: { free: false, showDests: true, events: { after: (orig, dest, meta) => onMove(orig, dest, typeof meta === 'string' ? meta : 'q') } },
        draggable: { showGhost: true },
    });

    // Moves typed under the board go through onMove like the mouse; the status line announces the result.
    const typed = moveInput('train-move', () => chess, (orig, dest, promotion) => { onMove(orig, dest, promotion); return ''; });
    const setBoardLabel = describeBoard($('train-board'), 'train-move');

    function sync() {
        const turn = chess.turn() === 'w' ? 'white' : 'black';
        const last = chess.history({ verbose: true }).slice(-1)[0];
        const mine = turn === color && ply < sans.length && !busy;
        board.set({
            orientation: color,
            fen: chess.fen(),
            turnColor: turn,
            lastMove: last ? [last.from, last.to] : undefined,
            movable: { color: mine ? color : undefined, dests: mine ? dests() : new Map() },
        });
        typed.setEnabled(mine);
        const done = sans.length > 0 && ply >= sans.length;
        $('train-hint').disabled = done;
        $('train-next').classList.toggle('is-next-step', done);
        setBoardLabel(boardText(last ? label(chess.history().length - 1, last.san) : '', chess.fen()));
        // Full moves, like "3 moves" on the opening page (sans counts plies).
        $('train-progress').textContent = sans.length
            ? `Move ${Math.ceil(Math.min(ply, sans.length) / 2)} of ${Math.ceil(sans.length / 2)}` : '';
    }

    function start(previous) {
        line = pickLine(previous);
        sans = sansOf(line.pgn);
        ply = 0; mistakes = 0; wrongHere = 0; busy = false;
        chess.reset();
        board.setAutoShapes([]);
        const link = $('train-line');
        link.textContent = `${line.name} (${line.eco})`;
        link.href = `${cfg.base}/openings/${line.slug}`;
        renderDue();
        if (!sans.some((_, i) => (i % 2 === 0) === (color === 'white'))) {
            status(`This line has no moves for ${color === 'white' ? 'White' : 'Black'}. Play the other side.`);
            sync();
            return;
        }
        status(`You play ${color === 'white' ? 'White' : 'Black'}. Play the line's moves.`);
        advance();
    }

    function advance() {
        if (ply >= sans.length) { sync(); finish(); return; }
        const turn = chess.turn() === 'w' ? 'white' : 'black';
        if (turn === color) { sync(); return; }
        busy = true;
        sync();
        setTimeout(() => {
            typed.say(`${chess.turn() === 'w' ? 'White' : 'Black'} played ${label(ply, sans[ply])}.`);
            chess.move(sans[ply]);
            ply += 1;
            busy = false;
            advance();
        }, 350);
    }

    function onMove(orig, dest, promotion) {
        const move = chess.move({ from: orig, to: dest, promotion });
        if (!move) { sync(); return; }
        if (plain(move.san) === plain(sans[ply])) {
            ply += 1;
            wrongHere = 0;
            board.setAutoShapes([]);
            status('Right.');
            advance();
            return;
        }
        chess.undo();
        mistakes += 1;
        wrongHere += 1;
        if (wrongHere >= 2) showMove(); else status(`${move.san} is not this line's move. Try again.`);
        sync();
    }

    function showMove() {
        const probe = new Chess(chess.fen());
        const m = probe.move(sans[ply]);
        if (m) board.setAutoShapes([{ orig: m.from, dest: m.to, brush: 'green' }]);
        status(`The move is ${label(ply, sans[ply])}.`);
    }

    function finish() {
        const clean = mistakes === 0;
        record(line.slug, clean);
        status(clean
            ? 'Line complete, no mistakes. It comes back for review later.'
            : `Line complete with ${mistakes} mistake${mistakes === 1 ? '' : 's'}. It comes back tomorrow.`);
        renderDue();
    }

    function renderDue() {
        const due = lines.filter((l) => { const r = store.get('codex-train')[l.slug]; return r && r.due <= Date.now(); });
        $('train-due').textContent = lines.length > 1 && due.length
            ? `${due.length} of these lines ${due.length === 1 ? 'is' : 'are'} due for review.` : '';
    }

    $('train-restart').addEventListener('click', () => {
        ply = 0; mistakes = 0; wrongHere = 0; busy = false;
        chess.reset(); board.setAutoShapes([]);
        status('Again from the start.');
        advance();
    });
    $('train-hint').addEventListener('click', () => {
        if (ply < sans.length && !busy) { mistakes += 1; showMove(); }
    });
    const next = $('train-next');
    if (lines.length < 2) next.hidden = true;
    next.addEventListener('click', () => { drillAll = true; if (allBox) allBox.checked = true; start(line); });
    $('train-color').addEventListener('click', () => { color = color === 'white' ? 'black' : 'white'; start(drillAll ? undefined : line); });

    start();
}
