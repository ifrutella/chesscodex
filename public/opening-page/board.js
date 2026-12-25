// The board of an opening page: the line's moves, exploring off the line,
// the move list and the buttons.
import { Chess } from '../../vendor/chess.min.js';
import { Chessground } from '../../vendor/chessground.min.js';
import { legalDests } from '../lib/board.js';
import { moveNoOf, label } from '../lib/helpers.js';
import { moveInput, boardText, describeBoard } from '../lib/move-input.js';

const turnColor = (fen) => (fen.split(' ')[1] === 'w' ? 'white' : 'black');

// The line's positions from the start: [{ san, fen, label, from, to }], where
// from/to are the squares of the move that led there (null at the start).
export function linePositions(pgn) {
    const chess = new Chess();
    if (!chess.load_pgn(pgn, { sloppy: true })) {
        console.error('chess.js failed to load PGN', pgn);
    }
    const history = chess.history({ verbose: true });
    const startFen = new Chess().fen();
    const positions = [{ san: null, fen: startFen, label: 'start', from: null, to: null }];
    const replay = new Chess();
    history.forEach((mv) => {
        replay.move({ from: mv.from, to: mv.to, promotion: mv.promotion });
        positions.push({
            san: mv.san,
            fen: replay.fen(),
            label: mv.san,
            from: mv.from,
            to: mv.to,
        });
    });
    return positions;
}

