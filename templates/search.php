<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
/** @var string $nameQuery                          the ?q= text, '' without one */
/** @var list<array<string, mixed>> $nameMatches    every name that matches it, best first */
ob_start();
$baseEsc = e($baseUrl);
?>
<article class="search">
    <header class="search-header">
        <h1><?= e(t('search.h1')) ?></h1>
        <p class="lede"><?= e(t('search.lede')) ?></p>
        <?php
        $nameSearchId = 'search-name';
        $nameSearchLabel = 'By name or ECO code';
        $nameSearchValue = $nameQuery;
        require __DIR__ . '/partials/name_search.php';
        ?>
    </header>

    <?php if ($nameQuery !== ''):
        $nameTotal = count($nameMatches);
        $nameQuoted = '“' . e($nameQuery) . '”'; ?>
        <section class="search-names" aria-labelledby="search-names-title">
            <h2 id="search-names-title"><?= $nameTotal === 0 ? 'No openings match ' . $nameQuoted
                : number_format($nameTotal) . ($nameTotal === 1 ? ' opening matches ' : ' openings match ') . $nameQuoted ?></h2>
            <?php if ($nameTotal === 0): ?>
                <p>Try fewer words, or identify the opening from its moves below.</p>
                <p>Other pages:
                    <?php foreach ([
                        '/games' => 'Games and puzzles',
                        '/train' => 'Opening trainer',
                        '/gambits' => 'Chess gambits',
                        '/best-openings-for-white/beginners' => 'Best openings for beginners as White',
                        '/best-openings-for-black/beginners' => 'Best openings for beginners as Black',
                    ] as $href => $label): ?><?= $href === '/games' ? '' : ', ' ?><a href="<?= $baseEsc . e($href) ?>"><?= e($label) ?></a><?php endforeach; ?>.
                </p>
            <?php elseif ($nameTotal > 200): ?>
                <p>The first 200 are listed. Add a word to shorten the list.</p>
            <?php endif; ?>
            <ul class="child-list">
                <?php foreach (array_slice($nameMatches, 0, 200) as $m): ?>
                    <li>
                        <a href="<?= $baseEsc . e('/openings/' . $m['slug']) ?>">
                            <span class="eco-tag"><?= e($m['eco']) ?></span>
                            <span class="child-list-name"><?= e($m['name']) ?></span>
                            <span class="child-list-plies"><?= Opening::movesLabel((int) $m['move_count']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php /* One tool for moves: the board and the paste box feed the same lookup,
             and its answer sits between them. FEN search folds away under it. */ ?>
    <section class="identify" aria-labelledby="identify-title">
        <h2 class="identify-title" id="identify-title">Or identify it from the moves</h2>
        <div class="identify-grid">
            <div class="search-board-wrap">
                <?php /* One column (phone): the answer in a line above the board; the card is a screen below. */ ?>
                <p class="search-match-line" id="search-match-line" aria-hidden="true"><?= e(t('search.empty')) ?></p>
                <div id="search-board" class="opening-board"></div>
                <div class="board-controls">
                    <button id="search-undo" type="button"><?= e(t('search.board.undo')) ?></button>
                    <button id="search-reset" type="button"><?= e(t('search.board.reset')) ?></button>
                    <span class="board-hint"><?= e(t('search.board.hint')) ?></span>
                </div>
            </div>

            <div class="identify-side">
                <section class="search-result" id="search-result" data-state="empty" aria-live="polite">
                    <h3><?= e(t('search.match')) ?></h3>
                    <p class="search-empty"><?= e(t('search.empty')) ?></p>
                    <div class="search-match" hidden>
                        <a class="search-match-link" href="#">
                            <span class="eco-tag"></span>
                            <span class="search-match-name"></span>
                        </a>
                        <p class="search-match-meta"></p>
                    </div>
                    <p class="search-played" id="search-played-list" hidden></p>
                    <div class="search-continuations" id="search-continuations" hidden>
                        <h3><?= e(t('search.continuations')) ?></h3>
                        <ul class="child-list"></ul>
                    </div>
                </section>

                <form id="search-paste-form" class="identify-paste" autocomplete="off">
                    <label for="search-paste-input"><?= e(t('search.paste.label')) ?></label>
                    <textarea id="search-paste-input" rows="3" spellcheck="false"
                              aria-describedby="search-paste-hint"
                              placeholder="1. e4 c5 2. Nf3 d6 3. d4 cxd4 4. Nxd4 Nf6 5. Nc3 a6"></textarea>
                    <div class="identify-paste-row">
                        <small id="search-paste-hint"><?= e(t('search.paste.hint')) ?></small>
                        <button type="submit"><?= e(t('search.paste.find')) ?></button>
                    </div>
                    <p class="search-paste-status" id="search-paste-status" aria-live="polite" hidden></p>
                </form>

                <details class="identify-fen">
                    <summary><?= e(t('search.fen.label')) ?></summary>
                    <p class="search-fen-hint"><?= e(t('search.fen.hint')) ?></p>
                    <form id="search-fen-form" autocomplete="off">
                        <input type="text" id="search-fen-input"
                            placeholder="rnbqkbnr/pp1ppppp/8/2p5/4P3/8/PPPP1PPP/RNBQKBNR w KQkq c6 0 2"
                            aria-label="FEN string"
                            spellcheck="false">
                        <button type="submit"><?= e(t('search.fen.find')) ?></button>
                    </form>
                </details>
            </div>
        </div>
    </section>

    <?php
    // Worked examples: the moves open this page with them filled in, the name
    // goes straight to the opening.
    $examples = [
        ['1. e4 c5 2. Nf3 d6 3. d4 cxd4 4. Nxd4 Nf6 5. Nc3 a6', 'sicilian-defense-najdorf-variation', 'Sicilian Defense: Najdorf Variation', 'B90'],
        ['1. e4 e5 2. Nf3 Nc6 3. Bb5 a6', 'ruy-lopez-morphy-defense', 'Ruy Lopez: Morphy Defense', 'C70'],
        ['1. d4 Nf6 2. c4 e6 3. Nf3 d5 4. Nc3 Be7 5. Bg5 O-O 6. e3 Nbd7', 'queens-gambit-declined-orthodox-defense', "Queen's Gambit Declined: Orthodox Defense", 'D60'],
        ['1. e4 c6 2. d4 d5 3. e5', 'caro-kann-defense-advance-variation', 'Caro-Kann Defense: Advance Variation', 'B12'],
    ];
    $searchUrl = $baseUrl . '/search';
    ?>
    <section class="about-section search-about">
        <h2>What opening did I play?</h2>
        <p>
            Copy the moves of your game and paste them into the box above. Move numbers are optional,
            and a whole PGN from Lichess, chess.com or a database works too, headers and clock comments
            included. Or play the first moves on the board. The identifier names the opening and the
            deepest named line your game followed, shows its ECO code and the move with which your
            game left the named lines, and links to the line's page: how it scores in rated Lichess
            games (for the most-played lines also by rating band and in master games) and what
            Stockfish makes of the position.
        </p>
        <h2>How the identifier works</h2>
        <p>
            Every one of the <?= number_format(array_sum(Opening::countsByGroup())) ?> named lines in the Lichess chess-openings dataset is indexed by
            its moves. The identifier finds the longest named line that your moves begin with, so a
            game that leaves the named lines early still gets the name of the opening it started as,
            along with the move where it left them.
        </p>
        <p>
            Different move orders can reach the same position. Search by FEN to list every named
            line that arrives at a position, whatever the order of moves; the move counters and the
            en-passant field are ignored. The name search matches parts of names, with or without
            accents and apostrophes (<em>najdorf</em>, <em>grunfeld</em>, <em>kings indian</em>), forgives
            a typo, knows short names such as <em>QGD</em> and <em>KID</em>, and takes ECO codes such as
            <em>B20</em>.
        </p>
        <h2>Examples</h2>
        <ul class="search-examples">
            <?php foreach ($examples as [$moves, $slug, $name, $eco]): ?>
            <li>
                <a href="<?= e($searchUrl . '?moves=' . rawurlencode($moves)) ?>"><code><?= e($moves) ?></code></a>
                is the
                <a href="<?= e($baseUrl . '/openings/' . $slug) ?>"><?= e($name) ?></a>
                (<?= e($eco) ?>)
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
</article>

<script type="application/json" id="search-data">
<?= json_encode([
    'searchApiUrl'   => $baseUrl . '/api/search',
    'openingPathFmt' => $baseUrl . '/openings/{slug}',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?>
</script>
<script type="module" src="<?= $baseEsc ?>/public/search.min.js?v=<?= @filemtime(__DIR__ . '/../public/search.min.js') ?: 1 ?>"></script>
<?php
$body = ob_get_clean();
$needsBoard = true;
$title = t('search.title');
$description = t('search.lede');
// Indexable: it's the page for "which opening is this?" searches. Links with
// ?moves=… all point their canonical here.
$canonical = $siteUrl . $baseUrl . '/search';
$noindex = $nameQuery !== '';
$jsonLd = JsonLd::graph(
    JsonLd::webApp(t('search.h1'), $canonical, t('search.lede')),
    JsonLd::breadcrumbs($siteUrl . $baseUrl, [t('search.h1'), $canonical]),
);
require __DIR__ . '/layout.php';
