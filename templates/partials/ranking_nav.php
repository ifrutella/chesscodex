<?php
/**
 * Links between the ranking pages.
 *
 * @var string $page    path of the current one, a key of Rankings::LABELS
 * @var string $baseEsc
 */
?>
<nav class="ranking-nav" aria-label="Other rankings">
            <?php foreach (Rankings::LABELS as $path => $label): ?>
                <?php if ($path === $page): ?>
                    <strong aria-current="page"><?= e($label) ?></strong>
                <?php else: ?>
                    <a href="<?= $baseEsc . e('/' . $path) ?>"><?= e($label) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
            <a href="<?= $baseEsc ?>/openings">All openings A–Z</a>
        </nav>
