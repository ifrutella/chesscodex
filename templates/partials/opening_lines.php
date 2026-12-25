<?php
/**
 * Variations, other lines from the same position, transpositions and the
 * whole sub-variation tree of an opening page.
 * Included by templates/opening.php, in its scope (all its variables).
 *
 * @var array<string, mixed> $o
 * @var array<string, mixed>|null $parent
 * @var list<array<string, mixed>> $children
 * @var int        $descendantCount
 * @var array{from: list<array{0: array<string, mixed>, 1: string}>, to: list<array{0: array<string, mixed>, 1: string}>} $trans         Opening::transpositions()
 * @var int        $plies
 * @var string     $baseUrl
 * @var string     $baseEsc
 * @var Closure(string, ?string): string $opening_short_name
 * @var Closure(string, ?string): string $opening_crumb
 */
?>
    <?php
    // A variation's label under this line: its name without the part this
    // page's name already says — or, when Lichess gives it this very name, the
    // moves that make it different ("6. Bg5"). The meta is the move(s) from
    // this position that reach it.
    $variationLabel = static function (array $c, string $underName, int $fromPly) use ($opening_crumb): array {
        $moves = Opening::movesFrom((string) $c['pgn_moves'], $fromPly);
        $label = $opening_crumb((string) $c['name'], $underName);
        if ((string) $c['name'] === $underName) {
            $parts = preg_split('/: |, /', (string) $c['name']) ?: [(string) $c['name']];
            $label = (string) end($parts);
        }
        return [$label, $moves];
    };
    ?>
    <?php if ($children): ?>
    <?php $pageSize = 20; $needsToggle = count($children) > $pageSize; ?>
    <section class="opening-children" data-children-collapsed="<?= $needsToggle ? '1' : '0' ?>">
        <h2><?= e(t('opening.variations', ['count' => count($children)])) ?></h2>
        <ul class="child-list">
            <?php foreach ($children as $i => $c):
                [$childLabel, $childMoves] = $variationLabel($c, (string) $o['name'], $plies);
            ?>
                <li<?= ($needsToggle && $i >= $pageSize) ? ' class="is-overflow" hidden' : '' ?>>
                    <a href="<?= e($baseUrl . '/openings/' . $c['slug']) ?>"
                       title="<?= e($c['name'] . ' (' . $c['eco'] . ')') ?>">
                        <span class="eco-tag"><?= e($c['eco']) ?></span>
                        <span class="child-list-name"><?= e($childLabel) ?></span>
                        <?php if ($childMoves !== ''): ?>
                            <span class="child-list-plies"><?= e(Opening::keepNumbers($childMoves)) ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($needsToggle): ?>
            <button type="button" class="children-toggle"
                data-show-text="<?= e(t('opening.variations.show', ['count' => count($children)])) ?>"
                data-hide-text="<?= e(t('opening.variations.hide')) ?>">
                <?= e(t('opening.variations.show', ['count' => count($children)])) ?>
            </button>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if (!empty($siblings) && $parent): ?>
    <section class="opening-related">
        <h2>Other lines from the same position</h2>
        <p class="opening-related-lede">Instead of <?= e($movesFromParent = Opening::movesFrom((string) $o['pgn_moves'], (int) $parent['move_count'])) ?>,
            the position after
            <a href="<?= e($baseUrl . '/openings/' . $parent['slug']) ?>"><?= e($parent['name']) ?></a>
            also goes on to:</p>
        <ul class="child-list opening-related-list">
            <?php foreach ($siblings as $sib):
                [$sibLabel, $sibMoves] = $variationLabel($sib, (string) $parent['name'], (int) $parent['move_count']);
                // A sister line of another opening keeps its whole name.
                if (Opening::family((string) $sib['name']) !== Opening::family((string) $parent['name'])) $sibLabel = (string) $sib['name'];
            ?>
                <li>
                    <a href="<?= e($baseUrl . '/openings/' . $sib['slug']) ?>"
                       title="<?= e($sib['name'] . ' (' . $sib['eco'] . ')') ?>">
                        <span class="eco-tag"><?= e($sib['eco']) ?></span>
                        <span class="child-list-name"><?= e($sibLabel) ?></span>
                        <?php if ($sibMoves !== ''): ?>
                            <span class="child-list-plies"><?= e($sibMoves) ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <?php
    // Other move orders into this position, and moves from it into other named lines.
    $moveAt  = static fn (int $ply, string $san): string => (intdiv($ply, 2) + 1) . ($ply % 2 === 0 ? '. ' : '…') . $san;
    ?>
    <?php if ($trans['from'] || $trans['to']): ?>
    <section class="opening-transpositions">
        <h2>Transpositions</h2>
        <?php foreach (['from' => 'This position is also reached from these lines, by another move order:',
                        'to'   => 'From here, a move transposes into another named line:'] as $dir => $lede):
            if (!$trans[$dir]) continue; ?>
            <p class="opening-related-lede"><?= e($lede) ?></p>
            <ul class="child-list">
                <?php foreach ($trans[$dir] as [$t, $san]):
                    // The move is played from the "from" line's position.
                    $move = $moveAt($dir === 'from' ? (int) $t['move_count'] : $plies, (string) $san); ?>
                    <li>
                        <a href="<?= e($baseUrl . '/openings/' . $t['slug']) ?>">
                            <span class="eco-tag"><?= e($t['eco']) ?></span>
                            <span class="child-list-name"><?= e($t['name']) ?></span>
                            <span class="child-list-plies"><?= $dir === 'from' ? 'then ' : 'after ' ?><?= e($move) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($descendantCount > count($children)): ?>
    <?php $subtreeLazy = empty($descendants); ?>
    <section class="opening-subtree">
        <details<?= $subtreeLazy ? ' data-lazy="' . (int) $o['id'] . '"'
                     . ' data-api="' . $baseEsc . '/api/subtree/"'
                     . ' data-href="' . $baseEsc . e('/openings/') . '"' : '' ?>
                 data-parent-depth="<?= (int) $o['depth'] ?>">
            <summary>
                <span class="opening-subtree-icon" aria-hidden="true">&#9660;</span>
                All <?= (int) $descendantCount ?> named lines that continue from here
            </summary>
            <?php if ($descendantCount >= 20): ?>
                <input type="search" class="opening-subtree-filter" placeholder="Filter these <?= (int) $descendantCount ?> lines by name or ECO code"
                       aria-label="Filter the lines" autocomplete="off" spellcheck="false">
                <p class="opening-subtree-none" hidden>No line matches.</p>
            <?php endif; ?>
            <?php if ($subtreeLazy): ?>
                <p class="opening-subtree-status" data-state="idle" aria-live="polite">
                    <span class="opening-subtree-status-text">Loading sub-variations…</span>
                </p>
                <ul class="opening-subtree-list" hidden aria-busy="true"></ul>
            <?php else: ?>
                <?php
                // Build a quick lookup so each row can ask "what's my parent's
                // name?" and strip the redundant prefix.
                $nameById = [(int) $o['id'] => (string) $o['name']];
                foreach ($descendants as $d) {
                    $nameById[(int) $d['id']] = (string) $d['name'];
                }
                ?>
                <ul class="opening-subtree-list">
                    <?php foreach ($descendants as $d):
                        $parentName = $nameById[(int) $d['parent_id']] ?? null;
                        $display    = $opening_short_name((string) $d['name'], $parentName);
                        // Same name as its parent: the last part of it, like the Variations list.
                        if ((string) $d['name'] === $parentName) {
                            $nameParts = preg_split('/: |, /', (string) $d['name']) ?: [(string) $d['name']];
                            $display   = (string) end($nameParts);
                        }
                    ?>
                        <li style="--depth-indent: <?= max(0, (int) $d['depth'] - (int) $o['depth'] - 1) ?>;">
                            <a href="<?= $baseEsc . e('/openings/' . $d['slug']) ?>"
                               title="<?= e($d['name']) ?>">
                                <span class="eco-tag"><?= e($d['eco']) ?></span>
                                <span class="opening-subtree-name"><?= e($display) ?></span>
                                <span class="opening-subtree-plies"><?= Opening::movesLabel((int) $d['move_count']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </details>
    </section>
    <?php endif; ?>
