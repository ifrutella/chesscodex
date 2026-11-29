<?php
declare(strict_types=1);

/**
 * The games of "Guess the rating": rated Lichess games from the open database
 * (CC0), loaded once by tools/import-rating-games.php into codex_rating_games
 * in their order of play. Day d plays seq 5(d−1) to 5(d−1)+4; once the pool is
 * used up it starts again from the top.
 */
final class RatingGames
{
    /** The players' average rating of a kept game: LOW up to HIGH − 1, filled per 100-point band. */
    public const LOW  = 600;
    public const HIGH = 2700;

    public static function ensureTable(): void
    {
        chess_codex_db()->exec(
            'CREATE TABLE IF NOT EXISTS codex_rating_games (
                seq          INTEGER PRIMARY KEY,
                game_id      TEXT    NOT NULL UNIQUE,
                white_elo    INTEGER NOT NULL,
                black_elo    INTEGER NOT NULL,
                speed        TEXT    NOT NULL,
                time_control TEXT    NOT NULL,
                result       TEXT    NOT NULL,
                termination  TEXT    NOT NULL,
                moves        TEXT    NOT NULL,
                played       TEXT    NOT NULL
            )'
        );
    }

    /** How many games the pool has (0 before the import). */
    public static function count(): int
    {
        try {
            return (int) chess_codex_db()->query('SELECT COUNT(*) FROM codex_rating_games')->fetchColumn();
        } catch (PDOException) {
            return 0;   // the table comes with the import
        }
    }

    /**
     * Day $day's games in their order.
     *
     * @return list<array<string, mixed>>
     */
    public static function forDay(int $day): array
    {
        $count = self::count();
        if ($count === 0) return [];
        $seqs = [];
        for ($i = 0; $i < Games::PER_DAY; $i++) $seqs[] = (($day - 1) * Games::PER_DAY + $i) % $count;
        $st = chess_codex_db()->prepare(
            'SELECT seq, game_id, white_elo, black_elo, speed, time_control, result, termination, moves
               FROM codex_rating_games WHERE seq IN (' . implode(',', array_fill(0, count($seqs), '?')) . ')'
        );
        $st->execute($seqs);
        $bySeq = [];
        foreach ($st->fetchAll() as $r) $bySeq[(int) $r['seq']] = $r;
        $out = [];
        foreach ($seqs as $s) if (isset($bySeq[$s])) $out[] = $bySeq[$s];
        return $out;
    }

    /**
     * A game of the Lichess database as a row for codex_rating_games, or null
     * when it doesn't suit: not rated blitz, rapid or classical; a titled or
     * BOT player; ratings more than 100 apart; an average outside LOW–HIGH;
     * an aborted or abandoned game; fewer than 30 or more than 160 moves by
     * either side together.
     *
     * @param array<string, string> $h the PGN tags
     * @return array{game_id: string, white_elo: int, black_elo: int, speed: string, time_control: string,
     *               result: string, termination: string, moves: string, played: string}|null
     */
    public static function fromPgn(array $h, string $movetext): ?array
    {
        if (!preg_match('/^Rated (Blitz|Rapid|Classical)\b/', $h['Event'] ?? '', $speed)) return null;
        if (isset($h['WhiteTitle']) || isset($h['BlackTitle'])) return null;
        if (!in_array($h['Termination'] ?? '', ['Normal', 'Time forfeit'], true)) return null;
        if (!in_array($h['Result'] ?? '', ['1-0', '0-1', '1/2-1/2'], true)) return null;
        $w = (int) ($h['WhiteElo'] ?? 0);
        $b = (int) ($h['BlackElo'] ?? 0);
        if ($w <= 0 || $b <= 0 || abs($w - $b) > 100) return null;
        $avg = self::average($w, $b);
        if ($avg < self::LOW || $avg >= self::HIGH) return null;
        if (!preg_match('#lichess\.org/(?:game/)?([A-Za-z0-9]{8})\b#', $h['Site'] ?? '', $id)) return null;
        // The movetext ends with the result, or the game was cut off (the last one of a partial file).
        if (!preg_match('#(1-0|0-1|1/2-1/2)\s*$#', $movetext, $end) || $end[1] !== $h['Result']) return null;
        $sans = self::sanMoves($movetext);
        if (count($sans) < 30 || count($sans) > 160) return null;
        return [
            'game_id'      => $id[1],
            'white_elo'    => $w,
            'black_elo'    => $b,
            'speed'        => strtolower($speed[1]),
            'time_control' => (string) ($h['TimeControl'] ?? ''),
            'result'       => $h['Result'],
            'termination'  => $h['Termination'],
            'moves'        => implode(' ', $sans),
            'played'       => str_replace('.', '-', (string) ($h['UTCDate'] ?? '')),
        ];
    }

    /** The two players' average rating, the number a guess is measured against. */
    public static function average(int $white, int $black): int
    {
        return (int) round(($white + $black) / 2);
    }

    /**
     * The moves of a PGN movetext in SAN, without clock and eval comments,
     * variations, move numbers, ?! marks or the result.
     *
     * @return list<string>
     */
    public static function sanMoves(string $movetext): array
    {
        $text = (string) preg_replace('/\{[^}]*\}|\$\d+/', ' ', $movetext);
        do {
            $text = (string) preg_replace('/\([^()]*\)/', ' ', $text, -1, $n);
        } while ($n > 0);
        $out = [];
        foreach (preg_split('/\s+/', trim($text)) ?: [] as $tok) {
            $tok = (string) preg_replace('/^\d+\.(\.\.)?/', '', $tok);
            $tok = rtrim($tok, '?!');
            if ($tok === '' || in_array($tok, ['1-0', '0-1', '1/2-1/2', '*'], true)) continue;
            $out[] = $tok;
        }
        return $out;
    }
}
