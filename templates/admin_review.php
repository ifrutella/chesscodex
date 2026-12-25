<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
/** @var array  $submission */
/** @var array<string, mixed>|null $opening   Current opening (for side-by-side diff). */
$baseEsc = e($baseUrl);
$csrf    = e(Auth::csrfToken());
$s       = $submission;
// Problem reports come through the same form, marked by Routes::apiSuggest();
// they are read, never published.
$isReport = str_starts_with((string) $s['markdown'], Submissions::REPORT_MARK);

$pd = new Parsedown();
$pd->setSafeMode(true); // submissions come from public users
$renderedNew = $pd->text((string) $s['markdown']);

$currentMd  = (string) ($opening['description'] ?? '');
$renderedCur = $currentMd !== '' ? $pd->text($currentMd) : '';

ob_start();
?>
<div class="admin-page admin-review">
    <p><a href="<?= $baseEsc ?>/admin">← Back to dashboard</a></p>

    <h1><?= $isReport ? 'Problem report' : 'Review submission' ?> #<?= (int) $s['id'] ?></h1>

    <dl class="admin-fields">
        <dt>Opening</dt>
        <dd>
            <span class="eco-tag"><?= e($s['eco']) ?></span>
            <a href="<?= $baseEsc ?>/openings/<?= e($s['opening_slug']) ?>" target="_blank" rel="noopener">
                <?= e($s['opening_name']) ?> ↗
            </a>
        </dd>
        <dt>Status</dt>
        <dd><strong><?= e($s['status']) ?></strong></dd>
        <dt>Submitted</dt>
        <dd><?= e($s['created_at']) ?> (IP <?= e($s['ip_address'] ?? '—') ?>)</dd>
        <dt>Author</dt>
        <dd><?= e($s['author_name'] ?? '(anonymous)') ?><?php if (!empty($s['author_email'])): ?> · <?= e($s['author_email']) ?><?php endif; ?></dd>
    </dl>

    <h2>Current and submitted</h2>
    <div class="admin-diff">
        <div class="admin-diff-col">
            <h3 class="admin-diff-heading">
                Current
                <?php if ($currentMd === ''): ?>
                    <span class="admin-diff-empty">empty</span>
                <?php else: ?>
                    <span class="admin-diff-meta"><?= number_format(mb_strlen($currentMd)) ?> chars</span>
                <?php endif; ?>
            </h3>
            <div class="description-body admin-rendered">
                <?php if ($renderedCur === ''): ?>
                    <p class="admin-diff-empty-body"><em>No description yet.</em></p>
                <?php else: ?>
                    <?= $renderedCur ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="admin-diff-col admin-diff-col-new">
            <h3 class="admin-diff-heading">
                Submitted
                <span class="admin-diff-meta"><?= number_format(mb_strlen((string) $s['markdown'])) ?> chars</span>
            </h3>
            <div class="description-body admin-rendered"><?= $renderedNew ?></div>
        </div>
    </div>

    <details class="admin-raw-details">
        <summary>Raw markdown (submitted)</summary>
        <pre class="admin-raw"><?= e($s['markdown']) ?></pre>
    </details>
    <?php if ($currentMd !== ''): ?>
        <details class="admin-raw-details">
            <summary>Raw markdown (current)</summary>
            <pre class="admin-raw"><?= e($currentMd) ?></pre>
        </details>
    <?php endif; ?>

    <?php if ($s['status'] === 'pending'): ?>
        <h2>Actions</h2>
        <p>Accepting only marks the suggestion. The text goes live after it is copied into <code>db/descriptions/&lt;slug&gt;.md</code>.</p>
        <div class="admin-actions">
            <?php if (!$isReport): ?>
            <form method="post" action="<?= $baseEsc ?>/admin/review/<?= (int) $s['id'] ?>/accept">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <label>Optional reviewer note<input type="text" name="notes" maxlength="255"></label>
                <button type="submit" class="admin-btn-accept">Accept</button>
            </form>
            <?php endif; ?>
            <form method="post" action="<?= $baseEsc ?>/admin/review/<?= (int) $s['id'] ?>/reject">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <label><?= $isReport ? 'Optional note (what you fixed)' : 'Optional reason for rejection' ?><input type="text" name="notes" maxlength="255"></label>
                <button type="submit" class="<?= $isReport ? 'admin-btn-neutral' : 'admin-btn-reject' ?>"><?= $isReport ? 'Close the report' : 'Reject' ?></button>
            </form>
        </div>
    <?php else: ?>
        <p class="admin-resolved">
            Already reviewed: <strong><?= e($s['status']) ?></strong>
            on <?= e($s['reviewed_at']) ?>
            <?php if (!empty($s['review_notes'])): ?>
                <br>Notes: <em><?= e($s['review_notes']) ?></em>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</div>
<?php
$body = ob_get_clean();
$title = 'Review submission · Caissa Codex';
$noindex = true;
require __DIR__ . '/layout.php';
