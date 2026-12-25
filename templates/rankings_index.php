<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
$baseEsc = e($baseUrl);
ob_start();
?>
<article class="ranking-page">
    <header>
        <h1>Chess opening rankings</h1>
        <p class="lede">Rankings built from rated Lichess games between players rated 1600 to 2500: which lines score best for each side, which are played most, and the most-played gambits.</p>
    </header>
    <ul class="rankings-cards">
        <?php foreach (Rankings::LABELS as $path => $label):
            $side = preg_match('/^best-openings-for-(white|black)$/', $path, $m) ? $m[1] : null; ?>
            <li class="rankings-card">
                <a class="rankings-card-title" href="<?= $baseEsc . e('/' . $path) ?>"><?= e($label) ?></a>
                <p><?= e(Rankings::BLURBS[$path]) ?></p>
                <?php if ($side): ?>
                    <p class="rankings-card-levels"><span>By level:</span>
                        <?php foreach (LevelStats::LEVELS as $key => $l): ?>
                            <a href="<?= $baseEsc . e('/best-openings-for-' . $side . '/' . $key) ?>"><?= e($l['label']) ?></a>
                        <?php endforeach; ?>
                    </p>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</article>
<?php
$body        = ob_get_clean();
$title       = 'Chess Opening Rankings from Lichess Games | Caissa Codex';
$description = 'Best chess openings for White and for Black, the most popular openings and the most-played gambits, ranked from rated Lichess games.';
$canonical   = $siteUrl . $baseUrl . '/rankings';
$jsonLd = JsonLd::graph(
    JsonLd::page('CollectionPage', 'Chess opening rankings', $canonical, $description),
    JsonLd::breadcrumbs($siteUrl . $baseUrl, ['Chess opening rankings', $canonical]),
);
require __DIR__ . '/layout.php';
