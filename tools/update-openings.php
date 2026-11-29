<?php
declare(strict_types=1);

/**
 * Brings codex_openings in line with db/*.tsv after they are replaced by a
 * newer Lichess chess-openings release — in place, so existing lines keep
 * their ids (and with them statistics, descriptions and submissions) and,
 * where the name stays, their URLs. tools/seed.php would renumber everything.
 *
 *   php tools/update-openings.php [--dry-run] [--write-redirects] [--slug OLD=NEW …]
 *
 *   - same moves: the line keeps its id; a new name gives it a new slug;
 *   - moves changed: a line not found by its moves is matched to a new one
 *     with the same position, else the same name, else the same last name
 *     part with one line's moves a prefix of the other's; it keeps its id, and
 *     its id-keyed stats (levels, years) go when the position changed;
 *   - a line left unmatched is deleted; new lines get the next ids;
 *   - slugs of lines keeping their name never change; renamed and new lines
 *     take the first free one (base, -2, …), never one that redirects;
 *   - --slug OLD=NEW moves the line now at OLD to NEW (a slug a rename freed);
 *   - each old slug no line holds any more answers 301 (db/redirects.tsv):
 *     to the line's new slug, or for a deleted line to the line ending at the
 *     last position on its way (by any move order).
 *
 * Run it locally with --write-redirects and commit db/redirects.tsv; the
 * server, which gets the file with the deploy, runs it without the flag and
 * refuses to change anything when the file lacks a redirect it needs.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../_composer_vendor/autoload.php';

$dryRun = in_array('--dry-run', $argv, true);
$writeRedirects = in_array('--write-redirects', $argv, true);
$moveSlug = [];
foreach ($argv as $i => $arg) {
    if ($arg === '--slug' && preg_match('/^([a-z0-9-]+)=([a-z0-9-]+)$/', $argv[$i + 1] ?? '', $m)) $moveSlug[$m[1]] = $m[2];
}

$root = dirname(__DIR__);
$redirectsFile = "$root/db/redirects.tsv";
$pdo = chess_codex_db();

// ---------------------------------------------------------------- read
$ours = [];
foreach ($pdo->query('SELECT id, eco, name, slug, pgn_moves, pgn_canon, fen FROM codex_openings ORDER BY id') as $r) {
    $ours[(int) $r['id']] = $r;
}
$up = [];
foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
    foreach (file("$root/db/$letter.tsv", FILE_IGNORE_NEW_LINES) ?: [] as $i => $line) {
        if ($i === 0 || trim($line) === '') continue;
        [$eco, $name, $pgn] = explode("\t", rtrim($line, "\r")) + ['', '', ''];
        [$fen, $uci] = chess_codex_play_pgn($pgn);
        if ($fen === null) {
            fwrite(STDERR, "Illegal move in db/$letter.tsv: $name: $pgn\n");
            exit(1);
        }
        $up[] = ['eco' => $eco, 'name' => $name, 'pgn' => $pgn, 'canon' => chess_codex_canonicalize_pgn($pgn),
                 'fen' => $fen, 'uci' => $uci, 'plies' => chess_codex_count_plies($pgn)];
    }
}

// ---------------------------------------------------------------- match
$position = static fn (?string $fen): string => implode(' ', array_slice(explode(' ', (string) $fen), 0, 4));
$lastPart = static fn (string $name): string => (string) preg_replace('/^.*[:,]\s*/', '', $name);
$isPrefix = static fn (string $a, string $b): bool => str_starts_with($b . ' ', $a . ' ');

$idOf = [];                 // upstream index => our id
$byCanon = [];
foreach ($up as $k => $u) $byCanon[$u['canon']][] = $k;
$left = [];
foreach ($ours as $id => $o) {
    foreach ($byCanon[$o['pgn_canon']] ?? [] as $k) {
        if (!isset($idOf[$k])) { $idOf[$k] = $id; continue 2; }
    }
    $left[] = $id;
}
$movedNewPosition = [];
$dropped = [];
$rules = [
    static fn (array $o, array $u): bool => $position($u['fen']) === $position($o['fen']),
    static fn (array $o, array $u): bool => $u['name'] === $o['name'],
    static fn (array $o, array $u): bool => $lastPart($u['name']) === $lastPart($o['name'])
        && ($isPrefix($o['pgn_canon'], $u['canon']) || $isPrefix($u['canon'], $o['pgn_canon'])),
];
foreach ($left as $id) {
    foreach ($rules as $rule) {
        foreach ($up as $k => $u) {
            if (isset($idOf[$k]) || !$rule($ours[$id], $u)) continue;
            $idOf[$k] = $id;
            if ($position($u['fen']) !== $position($ours[$id]['fen'])) $movedNewPosition[$id] = true;
            echo "moves    #$id {$ours[$id]['slug']}: {$ours[$id]['pgn_moves']}  ->  {$u['pgn']}"
                . (isset($movedNewPosition[$id]) ? ' (new position)' : ' (same position)') . "\n";
            continue 3;
        }
    }
    $dropped[] = $id;
}

