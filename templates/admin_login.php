<?php
/** @var string $baseUrl */
/** @var string $siteUrl */
/** @var string|null $error */
$baseEsc = e($baseUrl);
ob_start();
?>
<div class="admin-login">
    <h1>Admin login</h1>
    <?php if (!empty($error)): ?>
        <p class="admin-error"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $baseEsc ?>/admin/login" autocomplete="off">
        <label>
            Username
            <input type="text" name="username" required autofocus autocomplete="username">
        </label>
        <label>
            Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit">Log in</button>
    </form>
</div>
<?php
$body = ob_get_clean();
$title = 'Admin login · Caissa Codex';
$noindex = true;
require __DIR__ . '/layout.php';
