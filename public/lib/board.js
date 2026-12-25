// The legal moves of a chess.js game as chessground wants them:
// Map of a from-square → the squares it can go to.
export function legalDests(chess) {
    const dests = new Map();
    for (const { from, to } of chess.moves({ verbose: true })) {
        if (!dests.has(from)) dests.set(from, []);
        dests.get(from).push(to);
    }
    return dests;
}