// ---------------------------------------------------------------- slugs
$redirects = is_file($redirectsFile) ? SlugRedirects::all($redirectsFile) : [];
$slugOf = [];               // our id => new slug, for every surviving line
$used = $redirects;         // slugs in use or redirecting
foreach ($idOf as $k => $id) {
    if ($up[$k]['name'] === $ours[$id]['name']) { $slugOf[$id] = $ours[$id]['slug']; $used[$ours[$id]['slug']] = true; }
}
foreach ($moveSlug as $old => $new) {
    $id = array_search($old, $slugOf, true);
    if ($id === false || isset($used[$new])) {
        fwrite(STDERR, "--slug $old=$new: no line keeps its name at $old, or $new is taken\n");
        exit(1);
    }
    $slugOf[$id] = $new;
    $used[$new] = true;
}
$free = static function (string $name) use (&$used): string {
    $base = chess_codex_slugify($name);
    for ($slug = $base, $n = 2; isset($used[$slug]); $n++) $slug = "$base-$n";
    $used[$slug] = true;
    return $slug;
};
foreach ($ours as $id => $o) {      // renamed lines, in id order
    $k = array_search($id, $idOf, true);
    if ($k !== false && !isset($slugOf[$id])) $slugOf[$id] = $free($up[$k]['name']);
}
$new = array_keys(array_diff_key($up, $idOf));
$byLength = $new;                   // numbered like seed.php: shortest line first
usort($byLength, static fn (int $a, int $b): int =>
    [$up[$a]['plies'], $up[$a]['eco'], $up[$a]['pgn']] <=> [$up[$b]['plies'], $up[$b]['eco'], $up[$b]['pgn']]);
$newSlug = [];
foreach ($byLength as $k) $newSlug[$k] = $free($up[$k]['name']);

// Ids: surviving lines keep theirs, new ones follow in TSV order.
$nextId = max([0, ...array_keys($ours)]) + 1;
$rows = [];                         // id => upstream row + slug
foreach ($up as $k => $u) {
    $id = $idOf[$k] ?? $nextId++;
    $rows[$id] = $u + ['slug' => $slugOf[$id] ?? $newSlug[$k], 'eco_group' => substr($u['eco'], 0, 1)];
}
$taken = array_flip(array_column($rows, 'slug'));

// Redirects: every old slug no line holds now.
$needed = [];
foreach ($slugOf as $id => $slug) {
    if ($slug !== $ours[$id]['slug'] && !isset($taken[$ours[$id]['slug']])) $needed[$ours[$id]['slug']] = $slug;
}
$atPosition = [];                   // position => slug of the first line ending there
foreach ($rows as $r) $atPosition[$position($r['fen'])] ??= $r['slug'];
foreach ($dropped as $id) {
    if (isset($taken[$ours[$id]['slug']])) continue;
    // The last position on its way that a line ends at, by any move order.
    $moves = preg_split('/\s+/', trim((string) preg_replace('/\d+\.(\.\.)?/', ' ', $ours[$id]['pgn_moves']))) ?: [];
    for ($n = count($moves) - 1; $n > 0; $n--) {
        $slug = $atPosition[$position(chess_codex_play_pgn(implode(' ', array_slice($moves, 0, $n)))[0])] ?? null;
        if ($slug !== null) { $needed[$ours[$id]['slug']] = $slug; break; }
    }
}
$oldTarget = [];                    // an earlier redirect follows its line to its new slug
foreach ($slugOf as $id => $slug) $oldTarget[$ours[$id]['slug']] = $slug;
$all = [];
foreach ($redirects as $from => $to) if (!isset($taken[$from])) $all[$from] = $oldTarget[$to] ?? $to;
$all = $needed + $all;
ksort($all);

