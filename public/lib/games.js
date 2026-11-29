// Pure helpers of the games pages (/games, /puzzles): points, the puzzle
// rating, labels and the shared result. No DOM, so tests/js can import them.

// Points for a guess of the players' average rating: the first row of `table`
// (Games::RATING_POINTS: [off by at most, points], closest first) that covers the miss.
export function ratingPoints(guess, actual, table) {
    const off = Math.abs(guess - actual);
    const row = table.find(([max]) => off <= max) || table[table.length - 1];
    return { off, points: row[1] };
}

// The opening a line belongs to: its name up to the colon, as Games::family in PHP.
export const family = (name) => name.split(':')[0].trim();

// Points for choosing `chosen` when `answer` is the name (Games::OPENING_POINTS):
// the name itself, another line of the same opening, or a different opening.
export function openingPoints(chosen, answer, points) {
    if (chosen === answer) return points.name;
    return family(chosen) === family(answer) ? points.family : points.wrong;
}

// A new solver's puzzle rating. It moves fast over the first 20 puzzles, so a
// player finds their level within a few minutes, then settles.
export const PUZZLE_START = 1200;
export function puzzleRating(rating, puzzle, solved, played) {
    const k = played < 20 ? 40 : 20;
    const expected = 1 / (1 + 10 ** ((puzzle - rating) / 400));
    return Math.round(rating + k * ((solved ? 1 : 0) - expected));
}

// The band to take the next puzzle from: the one `rating` falls in (bands are
// 50 points wide), else the nearest one that has puzzles (`bands`, ascending).
export function nearestBand(rating, bands) {
    const gap = (b) => (rating < b ? b - rating : rating >= b + 50 ? rating - b - 49 : 0);
    return bands.reduce((best, b) => (gap(b) < gap(best) ? b : best), bands[0]);
}

// "+75", "0", "−25" (with a minus sign).
export const signed = (n) => (n > 0 ? '+' + n : n < 0 ? '−' + Math.abs(n) : '0');

// What "Copy result" puts on the clipboard: the game, the day, the points.
export function resultText(title, day, points, url) {
    const total = points.reduce((a, b) => a + b, 0);
    return `${title} #${day}: ${signed(total)} points\n${points.map(signed).join(' ')}\n${url}`;
}

// "Blitz 5+3" from a Lichess speed and TimeControl ("300+3"); 45 seconds read "0.75".
export function speedLabel(speed, tc) {
    const [base, inc] = String(tc).split('+').map(Number);
    const minutes = Number((base / 60).toFixed(2));
    return speed.charAt(0).toUpperCase() + speed.slice(1) + (Number.isFinite(minutes) ? ` ${minutes}+${inc || 0}` : '');
}

// A Lichess puzzle theme as words: "mateIn2" → "mate in 2", "hangingPiece" → "hanging piece".
export const themeLabel = (key) => key.replace(/([a-z])([A-Z0-9])/g, '$1 $2').toLowerCase();
