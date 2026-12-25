<?php
/** @var string $page    'opening-trends' */
/** @var array  $trends  Rankings::trends() */
/** @var string $baseUrl */
/** @var string $siteUrl */
$baseEsc = e($baseUrl);
$pct     = static fn (float $share): string => e(YearStats::percent($share));
// To the opening page's own chart.
$lineUrl = static fn (array $r): string => $baseEsc . e('/openings/' . $r['slug']) . '#opening-years-title';
$lineA   = static fn (array $r): string => e(Opening::article($r['name'])) . '<a href="' . $lineUrl($r) . '">' . e($r['name']) . '</a>';
// The moves too, where one name covers several positions (King's Pawn Game: 1. e4, and 1. e4 e5).
$lineAM  = static fn (array $r): string => $lineA($r) . ' (<code>' . e($r['moves']) . '</code>)';
$change  = static fn (array $r): string => YearStats::change($r['ratio']);
['from' => $from, 'to' => $to] = $trends;
$ready = $to !== null && ($trends['rising'] || $trends['falling']);
$table = static function (array $rows, string $caption) use ($pct, $lineUrl, $change, $from, $to): string {
    $h = '<div class="ranking-table-wrap"><table class="ranking-table trends-table"><caption class="visually-hidden">' . e($caption) . '</caption>'
       . '<thead><tr><th>Opening</th><th class="ranking-num">' . $from . '</th><th class="ranking-num">' . $to . '</th>'
       . '<th class="ranking-num">Change</th><th class="trends-spark" scope="col"><span class="visually-hidden">Share by year</span></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr><td class="ranking-name"><a href="' . $lineUrl($r) . '"><span class="eco-tag">' . e($r['eco']) . '</span> <span>' . e($r['name']) . '</span></a>'
            . '<code class="trends-moves">' . e($r['moves']) . '</code></td>'
            . '<td class="ranking-num">' . $pct($r['first']) . '</td><td class="ranking-num">' . $pct($r['last']) . '</td>'
            . '<td class="ranking-num trends-change">' . e($change($r)) . '</td>'
            . '<td class="trends-spark">' . TrendChart::sparkline($r['years']) . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
};
$featured = array_values(array_filter([$trends['gained'], $trends['lost']]));
ob_start();
?>
<article class="ranking-page trends-page">
    <header>
        <h1>Chess opening trends</h1>
        <p class="lede">Which openings are played more and which less than<?= $ready ? ' in ' . $from : ' before' ?>: the share of
            rated Lichess games between players rated 1600 to 2500 that reach each of the <?= number_format($trends['lines']) ?>
            most played lines, year by year<?= $ready ? ' from ' . $from . ' to ' . $to : '' ?>.</p>
        <?php require __DIR__ . '/partials/ranking_nav.php'; ?>
    </header>

    <?php if (!$ready): ?>
        <p class="ranking-method">The numbers are still being collected from Lichess. Check back in a few hours.</p>
    <?php else:
        $g = $trends['gained'];
        $l = $trends['lost'];
        $top = array_slice($trends['rising'], 0, 3); ?>
        <p class="ranking-answer">
            <?php if ($g): ?>The line that gained the most ground since <?= $from ?> is <?= $lineAM($g) ?>: <?= $pct($g['last']) ?>
                of the games in <?= $to ?>, up from <?= $pct($g['first']) ?>.<?php endif; ?>
            <?php if ($top): ?>The fastest risers: <?= implode(', ', array_map(static fn (array $r): string => $lineA($r) . ' (' . e($change($r)) . ')', $top)) ?>.<?php endif; ?>
            <?php if ($l): ?>The biggest loss: <?= $lineAM($l) ?>, from <?= $pct($l['first']) ?> to <?= $pct($l['last']) ?>.<?php endif; ?>
        </p>

        <?php if ($featured): ?>
        <div class="trends-featured">
            <?php foreach ($featured as $f): $fy = YearStats::forOpening($f['id']); if (!$fy) continue; ?>
                <section class="trends-chart">
                    <h2 class="trends-chart-title"><a href="<?= $lineUrl($f) ?>"><?= e($f['name']) ?></a>
                        <code class="trends-moves"><?= e($f['moves']) ?></code></h2>
                    <?= TrendChart::years($fy, 'Line chart: ' . Opening::article($f['name']) . $f['name'] . "'s share of games by year. The numbers are in the table below.") ?>
                </section>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($trends['rising']): ?>
        <section id="rising">
            <h2 class="ranking-heading">Rising: played more than in <?= $from ?></h2>
            <?= $table($trends['rising'], 'Openings played more than in ' . $from) ?>
        </section>
        <?php endif; ?>
        <?php if ($trends['falling']): ?>
        <section id="falling">
            <h2 class="ranking-heading">Falling: played less than in <?= $from ?></h2>
            <?= $table($trends['falling'], 'Openings played less than in ' . $from) ?>
        </section>
        <?php endif; ?>
        <?php if ($trends['firstMoves']): ?>
        <section id="first-moves">
            <h2 class="ranking-heading">First moves</h2>
            <?= $table($trends['firstMoves'], "White's first moves") ?>
        </section>
        <?php endif; ?>

        <p class="ranking-method">
            Share: the games that reach a line's position in a year, out of all the year's rated blitz, rapid and classical
            Lichess games between players rated 1600 to 2500 (the Lichess opening explorer; the number of games grew about
            tenfold over these years, so the share is what compares them). Rising and falling: lines whose share moved by
            a fifth or more, with at least <?= $pct(Rankings::TREND_MIN_SHARE) ?> of the games at the higher end; one line per opening, the one
            that moved most. Each opening's page has its chart with every year, <?= $to + 1 ?> so far included.
        </p>
    <?php endif; ?>
    <p class="ranking-method">
        See also <a href="<?= $baseEsc . e('/popular-openings') ?>">the most popular openings</a>,
        <a href="<?= $baseEsc . e('/best-openings-for-white') ?>">best openings for White</a>,
        <a href="<?= $baseEsc . e('/best-openings-for-black') ?>">for Black</a> and
        <a href="<?= $baseEsc . e('/gambits') ?>">chess gambits</a>
    </p>
</article>
<?php if ($ready): ?>
<script type="module" src="<?= $baseEsc ?>/public/charts.min.js?v=<?= @filemtime(__DIR__ . '/../public/charts.min.js') ?: 1 ?>"></script>
<?php endif;
$body        = ob_get_clean();
$title       = 'Chess Opening Trends' . ($ready ? " {$from}–{$to}" : '') . ': Rising and Falling Openings';
$description = $ready && $trends['gained']
    ? "Which chess openings have risen and fallen on Lichess since $from, by their share of games each year. The "
      . $trends['gained']['name'] . ' went from ' . YearStats::percent($trends['gained']['first']) . ' to ' . YearStats::percent($trends['gained']['last']) . '.'
    : 'Which chess openings are played more and which less than ten years ago, by their share of Lichess games each year.';
$canonical   = $siteUrl . $baseUrl . '/' . $page;
$noindex     = !$ready;
$all         = array_merge($trends['rising'], $trends['falling']);
$jsonLd = JsonLd::graph(
    JsonLd::openingList($siteUrl . $baseUrl, 'Chess opening trends', $canonical, $description, $all),
    JsonLd::breadcrumbs($siteUrl . $baseUrl, ['Chess opening trends', $canonical]),
);
require __DIR__ . '/layout.php';