export function openingBoard(positions, { searchApiUrl, openingPathFmt }) {
    const boardEl = document.getElementById('board');
    const moveListEl = document.getElementById('move-list');
    const resetBtn = document.getElementById('board-reset');

    let currentIdx = positions.length - 1;

    // Every legal move can be played: the line's next move steps along the
    // line, any other starts exploring from that position (see explore below).
    function movableForPosition(i) {
        return { color: turnColor(positions[i].fen), dests: legalDests(new Chess(positions[i].fen)) };
    }

    // Exploring: moves played off the line, from the line's position `base`.
    // ‹ / ← take them back one by one, then return to the line.
    let explore = null;   // { base, chess }
    const exploreEl = document.getElementById('board-explore');
    let exploreLookup = 0;

    function renderExplore() {
        const c = explore.chess;
        const moves = c.history({ verbose: true });
        const last = moves[moves.length - 1];
        const fen = c.fen();
        board.set({
            fen,
            turnColor: turnColor(fen),
            lastMove: last ? [last.from, last.to] : undefined,
            movable: { color: turnColor(fen), dests: legalDests(c) },
        });
        moveListEl.querySelectorAll('button').forEach((b) => b.classList.remove('is-active'));
        if (prevBtn) prevBtn.disabled = false;
        if (nextBtn) nextBtn.disabled = true;
        const ply = explore.base;
        const played = moves.map((m, k) => ((ply + k) % 2 === 0 || k === 0 ? moveNoOf(ply + k) : '') + m.san).join(' ');
        exploreEl.hidden = false;
        exploreEl.textContent = "Off this page's line: " + played + '.';
        // One move past the line's end is a move of the statistics table itself.
        showStatsNote(ply !== positions.length - 1 || moves.length > 1);
        announce(label(ply + moves.length - 1, last.san), fen);
        // Which named line these moves reach (one request, the newest wins).
        const all = positions.slice(1, ply + 1).map((p) => p.san).concat(moves.map((m) => m.san));
        const turn = ++exploreLookup;
        fetch(searchApiUrl + '?moves=' + encodeURIComponent(all.map((s) => s.replace(/[+#!?]/g, '')).join(' ')), { headers: { Accept: 'application/json' } })
            .then((res) => (res.ok ? res.json() : null))
            .then((data) => {
                if (turn !== exploreLookup || !explore || !data || !data.match) return;
                const a = document.createElement('a');
                a.href = openingPathFmt.replace('{slug}', encodeURIComponent(data.match.slug));
                a.textContent = data.match.name + (data.match.tail ? ' – ' + data.match.tail : '') + ' (' + data.match.eco + ')';
                // A named line exactly here, or the last one these moves passed
                // (left unnamed when that is this page).
                if (data.match.exact) exploreEl.append(' These moves reach ', a, '.');
                else if (a.pathname === location.pathname) exploreEl.append(' No named line goes this far.');
                else exploreEl.append(' No named line goes this far; the last one on the way was ', a, '.');
            })
            .catch(() => {});
    }

    function startExplore(base, move) {
        const c = new Chess(positions[base].fen);
        if (!c.move(move, { sloppy: true })) return false;
        setPosition(base);
        explore = { base, chess: c };
        currentIdx = base;
        renderExplore();
        return true;
    }

    function stepBack() {
        if (explore) {
            explore.chess.undo();
            if (explore.chess.history().length === 0) setPosition(explore.base);
            else renderExplore();
        } else if (currentIdx > 0) {
            setPosition(currentIdx - 1);
        }
    }

    // The board's text alternative, and a hidden polite line with the move just reached.
    const setBoardLabel = describeBoard(boardEl, 'board-move');
    const liveEl = document.getElementById('board-live');
    let announced = false;   // not for the position the page opens on
    function announce(lastMove, fen) {
        setBoardLabel(boardText(lastMove, fen));
        if (announced && liveEl) liveEl.textContent = lastMove ? lastMove + (fen.split(' ')[1] === 'w' ? ', White to move' : ', Black to move') : 'Starting position';
        announced = true;
    }

    // A move from the board, or typed into the field under it (same path).
    function onBoardMove(orig, dest, promotion) {
        if (explore) {
            explore.chess.move({ from: orig, to: dest, promotion });
            renderExplore();
            return;
        }
        const next = positions[currentIdx + 1];
        if (next && next.from === orig && next.to === dest) {
            setPosition(currentIdx + 1);
        } else {
            startExplore(currentIdx, { from: orig, to: dest, promotion });
        }
    }

    const board = Chessground(boardEl, {
        fen: positions[currentIdx].fen,
        coordinates: true,
        movable: {
            free: false,
            showDests: true,
            color: undefined,
            dests: new Map(),
            events: {
                after: (orig, dest, meta) => onBoardMove(orig, dest, typeof meta === 'string' ? meta : 'q'),
            },
        },
        draggable: { showGhost: true },
    });
    renderMoveList(moveListEl, positions, setPosition);

    const prevBtn = document.getElementById('board-prev');
    const nextBtn = document.getElementById('board-next');

    function setPosition(i) {
        currentIdx = i;
        explore = null;
        exploreLookup++;
        if (exploreEl) exploreEl.hidden = true;
        const m = movableForPosition(i);
        board.set({
            fen: positions[i].fen,
            turnColor: turnColor(positions[i].fen),
            lastMove: positions[i].from ? [positions[i].from, positions[i].to] : undefined,
            movable: { color: m.color, dests: m.dests },
        });
        moveListEl.querySelectorAll('button').forEach((b) => {
            b.classList.toggle('is-active', Number(b.dataset.idx) === i);
        });
        if (prevBtn) prevBtn.disabled = i === 0;
        if (nextBtn) nextBtn.disabled = i === positions.length - 1;
        announce(i > 0 ? label(i - 1, positions[i].san) : '', positions[i].fen);
        document.querySelectorAll('.stats-move-btn.is-active').forEach((b) => b.classList.remove('is-active'));
        showStatsNote(i !== positions.length - 1);
    }

    // The statistics and the engine score are for the line's last position:
    // say so while the board shows another one.
    const statsNote = document.getElementById('stats-elsewhere');
    function showStatsNote(away) {
        if (statsNote) statsNote.hidden = !away;
    }
    document.getElementById('stats-back')?.addEventListener('click', () => setPosition(positions.length - 1));

    // A move in the statistics table: shown on the board after the line's
    // last move. ← or "‹" goes back into the line.
    const statsSection = document.getElementById('opening-stats');
    if (statsSection) {
        statsSection.addEventListener('click', (e) => {
            const btn = e.target.closest('.stats-move-btn');
            if (!btn) return;
            if (!startExplore(positions.length - 1, btn.dataset.san)) return;
            btn.classList.add('is-active');
            const r = boardEl.getBoundingClientRect();
            // Less than half of the board in view: bring it in.
            const seen = Math.min(r.bottom, window.innerHeight) - Math.max(r.top, 0);
            if (seen < r.height / 2) boardEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    }

    resetBtn.addEventListener('click', () => setPosition(0));
    if (prevBtn) prevBtn.addEventListener('click', stepBack);
    if (nextBtn) nextBtn.addEventListener('click', () => { if (!explore && currentIdx < positions.length - 1) setPosition(currentIdx + 1); });
    flipButton(board);

    document.addEventListener('keydown', (e) => {
        if (e.target.matches('input, textarea, [contenteditable]')) return;
        if (e.key === 'ArrowLeft' && (explore || currentIdx > 0)) {
            e.preventDefault();
            stepBack();
        } else if (e.key === 'ArrowRight' && !explore && currentIdx < positions.length - 1) {
            e.preventDefault();
            setPosition(currentIdx + 1);
        }
    });

    // Moves typed under the board: any legal move, as with the mouse.
    moveInput('board-move', () => new Chess(explore ? explore.chess.fen() : positions[currentIdx].fen), onBoardMove)
        .setEnabled(true);

    // Land on the final position by default — that's the canonical "result"
    // of the opening; users navigate backward via Reset / arrow keys / move buttons.
    setPosition(currentIdx);
}

// One <li> per full move ("3. d4 cxd4"), so a move number never ends up
// on one line and its moves on the next.
function renderMoveList(el, positions, onPick) {
    el.innerHTML = '';
    let pair = null;
    for (let i = 1; i < positions.length; i++) {
        if (i % 2 === 1 || !pair) {
            pair = document.createElement('li');
            const num = document.createElement('span');
            num.className = 'move-no';
            num.textContent = Math.ceil(i / 2) + (i % 2 === 1 ? '.' : '…');
            pair.appendChild(num);
            el.appendChild(pair);
        }
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = positions[i].label;
        btn.dataset.idx = String(i);
        btn.addEventListener('click', () => onPick(i));
        pair.appendChild(btn);
    }
}

// Flip-board button — toggles between white-bottom and black-bottom view.
// Persisted per-browser in localStorage so the preference sticks across
// page navigations (useful when you're studying a black-defence repertoire
// and want every opening to render black-down).
function flipButton(board) {
    const flipBtn = document.getElementById('board-flip');
    if (!flipBtn) return;
    const FLIP_KEY = 'codex-board-orientation';
    let orientation = 'white';
    try {
        const saved = localStorage.getItem(FLIP_KEY);
        if (saved === 'black') orientation = 'black';
    } catch {}
    if (orientation === 'black') {
        board.set({ orientation: 'black' });
    }
    flipBtn.addEventListener('click', () => {
        orientation = orientation === 'white' ? 'black' : 'white';
        board.set({ orientation: orientation });
        try { localStorage.setItem(FLIP_KEY, orientation); } catch {}
    });
}
