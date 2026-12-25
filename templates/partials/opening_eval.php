<?php
/**
 * Stockfish's evaluation of the line's final position (EngineEval, computed
 * on the server by tools/engine-eval.php), at the end of the Lichess statistics
 * column. Nothing until the position has been evaluated.
 * Included by templates/partials/opening_stats.php, in the page's scope.
 *
 * @var array<string, mixed> $o         the opening
 * @var array{white: int, black: int, draws: int, top_moves: list<array<string, mixed>>, cached_at: mixed, fresh: bool}|null $stats     its cached Lichess numbers
 * @var int        $statsTotal  games in them
 */
$eval = EngineEval::forFen((string) ($o['fen'] ?? ''));
if ($eval):
    $score = EngineEval::scoreText($eval);
    $lean  = $eval['mate'] !== null ? $eval['mate'] : ($eval['cp'] >= 30 ? 1 : ($eval['cp'] <= -30 ? -1 : 0));
    $practice = $stats !== null && $statsTotal > 0 ? EngineEval::practice($eval, $stats) : null;
    ?>
            <section class="engine-eval" aria-labelledby="engine-eval-title">
                <h2 id="engine-eval-title" class="engine-eval-title">Engine evaluation</h2>
                <p class="engine-eval-score">
                    <span class="engine-eval-num" data-lean="<?= $lean > 0 ? 'white' : ($lean < 0 ? 'black' : 'equal') ?>"><?= e($score) ?></span>
                    <?= e(EngineEval::verdict($eval)) ?>
                </p>
                <?php if ($practice !== null): ?><p class="engine-eval-practice"><?= e($practice) ?></p><?php endif; ?>
                <p class="engine-eval-line">Best play: <span class="engine-eval-pv"><?= e(EngineEval::lineText((string) $o['fen'], $eval['pv'])) ?></span></p>
                <p class="engine-eval-src"><small><?= e($eval['engine']) ?>, depth <?= (int) $eval['depth'] ?>,
                    after the line's last move. Scores are in pawns, from White's side.</small></p>
            </section>
<?php endif; ?>
