<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
/** @var int    $day       the day played */
/** @var int    $today     today's number */
/** @var list<array{slug: string, eco: string, uci: string, options: list<string>, answer: int}> $questions Games::openingQuiz($day) */
$esc       = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$baseEsc   = $esc($baseUrl);
$canonical = $siteUrl . $baseUrl . '/games/guess-the-opening';
$points    = Games::OPENING_POINTS;
$island = [
    'day'       => $day,
    'title'     => 'Caissa Codex, Guess the opening',
    'url'       => $canonical,
    'base'      => $baseUrl,
    'points'    => $points,
    'questions' => $questions,
];
$sign = static fn (int $n): string => $n > 0 ? '+' . $n : ($n < 0 ? '&minus;' . abs($n) : '0');
ob_start();
?>
<article class="opening-game">
    <header class="play-header">
        <h1>Guess the opening</h1>
        <p class="parent-link">
            Day <?= $day ?>, <?= $esc(Games::dateLabel($day)) ?>.
            <?php if ($day > 1): ?><a href="<?= $baseEsc ?>/games/guess-the-opening?day=<?= $day - 1 ?>" rel="nofollow">The day before</a>,<?php endif; ?>
            <?php if ($day < $today): ?><a href="<?= $baseEsc ?>/games/guess-the-opening">today's openings</a>,<?php endif; ?>
            <a href="<?= $baseEsc ?>/games">all games</a>
        </p>
    </header>
    <div class="play-grid">
        <div class="play-board-wrap">
            <p class="game-meta" id="og-meta"></p>
            <div id="og-board" class="opening-board"></div>
            <p class="quiz-moves" id="og-moves"></p>
            <div class="board-controls">
                <button id="og-replay" type="button">Play the moves again</button>
            </div>
        </div>
        <aside class="play-sidebar">
            <section class="guess-panel">
                <h2 id="og-question">Which opening is it?</h2>
                <ul class="quiz-options" id="og-options" aria-labelledby="og-question"></ul>
                <div id="og-reveal" class="game-reveal" hidden>
                    <p class="game-verdict" id="og-verdict" role="status"></p>
                    <p><a id="og-link" href="<?= $baseEsc ?>/openings">About the opening</a></p>
                    <button type="button" class="game-btn is-primary" id="og-next">Next opening</button>
                </div>
            </section>
            <?php
            $summaryId = 'og-summary';
            $otherGame = '<a href="' . $baseEsc . '/games/guess-the-rating">guess the rating</a> or solve some <a href="' . $baseEsc . '/puzzles">puzzles</a>';
            require __DIR__ . '/partials/game_summary.php';
            ?>
            <section class="score-help">
                <h2>Points</h2>
                <table class="score-table">
                    <tbody>
                        <tr><td>The right name</td><td><?= $sign($points['name']) ?></td></tr>
                        <tr><td>Another line of the same opening</td><td><?= $sign($points['family']) ?></td></tr>
                        <tr><td>A different opening</td><td><?= $sign($points['wrong']) ?></td></tr>
                    </tbody>
                </table>
            </section>
        </aside>
    </div>

    <section class="about-section">
        <h2>How to play</h2>
        <p>Five openings a day, from the well known to the rare. The moves play out on the board, and
            you pick the name of the line from four. One of the wrong names is often another line of the
            same opening, and that one still scores a little. The names are the ones Lichess uses.</p>
        <p>After each answer you can read about the opening: its statistics on Lichess, Stockfish's view
            and the lines that follow. To practise one from memory, try the
            <a href="<?= $baseEsc ?>/train">opening trainer</a>.</p>
        <p>Also every day: <a href="<?= $baseEsc ?>/games/guess-the-rating">guess the rating</a>.
            Your answers stay in this browser.</p>
    </section>
</article>
<script type="application/json" id="og-data"><?= json_encode($island, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<script type="module" src="<?= $baseEsc ?>/public/opening-game.min.js?v=<?= @filemtime(__DIR__ . '/../public/opening-game.min.js') ?: 1 ?>"></script>
<?php
$body        = ob_get_clean();
$needsBoard  = true;
$title       = 'Guess the Chess Opening: a Daily Quiz';
$description = 'Watch the moves of five chess openings a day and pick each one\'s name from four. '
             . 'A free daily opening quiz, no account needed.';
$noindex     = $day !== $today;
$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'               => 'WebApplication',
            'name'                => 'Guess the opening',
            'url'                 => $canonical,
            'description'         => $description,
            'applicationCategory' => 'GameApplication',
            'operatingSystem'     => 'Any',
            'isAccessibleForFree' => true,
            'inLanguage'          => 'en',
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => t('site.name'), 'item' => $siteUrl . $baseUrl . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Chess games', 'item' => $siteUrl . $baseUrl . '/games'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Guess the opening', 'item' => $canonical],
            ],
        ],
    ],
];
require __DIR__ . '/layout.php';
