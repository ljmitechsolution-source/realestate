<header class="topbar">
    <button class="icon-button" id="sidebarToggle" type="button" aria-label="Toggle sidebar">&#9776;</button>
    <div class="topbar-actions">
        <span class="branch-name"><?= e($_SESSION['current_branch_name'] ?? 'Main Branch') ?></span>
        <span class="user-name"><?= e(current_user()['full_name'] ?? 'User') ?></span>
        <a href="<?= e(BASE_PATH) ?>/logout.php" class="button button-ghost">Logout</a>
    </div>
</header>
