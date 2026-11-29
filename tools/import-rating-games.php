<?php
declare(strict_types=1);
/**
 * Loads the games of "Guess the rating" from a Lichess monthly database file
 * (CC0): the first --per-band games of each 100-point band of the players'
 * average rating that RatingGames::fromPgn keeps, shuffled once into their
 * order of play. A day's games must not change later, so it refuses to run
 * while codex_rating_games holds games. Reads PGN on stdin; the start of one
 * month is enough (here its first 100 MB):
 *
 *   curl -s -r 0-104857599 https://database.lichess.org/standard/lichess_db_standard_rated_2026-10.pgn.zst \
 *     | zstd -dc 2>/dev/null | php tools/import-rating-games.php [--per-band 180]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../_composer_vendor/autoload.php';

$opts    = getopt('', ['per-band:']);
$perBand = max(1, (int) ($opts['per-band'] ?? 180));

RatingGames::ensureTable();
if (RatingGames::count() > 0) {
    fwrite(STDERR, "codex_rating_games already has games, and a day's games must not change\n");
    exit(1);
}

$wanted = intdiv(RatingGames::HIGH - RatingGames::LOW, 100);
$bands  = [];
$full   = 0;
$read   = 0;
$tags   = [];
$moves  = '';
// A game ends where the next one's tags start, or with the input; reading
// stops once every band is full.
while (true) {
    $line = $full < $wanted ? fgets(STDIN) : false;
    $end  = $line === false;
    $line = $end ? '' : rtrim($line, "\r\n");
    if ($end || ($line !== '' && $line[0] === '[' && $moves !== '')) {
        if ($tags) {
            $read++;
            $row = RatingGames::fromPgn($tags, $moves);
            if ($row !== null) {
                $band = intdiv(RatingGames::average($row['white_elo'], $row['black_elo']), 100) * 100;
                $n = count($bands[$band] ?? []);
                if ($n < $perBand) {
                    $bands[$band][] = $row;
                    if ($n + 1 === $perBand) $full++;
                }
            }
        }
        $tags  = [];
        $moves = '';
        if ($end) break;
    }
    if ($line === '') continue;
    if ($line[0] === '[') {
        if (preg_match('/^\[(\w+) "(.*)"\]$/', $line, $m)) $tags[$m[1]] = $m[2];
        continue;
    }
    $moves .= ' ' . $line;
}

$games = array_merge(...array_values($bands));
if (!$games) {
    fwrite(STDERR, "No game kept out of $read\n");
    exit(1);
}
shuffle($games);
$pdo = chess_codex_db();
$pdo->beginTransaction();
$st = $pdo->prepare(
    'INSERT INTO codex_rating_games (seq, game_id, white_elo, black_elo, speed, time_control, result, termination, moves, played)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($games as $seq => $g) {
    $st->execute([$seq, $g['game_id'], $g['white_elo'], $g['black_elo'], $g['speed'], $g['time_control'],
                  $g['result'], $g['termination'], $g['moves'], $g['played']]);
}
$pdo->commit();
ksort($bands);
echo "Read $read games, kept " . count($games) . ' (' . intdiv(count($games), Games::PER_DAY) . " days):\n";
foreach ($bands as $band => $list) echo "  {$band}–" . ($band + 99) . ': ' . count($list) . "\n";
