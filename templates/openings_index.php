<?php
/** @var array  $families  Letter => [family => ['name', 'slug', 'eco', 'lines']] */
/** @var array  $counts    Letter => named lines under it */
/** @var int    $total */
/** @var list<array{san: string, name: string, slug: string, games: int, lines: int, replies: list<array{san: string, name: string, slug: string}>}> $firstMoves  most played first */
/** @var string $baseUrl */
/** @var string $siteUrl */
$esc     = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$baseEsc = $esc($baseUrl);
$letterUrl = static fn (string $l): string => $baseEsc . $esc('/openings/letter/' . strtolower($l));
$familyCount = array_sum(array_map('count', $families));
$allGames  = array_sum(array_column($firstMoves, 'games'));
$share     = static fn (int $games): string => $allGames ? round(100 * $games / $allGames) . '%' : '—';
$topMoves  = array_slice($firstMoves, 0, 4);
$restMoves = array_slice($firstMoves, 4);
// A move never breaks across lines: "1. e4" keeps its space, "1…e6" its ellipsis.
$move = static fn (string $san): string => str_replace([' ', '…'], ["\u{00A0}", "…\u{2060}"], $san);
$openingLink = static fn (array $r, string $text): string =>
    '<a href="' . $baseEsc . $esc('/openings/' . $r['slug']) . '">' . $esc($text) . '</a>';
ob_start();
?>
<article class="openings-index">
    <header class="openings-index-header">
        <h1>List of chess openings A–Z</h1>
        <p class="lede">
            All <?= $familyCount ?> chess openings, with the <?= number_format($total) ?> named lines filed under them.
            Pick an opening, or open a letter for every named line. Or use
            <a href="<?= $baseEsc . $esc('/search') ?>">search</a>
            if you know the moves, browse by
            <a href="<?= $baseEsc . $esc('/eco') ?>">ECO code</a>, or see the
            <a href="<?= $baseEsc . $esc('/rankings') ?>">rankings from Lichess games</a>.
        </p>
        <nav class="openings-jump" aria-label="Every named line, by letter">
            <?php foreach ($counts as $letter => $n): ?>
                <a href="<?= $letterUrl((string) $letter) ?>">
                    <?= $esc($letter) ?>
                    <span class="openings-jump-count"><?= $n ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </header>

    <?php if (count($firstMoves) > 4): ?>
    <section class="openings-first-moves" aria-labelledby="first-moves-heading">
        <h2 class="ranking-heading" id="first-moves-heading">Chess openings by first move</h2>
        <p class="ranking-method">
            <?= $esc($topMoves[0]['san']) ?> starts <?= $share($topMoves[0]['games']) ?> of Lichess games,
            and <?= $esc($topMoves[1]['san']) ?> another <?= $share($topMoves[1]['games']) ?>.
        </p>
        <div class="ranking-table-wrap">
            <table class="ranking-table ranking-stack">
                <thead>
                    <tr>
                        <th>First move</th>
                        <th class="ranking-num">Games</th>
                        <th class="ranking-num">Named lines</th>
                        <th>Most played replies</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($topMoves as $m): ?>
                    <tr>
                        <td class="ranking-name"><?= $openingLink($m, $move($m['san']) . ' ' . $m['name']) ?></td>
                        <td class="ranking-num" data-label="Games"><?= $share($m['games']) ?></td>
                        <td class="ranking-num" data-label="Named lines"><?= number_format($m['lines']) ?></td>
                        <td><?= implode(', ', array_map(static fn (array $r): string => $openingLink($r, $move('1…' . $r['san']) . ' '
                            . (str_starts_with($r['name'], $m['name'] . ': ') ? substr($r['name'], strlen($m['name']) + 2) : $r['name'])), $m['replies'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr>
                        <td class="ranking-name"><?= count($restMoves) ?> other first moves</td>
                        <td class="ranking-num" data-label="Games"><?= $share(array_sum(array_column($restMoves, 'games'))) ?></td>
                        <td class="ranking-num" data-label="Named lines"><?= number_format(array_sum(array_column($restMoves, 'lines'))) ?></td>
                        <td><?= implode(', ', array_map(static fn (array $r): string => $openingLink($r, $move($r['san']) . ' ' . $r['name']), array_slice($restMoves, 0, 4))) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="ranking-method">Games: share of blitz, rapid and classical Lichess games between players rated 1600 to 2500.</p>
    </section>
    <?php endif; ?>

    <?php foreach ($families as $letter => $list): ?>
        <section class="openings-letter" id="letter-<?= $esc($letter) ?>">
            <h2><?= $esc($letter) ?>
                <a class="openings-letter-count" href="<?= $letterUrl((string) $letter) ?>"><?= $counts[$letter] === 1 ? 'its 1 line' : 'all ' . $counts[$letter] . ' lines' ?></a>
            </h2>
            <ul class="openings-letter-list">
                <?php foreach ($list as $f): ?>
                    <li>
                        <a href="<?= $baseEsc . $esc('/openings/' . $f['slug']) ?>">
                            <span class="eco-tag"><?= $esc($f['eco']) ?></span>
                            <span class="openings-letter-name"><?= $esc($f['name']) ?></span>
                            <span class="openings-letter-plies"><?= $f['lines'] === 1 ? '1 line' : $f['lines'] . ' lines' ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</article>
<?php
$body = ob_get_clean();
$title = 'Chess Openings A–Z: List of All ' . $familyCount . ' Openings and ' . number_format($total) . ' Lines';
$description = 'All ' . $familyCount . ' chess openings from A to Z, with the ' . number_format($total)
             . ' named variations filed under them, each with its moves, ECO code and Lichess win rates.';
$canonical = $siteUrl . $baseUrl . '/openings';
$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'CollectionPage',
            'name'        => 'List of chess openings A–Z',
            'url'         => $canonical,
            'description' => $description,
            'inLanguage'  => 'en',
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => t('site.name'), 'item' => $siteUrl . $baseUrl . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'List of chess openings A–Z', 'item' => $canonical],
            ],
        ],
    ],
];
require __DIR__ . '/layout.php';
