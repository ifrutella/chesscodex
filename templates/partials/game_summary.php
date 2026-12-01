<?php
/**
 * The end-of-day box of a daily game, filled by renderSummary() in
 * public/lib/game-ui.js once the five questions are answered.
 *
 * @var string $summaryId id of the box; its heading is "<id>-title"
 * @var string $otherGame link (HTML) to the other daily game
 */
$sumId = htmlspecialchars($summaryId, ENT_QUOTES, 'UTF-8');
?>
<section class="game-summary" id="<?= $sumId ?>" hidden>
    <h2 id="<?= $sumId ?>-title" tabindex="-1">Today's score: <span data-summary="total"></span></h2>
    <ol class="game-summary-rows" data-summary="rows"></ol>
    <p class="game-summary-alltime" data-summary="alltime"></p>
    <p class="game-summary-copy">
        <button type="button" class="game-btn" data-summary="copy">Copy result</button>
        <span class="game-copied" role="status" data-summary="copied"></span>
    </p>
    <p class="game-summary-next">The next five come out at midnight UTC. Until then you can <?= $otherGame ?>.</p>
</section>
