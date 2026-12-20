<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
/** @var int    $day    the day played */
/** @var int    $today  today's number */
/** @var list<array<string, mixed>> $games RatingGames::forDay($day) */
$esc       = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$baseEsc   = $esc($baseUrl);
$canonical = $siteUrl . $baseUrl . '/games/guess-the-rating';
$island = [
    'day'    => $day,
    'title'  => 'Caissa Codex, Guess the rating',
    'url'    => $canonical,
    'points' => array_map(static fn (array $r): array => [$r[0] === PHP_INT_MAX ? 99999 : $r[0], $r[1]], Games::RATING_POINTS),
    'games'  => array_map(static fn (array $g): array => [
        'id'    => $g['game_id'],
        'white' => (int) $g['white_elo'],
        'black' => (int) $g['black_elo'],
        'avg'   => RatingGames::average((int) $g['white_elo'], (int) $g['black_elo']),
        'speed' => $g['speed'],
        'tc'    => $g['time_control'],
        'moves' => $g['moves'],
    ], $games),
];
$rows  = Games::RATING_POINTS;
$limit = $rows[count($rows) - 2][0];   // the last row takes every miss above this
$loseAbove = 0;                         // misses up to this score 0 points or more
foreach ($rows as [$max, $points]) {
    if ($points < 0) break;
    $loseAbove = $max;
}
ob_start();
?>
<article class="rating-game">
    <header class="play-header">
        <h1>Guess the rating</h1>
        <p class="parent-link">
            Day <?= $day ?>, <?= $esc(Games::dateLabel($day)) ?>.
            <?php if ($day > 1): ?><a href="<?= $baseEsc ?>/games/guess-the-rating?day=<?= $day - 1 ?>" rel="nofollow">The day before</a>,<?php endif; ?>
            <?php if ($day < $today): ?><a href="<?= $baseEsc ?>/games/guess-the-rating">today's games</a>,<?php endif; ?>
            <a href="<?= $baseEsc ?>/games">all games</a>
        </p>
    </header>
    <div class="play-grid">
        <div class="play-board-wrap">
            <p class="game-meta" id="rg-meta" tabindex="-1"></p>
            <div id="rg-board" class="opening-board"></div>
            <?php /* Read out when the visitor steps through the game; rating-game.js turns it off while it plays itself. */ ?>
            <p class="train-status" id="rg-move" aria-live="polite"></p>
            <div class="board-controls">
                <button id="rg-start" type="button">Start</button>
                <button id="rg-back" type="button">Back</button>
                <button id="rg-play" type="button">Play</button>
                <button id="rg-forward" type="button">Forward</button>
                <button id="rg-end" type="button">End</button>
            </div>
        </div>
        <aside class="play-sidebar">
            <section class="guess-panel">
                <form id="rg-form" class="guess-form">
                    <h2>Your guess</h2>
                    <label for="rg-guess">The players' average rating</label>
                    <output class="guess-value" id="rg-guess-out" for="rg-guess">1500</output>
                    <div class="guess-row">
                        <button type="button" class="game-btn" id="rg-minus" aria-label="25 lower">&minus;25</button>
                        <input type="range" id="rg-guess" min="400" max="3000" step="25" value="1500">
                        <button type="button" class="game-btn" id="rg-plus" aria-label="25 higher">+25</button>
                    </div>
                    <button type="submit" class="game-btn is-primary">Guess</button>
                </form>
                <div id="rg-reveal" class="game-reveal" hidden>
                    <p id="rg-actual"></p>
                    <p class="game-verdict" id="rg-verdict" role="status"></p>
                    <p><a id="rg-lichess" href="https://lichess.org/" rel="noopener">The game on Lichess</a></p>
                    <button type="button" class="game-btn is-primary" id="rg-next">Next game</button>
                </div>
            </section>
            <?php
            $summaryId = 'rg-summary';
            $otherGame = '<a href="' . $baseEsc . '/games/guess-the-opening">guess the opening</a> or solve some <a href="' . $baseEsc . '/puzzles">puzzles</a>';
            require __DIR__ . '/partials/game_summary.php';
            ?>
            <section class="score-help">
                <h2>Points</h2>
                <table class="score-table">
                    <thead><tr><th scope="col">Your guess is off by</th><th scope="col">Points</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as [$max, $points]): ?>
                        <tr>
                            <td><?= $max === PHP_INT_MAX ? 'more than ' . $limit : 'up to ' . $max ?></td>
                            <td><?= $points > 0 ? '+' . $points : ($points < 0 ? '&minus;' . abs($points) : '0') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </aside>
    </div>

    <section class="about-section">
        <h2>How to play</h2>
        <p>Every day there are five rated Lichess games, drawn at random from all levels, beginners
            to experts. Step through the moves with the buttons or the arrow keys, then guess the
            players' average rating (their two ratings differ by 100 points at most). The closer your
            guess, the more points you score, and a guess more than <?= $loseAbove ?> off costs points.</p>
        <p>They are blitz, rapid and classical games from the
            <a href="https://database.lichess.org/" rel="noopener">Lichess open database</a>, so the
            ratings are Lichess ratings, not FIDE ratings. After each guess you can open the game on
            Lichess. Your guesses are saved only in this browser.</p>
        <p>Also every day: <a href="<?= $baseEsc ?>/games/guess-the-opening">guess the opening</a>.
            Or train with <a href="<?= $baseEsc ?>/puzzles">puzzles</a>, as many as you like.</p>
    </section>
</article>
<script type="application/json" id="rg-data"><?= json_encode($island, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<script type="module" src="<?= $baseEsc ?>/public/rating-game.min.js?v=<?= @filemtime(__DIR__ . '/../public/rating-game.min.js') ?: 1 ?>"></script>
<?php
$body        = ob_get_clean();
$needsBoard  = true;
$title       = 'Guess the Elo: a Daily Chess Rating Game';
$description = 'Five real Lichess games a day: watch the moves, guess the players\' rating and score points '
             . 'for getting close. Free, no account.';
$noindex     = $day !== $today;
$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'               => 'WebApplication',
            'name'                => 'Guess the rating',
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
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Guess the rating', 'item' => $canonical],
            ],
        ],
    ],
];
require __DIR__ . '/layout.php';
