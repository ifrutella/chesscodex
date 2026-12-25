<?php
/** @var string $letter   Upper-case. */
/** @var array  $rows     The named lines starting with it (Opening::allAlphabetical()). */
/** @var array  $counts   Letter => named lines under it. */
/** @var string $baseUrl */
/** @var string $siteUrl */
$baseEsc = e($baseUrl);
$n       = count($rows);
$firstName = Opening::family((string) $rows[0]['name']);
$lastName  = Opening::family((string) $rows[$n - 1]['name']);
ob_start();
?>
<article class="openings-index">
    <header class="openings-index-header">
        <h1>Chess openings starting with <?= e($letter) ?></h1>
        <p class="lede">
            <?= number_format($n) ?> named line<?= $n === 1 ? '' : 's' ?><?= $firstName !== $lastName ? ', from ' . e($firstName) . ' to ' . e($lastName) : '' ?>.
            Back to the <a href="<?= $baseEsc . e('/openings') ?>">list of chess openings A–Z</a>.
        </p>
        <nav class="openings-jump" aria-label="Other letters">
            <?php foreach ($counts as $l => $c): ?>
                <?php if ($l === $letter): ?>
                    <strong aria-current="page"><?= e($l) ?> <span class="openings-jump-count"><?= $c ?></span></strong>
                <?php else: ?>
                    <a href="<?= $baseEsc . e('/openings/letter/' . strtolower((string) $l)) ?>">
                        <?= e($l) ?> <span class="openings-jump-count"><?= $c ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </header>

    <?php
    // Grouped by opening, each line named by what follows the opening's name
    // ("Queen's Gambit Accepted" › "Alekhine Defense") — the full names all
    // start the same way and a list of them is unreadable.
    $byFamily = [];
    foreach ($rows as $row) $byFamily[Opening::family((string) $row['name'])][] = $row;
    $familyId = static fn (string $f): string => 'opening-' . str_replace(' ', '-', Opening::nameKey($f));
    ?>
    <?php if (count($byFamily) > 1): ?>
    <nav class="openings-families" id="letter-contents" aria-label="Openings starting with <?= e($letter) ?>">
        <?php foreach ($byFamily as $family => $lines): ?>
            <a href="#<?= e($familyId($family)) ?>"><?= e($family) ?> <span class="openings-jump-count"><?= count($lines) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <?php foreach ($byFamily as $family => $lines): ?>
    <section class="openings-letter openings-family" id="<?= e($familyId($family)) ?>">
        <h2><?= e($family) ?> <span class="openings-letter-count"><?= count($lines) === 1 ? '1 line' : count($lines) . ' lines' ?></span></h2>
        <ul class="openings-letter-list">
            <?php foreach ($lines as $row):
                $name  = (string) $row['name'];
                $label = $name === $family ? $family : ltrim(substr($name, strlen($family)), ':, ');
            ?>
                <li>
                    <a href="<?= $baseEsc . e('/openings/' . $row['slug']) ?>" title="<?= e($name . ' (' . $row['eco'] . ')') ?>">
                        <span class="eco-tag"><?= e($row['eco']) ?></span>
                        <span class="openings-letter-name"><?= e($label) ?><?php if (($row['tail'] ?? '') !== ''): ?>
                            <span class="openings-letter-tail"><?= e(Opening::keepNumbers((string) $row['tail'])) ?></span><?php endif; ?></span>
                        <span class="openings-letter-plies"><?= Opening::movesLabel((int) $row['move_count']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if (count($byFamily) > 1 && count($lines) >= 5): ?>
        <a class="list-up" href="#letter-contents">↑ Contents</a>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</article>
<?php
$body = ob_get_clean();
$title = 'Chess Openings Starting with ' . $letter . ': ' . number_format($n) . ' Named Line' . ($n === 1 ? '' : 's') . ' | Caissa Codex';
$description = $n === 1
    ? $firstName . ' is the only named chess opening starting with ' . $letter . ': moves, ECO code and Lichess win rates.'
    : 'All ' . number_format($n) . ' named chess openings and variations starting with ' . $letter
      . ($firstName !== $lastName ? ', from ' . $firstName . ' to ' . $lastName : '')
      . ': moves, ECO codes and Lichess win rates.';
$canonical = $siteUrl . $baseUrl . '/openings/letter/' . strtolower($letter);
$jsonLd = JsonLd::graph(
    JsonLd::page('CollectionPage', 'Chess openings starting with ' . $letter, $canonical, $description),
    JsonLd::breadcrumbs($siteUrl . $baseUrl, ['List of chess openings', $siteUrl . $baseUrl . '/openings'], ['Starting with ' . $letter, $canonical]),
);
require __DIR__ . '/layout.php';
