<?php
/** @var array $opening */
/** @var string $baseUrl */
/** @var string $siteUrl */
ob_start();

$o = $opening;
$baseEsc = e($baseUrl);

$island = [
    'pgn'             => $o['pgn_moves'],
    'name'            => $o['name'],
    'eco'             => $o['eco'],
    'slug'            => $o['slug'],
    // Versioned like every other asset: the file is served "immutable".
    'stockfishJsUrl'  => $baseUrl . '/vendor/stockfish.js?v=' . substr((string) @hash_file('xxh3', __DIR__ . '/../vendor/stockfish.js'), 0, 8),
    'stockfishWasmUrl' => $baseUrl . '/vendor/stockfish.wasm',
    'openingUrl'      => $baseUrl . '/openings/' . $o['slug'],
    'i18n'            => [
        'thinking'  => t('play.engine.thinking'),
        'ready'     => t('play.engine.ready'),
        'failed'    => t('play.engine.failed'),
        'turn_you'  => t('play.turn.you'),
        'turn_engine'=> t('play.turn.engine'),
        'white'     => t('play.color.white'),
        'black'     => t('play.color.black'),
        'r_check'   => t('play.result.checkmate'),
        'r_stale'   => t('play.result.stalemate'),
        'r_repeat'  => t('play.result.repetition'),
        'r_material'=> t('play.result.material'),
        'r_draw'    => t('play.result.draw'),
        'r_resigned'=> t('play.result.resigned'),
    ],
];
?>
<article class="play">
    <header class="play-header">
        <span class="eco-tag"><?= e($o['eco']) ?></span>
        <h1><?= e(t('play.h1', ['name' => Opening::article($o['name']) . $o['name']])) ?></h1>
        <p class="parent-link">
            <a href="<?= $baseEsc . e('/openings/' . $o['slug']) ?>"><?= e(t('play.back')) ?></a>
        </p>
    </header>

    <div class="play-color-pick" role="group" aria-label="Pick your color">
        <span class="play-color-pick-label">Play as:</span>
        <button type="button" class="play-color-btn is-active" data-play-color="white" aria-pressed="true">
            <span class="play-color-piece" aria-hidden="true">&#9817;&#xFE0E;</span> White
        </button>
        <button type="button" class="play-color-btn" data-play-color="black" aria-pressed="false">
            <span class="play-color-piece" aria-hidden="true">&#9823;&#xFE0E;</span> Black
        </button>
    </div>
    <p class="play-level-link"><a href="#play-status">Stockfish level: <span id="play-level-now"><?= e(t('play.diff.casual')) ?>, ~1500 Elo</span></a></p>

    <div class="play-grid">
        <div class="play-board-wrap">
            <div id="play-board" class="opening-board"></div>
            <div class="play-status-line">
                <p class="play-turn" aria-live="polite"></p>
                <p class="play-result" hidden role="status" aria-live="assertive"></p>
            </div>
            <div class="board-controls">
                <button id="play-new" type="button"><?= e(t('play.button.new')) ?></button>
                <button id="play-undo" type="button"><?= e(t('play.button.undo')) ?></button>
                <button id="play-flip" type="button"><?= e(t('play.button.flip')) ?></button>
                <button id="play-resign" type="button"><?= e(t('play.button.resign')) ?></button>
            </div>
            <?php $moveInputId = 'play-move'; require __DIR__ . '/partials/move_input.php'; ?>
        </div>

        <aside class="play-sidebar">
            <section class="play-game" id="play-game">
                <h2><?= e(t('play.game')) ?></h2>
                <p class="play-eval" hidden></p>
                <label class="play-eval-toggle"><input type="checkbox" id="play-show-eval"> Show the engine's evaluation</label>
                <ol id="play-moves" class="move-list" aria-label="<?= e(t('play.game')) ?>"></ol>
                <p class="play-export">
                    <button type="button" id="play-copy-pgn">Copy PGN</button>
                    <a id="play-lichess" href="https://lichess.org/analysis" target="_blank" rel="noopener">Analyze on Lichess ↗</a>
                </p>
            </section>

            <section class="play-status" id="play-status">
                <h2><?= e(t('play.engine')) ?></h2>
                <p class="play-engine-state" data-state="loading" aria-live="polite"><?= e(t('play.engine.loading')) ?></p>
                <p class="play-current-level" id="play-current-level">
                    <?= e(t('play.difficulty')) ?>
                    <strong class="play-current-level-name"><?= e(t('play.diff.casual')) ?></strong>
                    <span class="play-current-level-elo"><?= e(t('play.difficulty.elo', ['elo' => '~1500'])) ?></span>
                </p>
                <div class="play-difficulty" id="play-difficulty" role="radiogroup" aria-label="Engine difficulty">
                    <button type="button" role="radio" aria-checked="false" tabindex="-1" data-level="0"  data-mt="100"  data-novice="1" data-name="<?= e(t('play.diff.novice')) ?>"       data-elo="~600"  data-desc="<?= e(t('play.diff.novice.desc')) ?>">
                        <span class="diff-name"><?= e(t('play.diff.novice')) ?></span>
                        <span class="diff-elo">~600</span>
                    </button>
                    <button type="button" role="radio" aria-checked="false" tabindex="-1" data-level="0"  data-mt="200"  data-name="<?= e(t('play.diff.beginner')) ?>"     data-elo="~1100" data-desc="<?= e(t('play.diff.beginner.desc')) ?>">
                        <span class="diff-name"><?= e(t('play.diff.beginner')) ?></span>
                        <span class="diff-elo">~1100</span>
                    </button>
                    <button type="button" role="radio" aria-checked="true" tabindex="0" data-level="5"  data-mt="500"  data-name="<?= e(t('play.diff.casual')) ?>"       data-elo="~1500" data-desc="<?= e(t('play.diff.casual.desc')) ?>">
                        <span class="diff-name"><?= e(t('play.diff.casual')) ?></span>
                        <span class="diff-elo">~1500</span>
                    </button>
                    <button type="button" role="radio" aria-checked="false" tabindex="-1" data-level="10" data-mt="1000" data-name="<?= e(t('play.diff.intermediate')) ?>" data-elo="~1900" data-desc="<?= e(t('play.diff.intermediate.desc')) ?>">
                        <span class="diff-name"><?= e(t('play.diff.intermediate')) ?></span>
                        <span class="diff-elo">~1900</span>
                    </button>
                    <button type="button" role="radio" aria-checked="false" tabindex="-1" data-level="15" data-mt="1500" data-name="<?= e(t('play.diff.strong')) ?>"       data-elo="~2300" data-desc="<?= e(t('play.diff.strong.desc')) ?>">
                        <span class="diff-name"><?= e(t('play.diff.strong')) ?></span>
                        <span class="diff-elo">~2300</span>
                    </button>
                    <button type="button" role="radio" aria-checked="false" tabindex="-1" data-level="20" data-mt="2500" data-name="<?= e(t('play.diff.master')) ?>"       data-elo="~2700+" data-desc="<?= e(t('play.diff.master.desc')) ?>">
                        <span class="diff-name"><?= e(t('play.diff.master')) ?></span>
                        <span class="diff-elo">~2700+</span>
                    </button>
                </div>
                <p class="play-difficulty-desc" id="play-difficulty-desc"><?= e(t('play.diff.casual.desc')) ?></p>
            </section>

        </aside>
    </div>
</article>

<script type="application/json" id="play-data">
<?= json_encode($island, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?>
</script>
<script type="module" src="<?= $baseEsc ?>/public/play.min.js?v=<?= @filemtime(__DIR__ . '/../public/play.min.js') ?: 1 ?>"></script>
<?php
$body = ob_get_clean();
$needsBoard = true;
$title = t('play.title', ['name' => Opening::article($o['name']) . $o['name']]);
$description = t('play.description', ['name' => $o['name']]);
$noindex = true;
require __DIR__ . '/layout.php';
