<aside class="sidebar" id="sidebar">
    <div class="brand">
        <img src="<?= e($logo) ?>" alt="<?= e($companyName) ?>">
        <span><?= e($companyName) ?></span>
    </div>
    <nav>
        <a href="<?= e(BASE_PATH) ?>/dashboard.php" data-module="dashboard">Dashboard</a>
        <?php if (has_permission('properties', 'view')): ?>
            <a href="<?= e(BASE_PATH) ?>/modules/properties/index.php" data-module="properties">Properties</a>
            <a href="<?= e(BASE_PATH) ?>/modules/projects/index.php" data-module="projects">Projects</a>
            <a href="<?= e(BASE_PATH) ?>/modules/inventory/index.php" data-module="inventory">Inventory</a>
        <?php endif; ?>
        <?php if (has_permission('customers', 'view')): ?>
            <a href="<?= e(BASE_PATH) ?>/modules/customers/index.php" data-module="customers">Customers</a>
            <a href="<?= e(BASE_PATH) ?>/modules/leads/index.php" data-module="leads">Leads</a>
            <a href="<?= e(BASE_PATH) ?>/modules/agents/index.php" data-module="agents">Agents</a>
        <?php endif; ?>
        <?php if (has_permission('reservations', 'view')): ?>
            <a href="<?= e(BASE_PATH) ?>/modules/reservations/index.php" data-module="reservations">Reservations</a>
        <?php endif; ?>
        <?php if (has_permission('sales', 'view')): ?>
            <a href="<?= e(BASE_PATH) ?>/modules/sales/index.php" data-module="sales">Sales</a>
        <?php endif; ?>
        <?php if (has_permission('collections', 'view')): ?><a href="<?= e(BASE_PATH) ?>/modules/collections/index.php" data-module="collections">Collections</a><?php endif; ?>
        <?php if (has_permission('leasing', 'view')): ?><a href="<?= e(BASE_PATH) ?>/modules/leasing/index.php" data-module="leasing">Leasing</a><?php endif; ?>
        <?php if (has_permission('payments', 'view')): ?><a href="<?= e(BASE_PATH) ?>/modules/payments/index.php" data-module="payments">Payments</a><?php endif; ?>
        <?php if (has_permission('commissions', 'view')): ?><a href="<?= e(BASE_PATH) ?>/modules/commissions/index.php" data-module="commissions">Commissions</a><?php endif; ?>
        <?php if (has_permission('accounting', 'view')): ?><a href="<?= e(BASE_PATH) ?>/modules/accounting/index.php" data-module="accounting">Accounting</a><?php endif; ?>
        <?php if (has_permission('reports', 'view')): ?><a href="<?= e(BASE_PATH) ?>/modules/reports/index.php" data-module="reports">Reports</a><?php endif; ?>
        <?php if (has_permission('users', 'view')): ?>
            <div class="nav-label">Administration</div>
            <a href="<?= e(BASE_PATH) ?>/modules/users/index.php" data-module="users">Users</a>
            <a href="<?= e(BASE_PATH) ?>/modules/roles/index.php" data-module="roles">Roles & Permissions</a>
            <a href="<?= e(BASE_PATH) ?>/modules/branches/index.php" data-module="branches">Branches</a>
            <a href="<?= e(BASE_PATH) ?>/modules/settings/index.php" data-module="settings">Company Settings</a>
        <?php endif; ?>
    </nav>
</aside>
