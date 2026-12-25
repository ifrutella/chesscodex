<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
/** @var array  $pending */
/** @var array  $counts */
/** @var array  $filters       Search filters from $_GET */
/** @var string|null $flash */
$baseEsc = e($baseUrl);
$csrf    = e(Auth::csrfToken());
ob_start();
?>
<div class="admin-page">
    <header class="admin-header">
        <h1>Admin</h1>
        <div class="admin-meta">
            <span>Pending: <strong><?= (int) $counts['pending'] ?></strong></span>
            <span>Accepted: <?= (int) $counts['accepted'] ?></span>
            <span>Rejected: <?= (int) $counts['rejected'] ?></span>
            <form method="post" action="<?= $baseEsc ?>/admin/logout" class="admin-logout">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <button type="submit">Log out</button>
            </form>
        </div>
    </header>

    <?php if (!empty($flash)): ?>
        <p class="admin-flash admin-flash-ok"><?= e($flash) ?></p>
    <?php endif; ?>

    <p>Visits: <a href="https://dash.cloudflare.com/?to=/:account/web-analytics" rel="noopener">Cloudflare Web Analytics</a>.</p>

    <h2>Submissions</h2>
    <form method="get" action="<?= $baseEsc ?>/admin" class="admin-filters">
        <label>
            Status
            <select name="status">
                <?php foreach (['pending', 'accepted', 'rejected', ''] as $s):
                    $label = $s === '' ? 'all' : $s;
                ?>
                    <option value="<?= e($s) ?>"<?= ($filters['status'] ?? 'pending') === $s ? ' selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Opening
            <input type="search" name="opening_q" placeholder="name or slug…"
                   value="<?= e((string) ($filters['opening_q'] ?? '')) ?>">
        </label>
        <label>
            Author
            <input type="search" name="author_q" placeholder="name or email…"
                   value="<?= e((string) ($filters['author_q'] ?? '')) ?>">
        </label>
        <label>
            Since
            <input type="date" name="since"
                   value="<?= e((string) ($filters['since'] ?? '')) ?>">
        </label>
        <button type="submit">Filter</button>
        <a class="admin-filter-reset" href="<?= $baseEsc ?>/admin">Reset</a>
    </form>
    <?php if (empty($pending)): ?>
        <?php $filtered = ($filters['status'] ?? 'pending') !== 'pending' || ($filters['opening_q'] ?? '') !== '' || ($filters['author_q'] ?? '') !== '' || ($filters['since'] ?? '') !== ''; ?>
        <p class="admin-empty"><?= $filtered ? 'No submissions match these filters.' : 'No pending submissions.' ?></p>
    <?php else: ?>
        <form method="post" action="<?= $baseEsc ?>/admin/bulk" class="admin-bulk-form" id="admin-bulk-form">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <div class="admin-bulk-bar">
                <label class="admin-bulk-checkall">
                    <input type="checkbox" id="admin-bulk-checkall">
                    Select all
                </label>
                <span class="admin-bulk-selected" id="admin-bulk-selected">0 selected</span>
                <button type="submit" name="bulk_accept" value="1" class="admin-btn-accept" disabled
                        data-confirm="Accept selected submissions? They are only marked accepted; the descriptions stay as they are.">
                    Bulk accept
                </button>
                <button type="submit" name="bulk_reject" value="1" class="admin-btn-reject" disabled
                        data-confirm="Reject selected submissions?">
                    Bulk reject
                </button>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="admin-cell-check"></th>
                        <th>When</th>
                        <th>Opening</th>
                        <th>Author</th>
                        <th>Preview</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pending as $s): ?>
                    <tr>
                        <td class="admin-cell-check">
                            <input type="checkbox" name="ids[]" value="<?= (int) $s['id'] ?>"
                                   class="admin-bulk-check" aria-label="Select submission #<?= (int) $s['id'] ?>">
                        </td>
                        <td><?= e($s['created_at']) ?></td>
                        <td>
                            <span class="eco-tag"><?= e($s['eco']) ?></span>
                            <?= e($s['opening_name']) ?>
                        </td>
                        <td><?= e($s['author_name'] ?? '—') ?></td>
                        <td class="admin-preview">
                            <?= e(mb_substr($s['markdown'], 0, 120)) ?><?php if (mb_strlen($s['markdown']) > 120) echo '…'; ?>
                        </td>
                        <td><a class="admin-review-link" href="<?= $baseEsc ?>/admin/review/<?= (int) $s['id'] ?>">Review →</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </form>
    <?php endif; ?>
</div>

<script type="module" src="<?= $baseEsc ?>/public/admin.min.js?v=<?= @filemtime(__DIR__ . '/../public/admin.min.js') ?: 1 ?>"></script>
<?php
$body = ob_get_clean();
$title = 'Admin dashboard · Caissa Codex';
$noindex = true;
require __DIR__ . '/layout.php';
