<?php
/** @var array  $opening */
/** @var array  $lines    this line, then up to 299 that continue it, most played first. */
/** @var string $baseUrl */
/** @var string $siteUrl */
$o       = $opening;
$baseEsc = e($baseUrl);
$island  = [
    'base'      => $baseUrl,
    'slug'      => $o['slug'],
    // The side that chose the line (made its last move) practises it by default.
    'color'     => ((int) $o['move_count']) % 2 === 1 ? 'white' : 'black',
    'lines'     => array_map(static fn (array $l): array => [
        'slug' => $l['slug'], 'name' => $l['name'], 'eco' => $l['eco'], 'pgn' => trim((string) $l['pgn_moves']),
    ], $lines),
];
$sideName  = $island['color'] === 'white' ? 'White' : 'Black';
$otherName = $island['color'] === 'white' ? 'Black' : 'White';
// The most played lines that go on from this one, for the text below the board.
$others = array_values(array_filter($lines, static fn (array $l): bool => $l['slug'] !== $o['slug'] && $l['name'] !== $o['name']));
$byName = [];   // each name once, its most played line
foreach ($others as $l) $byName[$l['name']] ??= $l;
$others = array_slice(array_values($byName), 0, 8);
$lead = !empty($o['description']) ? Opening::leadSentence((string) $o['description']) : null;
ob_start();
?>
<article class="train">
    <header class="play-header">
        <span class="eco-tag"><?= e($o['eco']) ?></span>
        <h1><?= e($o['name']) ?> trainer</h1>
        <p class="parent-link">
            <a href="<?= $baseEsc . e('/openings/' . $o['slug']) ?>">Back to the opening</a>,
            <a href="<?= $baseEsc . e('/train') ?>">all openings to practice</a> or
            <a href="<?= $baseEsc . e('/repertoire') ?>">my repertoire</a>
        </p>
    </header>
    <div class="play-grid">
        <div class="play-board-wrap">
            <div id="train-board" class="opening-board"></div>
            <p class="train-status" id="train-status" aria-live="polite">Loading…</p>
            <div class="board-controls">
                <button id="train-restart" type="button">Restart</button>
                <button id="train-hint" type="button">Show move</button>
                <button id="train-next" type="button">Next line</button>
                <button id="train-color" type="button">Play the other side</button>
            </div>
            <?php $moveInputId = 'train-move'; require __DIR__ . '/partials/move_input.php'; ?>
        </div>
        <aside class="play-sidebar">
            <section class="train-panel">
                <h2>Line</h2>
                <p><a id="train-line" href="#"></a></p>
                <p class="train-progress" id="train-progress"></p>
                <?php if (count($lines) > 1): ?>
                    <label class="train-scope">
                        <input type="checkbox" id="train-all">
                        <span id="train-all-label">Drill all <?= count($lines) ?> lines: this one and the <?= count($lines) - 1 === 1 ? 'named line that continues it' : (count($lines) - 1) . ' named lines that continue it' ?>. Lines due for review come first, then the most played.</span>
                    </label>
                <?php endif; ?>
                <p class="train-due" id="train-due"></p>
                <p class="train-help">Play the moves of the line for your side; the other side's moves are
                    played for you. Two wrong tries show the move. A line you get right comes back after
                    1, 3, 7, 16 and 35 days; a mistake brings it back tomorrow. Progress is kept in this
                    browser only.</p>
            </section>
        </aside>
    </div>

    <section class="about-section train-about">
        <h2>Practice the <?= e($o['name']) ?></h2>
        <p>
            <?php if ($lead !== null): ?><?= e($lead) ?><?php endif; ?>
            Play <?= $sideName ?>'s moves of the line
            (<code><?= e(Opening::keepNumbers(trim((string) $o['pgn_moves']))) ?></code>) from memory, and the trainer plays
            <?= $otherName ?>'s replies; "Play the other side" turns it around.
        </p>
        <?php if (count($lines) > 1): ?>
        <p>
            "Drill all" adds the <?= number_format(count($lines) - 1) ?> named
            line<?= count($lines) === 2 ? '' : 's' ?> that continue it<?php if ($others): ?>, such as
            <?= implode('; ', array_map(static fn (array $l): string => '<a href="' . $baseEsc . e('/openings/' . $l['slug']) . '">'
                . e($l['name']) . '</a>', $others)) ?><?php endif; ?>.
        </p>
        <?php endif; ?>
        <p>
            Read about the line, its statistics on Lichess and Stockfish's evaluation on the
            <a href="<?= $baseEsc . e('/openings/' . $o['slug']) ?>"><?= e($o['name']) ?> page</a>,
            or pick another opening in the <a href="<?= $baseEsc . e('/train') ?>">opening trainer</a>.
        </p>
    </section>
</article>
<script type="application/json" id="train-data"><?= json_encode($island, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<script type="module" src="<?= $baseEsc ?>/public/train.min.js?v=<?= @filemtime(__DIR__ . '/../public/train.min.js') ?: 1 ?>"></script>
<?php
$body       = ob_get_clean();
$needsBoard = true;
// "Italian Game Trainer: Practice the Moves Online", as far as 60 characters allow.
// A second line with the same name adds its last moves, as on its opening page.
$lineTail = Opening::distinguishingTail($o);
$title    = $o['name'] . ' Trainer' . ($lineTail !== '' ? ' – ' . $lineTail : '');
foreach ([': Practice the Moves Online', ': Practice the Moves', ' – Practice'] as $suffix) {
    if (mb_strlen($title . $suffix) <= 60) { $title .= $suffix; break; }
}
$description = 'Practice the ' . $o['name'] . ' (' . $o['eco'] . ') move by move: play ' . $sideName . '\'s moves from memory, '
             . (count($lines) > 1 ? number_format(count($lines)) . ' named lines, ' : '')
             . 'with spaced-repetition review. Free, no account.';
$canonical = $siteUrl . $baseUrl . '/train/' . $o['slug'];
// Indexed for the described openings, the ones /train lists; the other
// lines' trainers would be the same page 3,500 times over.
$noindex = empty($o['description']);
$jsonLd = JsonLd::graph(
    JsonLd::webApp($o['name'] . ' trainer', $canonical, $description),
    JsonLd::breadcrumbs($siteUrl . $baseUrl, ['Chess opening trainer', $siteUrl . $baseUrl . '/train'], [$o['name'] . ' trainer', $canonical]),
);
require __DIR__ . '/layout.php';
