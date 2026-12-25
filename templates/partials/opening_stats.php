<?php
/**
 * An opening page's Lichess statistics: the result bar and the table of
 * next moves (second column beside the board on a wide screen).
 * Included by templates/opening.php, in its scope (all its variables).
 *
 * @var array<string, mixed> $o
 * @var int        $plies       the line's length in plies
 * @var string     $lastMoveText the line's last move, "3. Bf4"
 * @var array{white: int, black: int, draws: int, top_moves: list<array<string, mixed>>, cached_at: mixed, fresh: bool}|null $stats       cached Lichess numbers
 * @var int        $statsTotal  games in them
 * @var list<array{0: string, 1: int, 2: string, 3: string, 4: string}> $statsRows   the next moves
 * @var string     $wPct
 * @var string     $dPct
 * @var string     $bPct
 * @var Closure(string, string, string): string $barLabel
 */
?>
        <?php
        // "3…" or "4. ": the number in front of the next move from this position.
        $nextMoveNo = (intdiv($plies, 2) + 1) . ($plies % 2 === 0 ? '. ' : '…');
        $pctsText   = static fn (string $w, string $d, string $b): string =>
            round((float) $w) . ' / ' . round((float) $d) . ' / ' . round((float) $b);
        $updated    = static fn (string $at): string => $at !== '' && ($ts = strtotime($at)) ? date('M j, Y', $ts) : '';
        ?>
        <section class="opening-stats" id="opening-stats" aria-busy="<?= $stats ? 'false' : 'true' ?>" aria-live="polite"
                 data-stats="<?= $stats ? ($stats['fresh'] ? 'fresh' : 'stale') : 'none' ?>">
            <h2><?= e(t('opening.stats.title')) ?></h2>
            <?php if ($lastMoveText !== ''): /* app.js shows it while the board is away from the line's last position */ ?>
            <p class="stats-elsewhere" id="stats-elsewhere" hidden>These numbers are for the position after
                <?= e($lastMoveText) ?>, the line's last move.
                <button type="button" id="stats-back">Back to <?= e($lastMoveText) ?></button></p>
            <?php endif; ?>
            <?php if ($stats && $statsTotal === 0): ?>
                <p class="stats-status" data-state="empty"><?= e(t('opening.stats.no_games')) ?></p>
            <?php elseif ($stats): ?>
                <p class="stats-status" data-state="done" hidden></p>
            <?php else: ?>
                <p class="stats-status" data-state="loading"><?= e(t('opening.stats.loading')) ?></p>
            <?php endif; ?>
            <div class="stats-bar" role="img"<?= $statsTotal > 0 ? ' aria-label="' . e($barLabel($wPct, $dPct, $bPct)) . '" title="' . e($barLabel($wPct, $dPct, $bPct)) . '"' : ' hidden' ?>>
                <span class="stats-bar-w" style="width:<?= $wPct ?>%"></span>
                <span class="stats-bar-d" style="width:<?= $dPct ?>%"></span>
                <span class="stats-bar-b" style="width:<?= $bPct ?>%"></span>
            </div>
            <p class="stats-totals"<?= $statsTotal > 0 ? '' : ' hidden' ?>><?php if ($statsTotal > 0): ?><?= number_format($statsTotal) ?> games: White <?= $wPct ?>% / Draw <?= $dPct ?>% / Black <?= $bPct ?>%<?php endif; ?></p>
            <table class="stats-moves"<?= $statsTotal > 0 && $statsRows ? '' : ' hidden' ?>>
                <caption class="stats-moves-caption">The moves played next. Pick one to see it on the board.</caption>
                <thead>
                    <tr><th>Next move</th><th>Games</th><th><span class="th-long">White / Draw / Black</span><span class="th-short">W / D / B</span></th></tr>
                </thead>
                <tbody><?php foreach ($statsTotal > 0 ? $statsRows : [] as [$san, $mt, $mw, $md, $mb]):
                    $next = $nextLines[$san] ?? null; ?>
                    <tr>
                        <td class="stats-move">
                            <button type="button" class="stats-move-btn" data-san="<?= e($san) ?>"
                                    title="Show <?= e($nextMoveNo . $san) ?> on the board"><?= e($nextMoveNo . $san) ?></button>
                            <?php if ($next): ?><a class="stats-move-line" href="<?= e($next['url']) ?>"><?= e($next['name']) ?></a><?php endif; ?>
                        </td>
                        <td><span class="n-long"><?= number_format($mt) ?></span><span class="n-short"><?= e(Rankings::compact((int) $mt)) ?></span></td>
                        <td><div class="stats-bar inline" role="img" aria-label="<?= e($barLabel($mw, $md, $mb)) ?>" title="<?= e($barLabel($mw, $md, $mb)) ?>"><span class="stats-bar-w" style="width:<?= $mw ?>%"></span><span class="stats-bar-d" style="width:<?= $md ?>%"></span><span class="stats-bar-b" style="width:<?= $mb ?>%"></span></div>
                            <span class="stats-pcts" aria-hidden="true"><?= $pctsText($mw, $md, $mb) ?></span></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table>
            <p class="stats-attribution"<?= $statsTotal > 0 ? '' : ' hidden' ?>><small><?= e(t('opening.stats.attribution')) ?> <span class="stats-cached-at"><?= $stats !== null && $statsTotal > 0 ? e($updated((string) $stats['cached_at'])) : '' ?></span></small></p>
            <?php /* Stockfish's evaluation closes this column, so "By rating" sits right under the board. */ ?>
            <?php require __DIR__ . '/opening_eval.php'; ?>
        </section>
