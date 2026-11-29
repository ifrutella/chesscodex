<?php
declare(strict_types=1);

/**
 * Puzzles for /puzzles: a sample of the Lichess puzzle database (CC0), up to
 * a set number per 50-point rating band, loaded by tools/import-puzzles.php.
 * Each band is stored in a random order and served in pages of PAGE, which
 * the visitor's browser works through, so a band runs out only after all of
 * its puzzles were played.
 */
final class Puzzles
{
    /** Bands are ratings rounded down to a multiple of BAND, from MIN up to MAX − BAND. */
    public const BAND = 50;
    public const MIN  = 400;
    public const MAX  = 3000;

    /** Puzzles in one /api/puzzles answer. */
    public const PAGE = 50;

    public static function ensureTable(): void
    {
        $pdo = chess_codex_db();
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS codex_puzzles (
                id     TEXT    PRIMARY KEY,
                fen    TEXT    NOT NULL,
                moves  TEXT    NOT NULL,
                rating INTEGER NOT NULL,
                themes TEXT    NOT NULL,
                band   INTEGER NOT NULL,
                ord    INTEGER NOT NULL
            )'
        );
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_codex_puzzles_band ON codex_puzzles (band, ord)');
    }

    /**
     * A row of the puzzle database CSV as [id, fen, moves, rating, themes], or
     * null when the puzzle is left out: rating deviation over 80, popularity
     * under 85 (of 100), fewer than 300 plays, or a rating outside MIN–MAX.
     *
     * @param list<string|null> $row
     * @param array<string, int> $col column index by header name
     * @return array{0: string, 1: string, 2: string, 3: int, 4: string}|null
     */
    public static function fromCsv(array $row, array $col): ?array
    {
        $get = static fn (string $name): string => (string) ($row[$col[$name] ?? -1] ?? '');
        $rating = (int) $get('Rating');
        if ((int) $get('RatingDeviation') > 80 || (int) $get('Popularity') < 85 || (int) $get('NbPlays') < 300) return null;
        if ($rating < self::MIN || $rating >= self::MAX) return null;
        $moves = $get('Moves');
        if (!preg_match('/^[a-h][1-8][a-h][1-8][qrbn]?( [a-h][1-8][a-h][1-8][qrbn]?)+$/', $moves)) return null;
        return [$get('PuzzleId'), $get('FEN'), $moves, $rating, $get('Themes')];
    }

    public static function bandOf(int $rating): int
    {
        return intdiv($rating, self::BAND) * self::BAND;
    }

    /**
     * The bands that have puzzles and how many pages each one has, lowest first.
     *
     * @return array<int, int> band => pages
     */
    public static function bands(): array
    {
        try {
            $rows = chess_codex_db()->query('SELECT band, COUNT(*) AS n FROM codex_puzzles GROUP BY band ORDER BY band')->fetchAll();
        } catch (PDOException) {
            return [];   // the table comes with the import
        }
        $out = [];
        foreach ($rows as $r) $out[(int) $r['band']] = (int) ceil((int) $r['n'] / self::PAGE);
        return $out;
    }

    /**
     * Page $page of band $band, or null when there is no such page.
     *
     * @return list<array{id: string, fen: string, moves: string, rating: int, themes: string}>|null
     */
    public static function page(int $band, int $page): ?array
    {
        if ($band < self::MIN || $band >= self::MAX || $band % self::BAND !== 0 || $page < 0 || $page > 10000) return null;
        try {
            $st = chess_codex_db()->prepare(
                'SELECT id, fen, moves, rating, themes FROM codex_puzzles WHERE band = ? AND ord >= ? AND ord < ? ORDER BY ord'
            );
            $st->execute([$band, $page * self::PAGE, ($page + 1) * self::PAGE]);
        } catch (PDOException) {
            return null;   // the table comes with the import
        }
        $rows = array_map(static fn (array $r): array => [
            'id' => (string) $r['id'], 'fen' => (string) $r['fen'], 'moves' => (string) $r['moves'],
            'rating' => (int) $r['rating'], 'themes' => (string) $r['themes'],
        ], $st->fetchAll());
        return $rows ?: null;
    }
}