// ---------------------------------------------------------------- report
$renamed = array_filter($slugOf, static fn (string $s, int $id): bool => $s !== $ours[$id]['slug'], ARRAY_FILTER_USE_BOTH);
foreach ($renamed as $id => $slug) echo "slug     #$id {$ours[$id]['slug']} -> $slug\n";
foreach ($dropped as $id) echo "dropped  #$id {$ours[$id]['slug']}" . (isset($needed[$ours[$id]['slug']]) ? " -> {$needed[$ours[$id]['slug']]}" : '') . "\n";
$changed = 0;
foreach ($idOf as $k => $id) {
    $o = $ours[$id];
    if ($o['eco'] !== $up[$k]['eco'] || $o['name'] !== $up[$k]['name'] || $o['pgn_moves'] !== $up[$k]['pgn'] || $slugOf[$id] !== $o['slug']) $changed++;
}
printf("%d lines: %d unchanged, %d changed (%d new slugs), %d dropped, %d new; %d redirects\n",
    count($rows), count($idOf) - $changed, $changed, count($renamed), count($dropped), count($new), count($all));

$missing = array_diff_assoc($all, $redirects);
if ($writeRedirects && !$dryRun) {
    $out = "old_slug\tnew_slug\n";
    foreach ($all as $from => $to) $out .= "$from\t$to\n";
    file_put_contents($redirectsFile, $out);
    echo "Wrote db/redirects.tsv\n";
} elseif ($missing !== [] && !$dryRun) {
    fwrite(STDERR, "db/redirects.tsv lacks " . count($missing) . " redirects (e.g. " . array_key_first($missing)
        . "): run with --write-redirects locally, commit and deploy the file first.\n");
    exit(1);
}
if ($dryRun) exit(0);

// ---------------------------------------------------------------- write
$parents = chess_codex_resolve_parents($rows);
$depth = static function (int $id) use (&$depth, $parents): int {
    return $parents[$id] === null ? 0 : 1 + $depth($parents[$id]);
};
$hasTable = static fn (string $t): bool => (bool) $pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = " . $pdo->quote($t))->fetchColumn();
$statTables = array_values(array_filter(['codex_level_stats', 'codex_year_stats'], $hasTable));

$pdo->beginTransaction();
$delete = $pdo->prepare('DELETE FROM codex_openings WHERE id = :id');
foreach ($dropped as $id) $delete->execute(['id' => $id]);
foreach (array_merge($dropped, array_keys($movedNewPosition)) as $id) {
    foreach ($statTables as $t) $pdo->prepare("DELETE FROM $t WHERE opening_id = :id")->execute(['id' => $id]);
}
// Slugs are unique: park the changing ones first so two lines can trade.
$park = $pdo->prepare("UPDATE codex_openings SET slug = '~' || id WHERE id = :id");
foreach (array_keys($renamed) as $id) $park->execute(['id' => $id]);
$update = $pdo->prepare('UPDATE codex_openings SET eco = :eco, name = :name, slug = :slug, fen = :fen, pgn_moves = :pgn,
    uci = :uci, pgn_canon = :canon, move_count = :mc WHERE id = :id');
$insert = $pdo->prepare('INSERT INTO codex_openings (id, eco, name, slug, parent_id, depth, fen, pgn_moves, uci, pgn_canon, move_count, popularity)
    VALUES (:id, :eco, :name, :slug, NULL, 0, :fen, :pgn, :uci, :canon, :mc, 0)');
foreach ($rows as $id => $r) {
    $o = $ours[$id] ?? null;
    if ($o !== null && $o['eco'] === $r['eco'] && $o['name'] === $r['name'] && $o['pgn_moves'] === $r['pgn'] && $o['slug'] === $r['slug']) continue;
    ($o === null ? $insert : $update)->execute(['id' => $id, 'eco' => $r['eco'], 'name' => $r['name'], 'slug' => $r['slug'],
        'fen' => $r['fen'], 'pgn' => $r['pgn'], 'uci' => $r['uci'], 'canon' => $r['canon'], 'mc' => $r['plies']]);
}
$setParent = $pdo->prepare('UPDATE codex_openings SET parent_id = :p, depth = :d WHERE id = :id AND (parent_id IS NOT :p OR depth <> :d)');
foreach ($parents as $id => $parent) $setParent->execute(['p' => $parent, 'd' => $depth($id), 'id' => $id]);
$pdo->commit();
$pdo->exec('ANALYZE');
echo "Done.\n";
