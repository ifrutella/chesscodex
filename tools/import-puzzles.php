<?php
declare(strict_types=1);
/**
 * Loads the puzzles of /puzzles from the Lichess puzzle database (CC0): the
 * first --per-band puzzles of each 50-point band that Puzzles::fromCsv keeps,
 * each band shuffled. Replaces what codex_puzzles held. Reads the CSV on stdin:
 *
 *   curl -sL https://database.lichess.org/lichess_db_puzzle.csv.zst | zstd -dc \
 *     | php tools/import-puzzles.php [--per-band 1500]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../_composer_vendor/autoload.php';

$opts    = getopt('', ['per-band:']);
$perBand = max(1, (int) ($opts['per-band'] ?? 1500));

$header = fgetcsv(STDIN, escape: '');
if (!is_array($header) || !in_array('Moves', $header, true)) {
    fwrite(STDERR, "stdin is not the puzzle database CSV\n");
    exit(1);
}
$col   = array_flip(array_map('strval', $header));
$bands = [];
$read  = 0;
while (($row = fgetcsv(STDIN, escape: '')) !== false) {
    $read++;
    $p = Puzzles::fromCsv($row, $col);
    if ($p === null) continue;
    $band = Puzzles::bandOf($p[3]);
    if (count($bands[$band] ?? []) < $perBand) $bands[$band][] = $p;
}
if (!$bands) {
    fwrite(STDERR, "No puzzle kept out of $read rows; the table is unchanged\n");
    exit(1);
}

Puzzles::ensureTable();
$pdo = chess_codex_db();
$pdo->beginTransaction();
$pdo->exec('DELETE FROM codex_puzzles');
$st = $pdo->prepare('INSERT INTO codex_puzzles (id, fen, moves, rating, themes, band, ord) VALUES (?, ?, ?, ?, ?, ?, ?)');
ksort($bands);
$kept = 0;
foreach ($bands as $band => $list) {
    shuffle($list);
    foreach ($list as $i => [$id, $fen, $moves, $rating, $themes]) {
        $st->execute([$id, $fen, $moves, $rating, $themes, $band, $i]);
        $kept++;
    }
}
$pdo->commit();
$short = array_keys(array_filter($bands, static fn (array $l): bool => count($l) < $perBand));
echo "Read $read rows, kept $kept puzzles in " . count($bands) . ' bands ('
   . array_key_first($bands) . '–' . array_key_last($bands) . ')'
   . ($short ? '; under ' . $perBand . ' in ' . implode(', ', $short) : '') . "\n";
