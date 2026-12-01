<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
/** @var array<int, int> $bands Puzzles::bands(): band => pages */
$esc       = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$baseEsc   = $esc($baseUrl);
$canonical = $siteUrl . $baseUrl . '/puzzles';
$island    = ['base' => $baseUrl, 'bands' => $bands, 'page' => Puzzles::PAGE];
$lowest    = array_key_first($bands);
$highest   = array_key_last($bands) + Puzzles::BAND;
ob_start();
?>
<article class="puzzles">
    <header class="play-header">
        <h1>Chess puzzles</h1>
        <p class="parent-link">There is no daily limit, and you don't need an account. <a href="<?= $baseEsc ?>/games">All games</a></p>
    </header>
    <div class="play-grid">
        <div class="play-board-wrap">
            <div id="pz-board" class="opening-board"></div>
            <p class="train-status" id="pz-status" aria-live="polite" tabindex="-1">Loading a puzzle…</p>
            <div class="board-controls">
                <button id="pz-hint" type="button">Hint</button>
                <button id="pz-solution" type="button">Show the solution</button>
                <button type="button" class="game-btn is-primary" id="pz-next" hidden>Next puzzle</button>
            </div>
            <?php $moveInputId = 'pz-move'; require __DIR__ . '/partials/move_input.php'; ?>
        </div>
        <aside class="play-sidebar">
            <section class="guess-panel">
                <h2>Your puzzle rating</h2>
                <p class="guess-value"><span id="pz-rating"></span> <span class="game-delta" id="pz-delta"></span></p>
                <p class="train-help" id="pz-stats"></p>
                <div id="pz-info" class="game-reveal" hidden>
                    <p id="pz-about"></p>
                    <p><a id="pz-lichess" href="https://lichess.org/training" rel="noopener">This puzzle on Lichess</a></p>
                </div>
            </section>
            <section class="score-help">
                <h2>How it works</h2>
                <p class="train-help">Each puzzle starts with your opponent's move. Find the best reply, and
                    keep going until the line ends; any checkmate counts. A wrong move, a hint or the
                    solution counts as a miss. You start at 1200, and the next puzzles stay near your
                    rating. Your rating stays in this browser.</p>
            </section>
        </aside>
    </div>

    <section class="about-section">
        <h2>Puzzles without a daily limit</h2>
        <p>The puzzles come from the <a href="https://database.lichess.org/#puzzles" rel="noopener">Lichess puzzle database</a>,
            which Lichess builds from real games and releases into the public domain. This page uses
            puzzles that players liked and that many have tried, rated from <?= $lowest ?> to <?= $highest ?>.</p>
        <p>Every day there are also two short games: <a href="<?= $baseEsc ?>/games/guess-the-rating">guess the rating</a>
            and <a href="<?= $baseEsc ?>/games/guess-the-opening">guess the opening</a>.</p>
    </section>
</article>
<script type="application/json" id="pz-data"><?= json_encode($island, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) ?></script>
<script type="module" src="<?= $baseEsc ?>/public/puzzles.min.js?v=<?= @filemtime(__DIR__ . '/../public/puzzles.min.js') ?: 1 ?>"></script>
<?php
$body        = ob_get_clean();
$needsBoard  = true;
$title       = 'Free Chess Puzzles: Unlimited and Rated';
$description = 'Solve as many chess puzzles as you like, with no daily limit: tactics from the Lichess '
             . 'puzzle database that follow your puzzle rating. Free, no account.';
$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'               => 'WebApplication',
            'name'                => 'Chess puzzles',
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
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Chess puzzles', 'item' => $canonical],
            ],
        ],
    ],
];
require __DIR__ . '/layout.php';
