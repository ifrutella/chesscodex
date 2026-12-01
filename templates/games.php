<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
/** @var int    $day        today's number (Games::dayNumber) */
/** @var bool   $hasRating  whether Guess the rating has games */
/** @var bool   $hasPuzzles whether the puzzles are loaded */
$esc     = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$baseEsc = $esc($baseUrl);
$per     = Games::PER_DAY;
ob_start();
?>
<article class="games">
    <header class="play-header">
        <h1>Chess games</h1>
        <p class="games-lead">Every day there are two short games, the same for everyone, and the puzzles
            have no daily limit. Everything is free and works without an account; your scores are saved
            in this browser.</p>
    </header>
    <ul class="games-list">
        <?php if ($hasRating): ?>
        <li class="games-card">
            <h2><a href="<?= $baseEsc ?>/games/guess-the-rating">Guess the rating</a></h2>
            <p>Five real Lichess games a day. Watch one, guess how strong the players are, and score
                by how close you get. A guess far off costs points.</p>
            <p class="games-status" data-game-status="rating" data-key="codex-rating-game" data-day="<?= $day ?>" data-per-day="<?= $per ?>">Day <?= $day ?></p>
        </li>
        <?php endif; ?>
        <li class="games-card">
            <h2><a href="<?= $baseEsc ?>/games/guess-the-opening">Guess the opening</a></h2>
            <p>Five openings a day. The moves play out on the board and you pick the name from four.</p>
            <p class="games-status" data-game-status="opening" data-key="codex-opening-game" data-day="<?= $day ?>" data-per-day="<?= $per ?>">Day <?= $day ?></p>
        </li>
        <?php if ($hasPuzzles): ?>
        <li class="games-card">
            <h2><a href="<?= $baseEsc ?>/puzzles">Puzzles</a></h2>
            <p>Tactics puzzles, as many as you like. They get harder as your puzzle rating goes up.</p>
            <p class="games-status" data-game-status="puzzles"></p>
        </li>
        <?php endif; ?>
    </ul>
    <section class="about-section">
        <h2>Where the games come from</h2>
        <p>The games and puzzles come from the <a href="https://database.lichess.org/" rel="noopener">Lichess open database</a>,
            which Lichess releases into the public domain. The openings are the named lines of this site.
            New daily games start at midnight UTC.</p>
    </section>
</article>
<script type="module" src="<?= $baseEsc ?>/public/games.min.js?v=<?= @filemtime(__DIR__ . '/../public/games.min.js') ?: 1 ?>"></script>
<?php
$body        = ob_get_clean();
$title       = 'Chess Games: Guess the Rating, Name the Opening, Puzzles';
$description = 'Daily chess games: guess the rating of five Lichess games and name five openings, '
             . 'plus chess puzzles with no daily limit. Free, no account.';
$canonical   = $siteUrl . $baseUrl . '/games';
$jsonLd = [
    '@context' => 'https://schema.org',
    '@type'    => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => t('site.name'), 'item' => $siteUrl . $baseUrl . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Chess games', 'item' => $canonical],
    ],
];
require __DIR__ . '/layout.php';
