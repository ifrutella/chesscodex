import { store } from './lib/game-ui.js';
import { signed } from './lib/games.js';

// /games: what the visitor did today in each game, from what the game pages saved.
for (const el of document.querySelectorAll('[data-game-status]')) {
    if (el.dataset.gameStatus === 'puzzles') {
        const s = store.get('codex-puzzles');
        if (s.played) el.textContent = `Your puzzle rating: ${s.rating}. Solved ${s.solved} of ${s.played}.`;
        continue;
    }
    const per = Number(el.dataset.perDay);
    const today = store.get(el.dataset.key)[el.dataset.day] || [];
    if (today.length >= per) el.textContent = `Played today: ${signed(today.reduce((sum, r) => sum + r.points, 0))} points.`;
    else if (today.length) el.textContent = `${today.length} of ${per} played today.`;
}
