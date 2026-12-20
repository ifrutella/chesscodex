import { Chess } from '../vendor/chess.min.js';
import { Chessground } from '../vendor/chessground.min.js';
import { moveInput, boardText, describeBoard } from './lib/move-input.js';
import { PUZZLE_START, puzzleRating, nearestBand, signed, themeLabel } from './lib/games.js';
import { store, backToTop } from './lib/game-ui.js';

// Puzzles (/puzzles): tactics from the Lichess puzzle database, without a
// daily limit. A puzzle opens with the opponent's move and the visitor finds
// the rest; any mate counts. The puzzle rating (Elo against each puzzle's
// rating) picks the band of the next puzzle, and the place in each band is
// kept, so a band repeats only after all of its puzzles were played. All of
// it lives in localStorage.

const node = document.getElementById('pz-data');
if (node) {
    const cfg = JSON.parse(node.textContent);
    const $ = (id) => document.getElementById(id);
    const KEY = 'codex-puzzles';
    const state = { rating: PUZZLE_START, played: 0, solved: 0, streak: 0, best: 0, cursor: {}, ...store.get(KEY) };
    const save = () => store.set(KEY, state);
    const bands = Object.keys(cfg.bands).map(Number).sort((a, b) => a - b);
    const pages = new Map();
    const chess = new Chess();
    let puzzle = null, solution = [], step = 0, color = 'white', counted = null, done = true, busy = false;

    const status = (text) => { $('pz-status').textContent = text; };
    const side = () => (color === 'white' ? 'White' : 'Black');
    // Under the board: Hint and Show the solution while a puzzle is on, Next puzzle in their place once it is over.
    const ended = (over) => {
        $('pz-hint').hidden = over;
        $('pz-solution').hidden = over;
        $('pz-next').hidden = !over;
    };
    const play = (uci) => chess.move({ from: uci.slice(0, 2), to: uci.slice(2, 4), promotion: uci[4] });

    const board = Chessground($('pz-board'), {
        coordinates: true,
        movable: { free: false, showDests: true, events: { after: (orig, dest) => onMove(orig, dest) } },
        draggable: { showGhost: true },
    });
    const typed = moveInput('pz-move', () => chess, (orig, dest, promotion) => { onMove(orig, dest, promotion); return ''; });
    const setBoardLabel = describeBoard($('pz-board'), 'pz-move');

    function dests() {
        const map = new Map();
        for (const m of chess.moves({ verbose: true })) {
            if (!map.has(m.from)) map.set(m.from, []);
            map.get(m.from).push(m.to);
        }
        return map;
    }

    // "24… Bxg3" for the last move, numbered from the puzzle's position.
    function lastLabel() {
        const last = chess.history({ verbose: true }).slice(-1)[0];
        if (!last) return '';
        const n = Number(chess.fen().split(' ')[5]);
        return last.color === 'w' ? `${n}. ${last.san}` : `${n - 1}… ${last.san}`;
    }
    // Reads out the move the other side has just played.
    const sayReply = () => typed.say(`${chess.turn() === 'w' ? 'Black' : 'White'} played ${lastLabel()}.`);

    function sync() {
        const turn = chess.turn() === 'w' ? 'white' : 'black';
        const mine = !busy && !done && turn === color;
        const last = chess.history({ verbose: true }).slice(-1)[0];
        board.set({
            orientation: color,
            fen: chess.fen(),
            turnColor: turn,
            check: chess.in_check(),
            lastMove: last ? [last.from, last.to] : undefined,
            movable: { color: mine ? color : undefined, dests: mine ? dests() : new Map() },
        });
        typed.setEnabled(mine);
        setBoardLabel(boardText(lastLabel(), chess.fen()));
        $('pz-hint').disabled = !mine;
        $('pz-solution').disabled = done || busy;
    }

    function renderStats(delta) {
        $('pz-rating').textContent = String(state.rating);
        const d = $('pz-delta');
        d.textContent = delta ? signed(delta) : '';
        d.dataset.sign = String(Math.sign(delta || 0));
        $('pz-stats').textContent = state.played
            ? `${state.solved} of ${state.played} solved. Streak ${state.streak}, best ${state.best}.`
            : 'Your rating moves with each puzzle: up when you solve it, down when you miss.';
    }

    // The first outcome of a puzzle is the one that counts: solved without help, or missed.
    function record(solved) {
        if (counted) return;
        counted = solved ? 'solved' : 'missed';
        const before = state.rating;
        state.rating = puzzleRating(state.rating, puzzle.rating, solved, state.played);
        state.played += 1;
        if (solved) { state.solved += 1; state.streak += 1; state.best = Math.max(state.best, state.streak); } else state.streak = 0;
        save();
        renderStats(state.rating - before);
    }

    function finish() {
        done = true;
        record(true);
        status(counted === 'solved' ? 'Solved.' : 'Line complete. It counted as a miss.');
        const themes = puzzle.themes.split(' ').filter(Boolean).map(themeLabel).join(', ');
        $('pz-about').textContent = `Puzzle rated ${puzzle.rating}${themes ? ': ' + themes : ''}.`;
        $('pz-lichess').href = `https://lichess.org/training/${puzzle.id}`;
        $('pz-info').hidden = false;
        ended(true);
        sync();
        $('pz-next').focus();
    }

    function onMove(orig, dest, promotion) {
        if (busy || done) return;
        const want = solution[step];
        const piece = chess.get(orig);
        const promotes = piece && piece.type === 'p' && (dest[1] === '8' || dest[1] === '1');
        // A mouse move promotes to a queen; the solution's piece counts when that is the move asked for.
        const promo = promotes ? (want.slice(0, 4) === orig + dest && want[4] ? want[4] : promotion || 'q') : undefined;
        const move = chess.move({ from: orig, to: dest, promotion: promo });
        if (!move) { sync(); return; }
        if (orig + dest + (promo || '') === want || chess.in_checkmate()) {
            board.setAutoShapes([]);
            step += 1;
            if (step >= solution.length || chess.in_checkmate()) { finish(); return; }
            status('Right. Keep going.');
            reply();
            return;
        }
        chess.undo();
        record(false);
        status(`${move.san} is not it. Try another move, or show the solution.`);
        sync();
    }

    // The opponent's next move of the solution, after a short pause.
    function reply() {
        busy = true;
        sync();
        setTimeout(() => {
            play(solution[step]);
            step += 1;
            busy = false;
            sync();
            sayReply();
        }, 450);
    }

    function start(p) {
        puzzle = p;
        solution = p.moves.split(' ');
        step = 0;
        counted = null;
        done = false;
        busy = true;
        chess.load(p.fen);
        color = chess.turn() === 'w' ? 'black' : 'white';   // the opponent's move opens the puzzle
        board.setAutoShapes([]);
        $('pz-info').hidden = true;
        ended(false);
        renderStats(0);
        sync();
        setTimeout(() => {
            play(solution[0]);
            step = 1;
            busy = false;
            sayReply();
            status(`Find the best move for ${side()}.`);
            sync();
        }, 600);
    }

    async function page(band, n) {
        const key = `${band}:${n}`;
        if (!pages.has(key)) {
            const r = await fetch(`${cfg.base}/api/puzzles?band=${band}&page=${n}`);
            if (!r.ok) throw new Error(`HTTP ${r.status}`);
            pages.set(key, (await r.json()).puzzles);
        }
        return pages.get(key);
    }

    async function next() {
        if (!bands.length) return;
        done = true;
        busy = true;
        sync();
        status('Loading a puzzle…');
        const band = nearestBand(state.rating, bands);
        let n = state.cursor[band] || 0;
        if (n >= cfg.bands[band] * cfg.page) n = 0;
        try {
            let p = (await page(band, Math.floor(n / cfg.page)))[n % cfg.page];
            if (!p) { n = 0; p = (await page(band, 0))[0]; }   // the band's last page is shorter
            state.cursor[band] = n + 1;
            save();
            start(p);
        } catch {
            busy = false;
            status('The puzzle did not load. Check the connection and press Next puzzle.');
            ended(true);
        }
    }

    $('pz-next').addEventListener('click', () => {
        backToTop($('pz-board'), $('pz-status'));
        next();
    });
    $('pz-hint').addEventListener('click', () => {
        if (done || busy) return;
        record(false);
        board.setAutoShapes([{ orig: solution[step].slice(0, 2), brush: 'green' }]);
        status('The piece to move is marked. The puzzle counts as a miss now.');
        typed.say(`The piece to move is on ${solution[step].slice(0, 2)}.`);
    });
    $('pz-solution').addEventListener('click', () => {
        if (done || busy) return;
        record(false);
        busy = true;
        board.setAutoShapes([]);
        const shown = [];
        const playRest = () => {
            if (step >= solution.length) { busy = false; typed.say(`The solution: ${shown.join(', ')}.`); finish(); return; }
            play(solution[step]);
            shown.push(lastLabel());
            step += 1;
            sync();
            setTimeout(playRest, 700);
        };
        playRest();
    });

    renderStats(0);
    next();
}
