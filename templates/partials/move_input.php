<?php
/**
 * The "Your move" text field under a board: the keyboard way to play a move.
 * Disabled until the page script (public/lib/move-input.js) switches it on.
 *
 * @var string $moveInputId id prefix, unique on the page
 */
$miId = e($moveInputId);
?>
<form class="move-input" id="<?= $miId ?>-form" autocomplete="off" novalidate>
    <label for="<?= $miId ?>"><?= e(t('board.move.label')) ?></label>
    <input type="text" id="<?= $miId ?>" name="move" disabled aria-describedby="<?= $miId ?>-hint"
           placeholder="<?= e(t('board.move.placeholder')) ?>"
           autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="go">
    <p class="move-input-hint" id="<?= $miId ?>-hint"><?= e(t('board.move.hint')) ?></p>
    <p class="move-input-msg" id="<?= $miId ?>-msg" role="status" aria-live="polite"></p>
    <?php /* What happens on the board without the visitor's move (the other side's
             replies, a hint, a solution), for screen readers: to them the board is an image. */ ?>
    <p class="visually-hidden" id="<?= $miId ?>-said" aria-live="polite"></p>
</form>
