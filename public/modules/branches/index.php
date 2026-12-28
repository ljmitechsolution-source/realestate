<?php
require_once dirname(__DIR__, 3) . '/includes/bootstrap.php';
require_login();
require_permission('branches', 'view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['add']) && has_permission('branches', 'add')) {
        $stmt = db()->prepare(
            'INSERT INTO branches (company_id, branch_code, branch_name, address, contact_number, email, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) current_user()['company_id'],
            trim((string) $_POST['branch_code']),
            trim((string) $_POST['branch_name']),
            trim((string) $_POST['address']),
            trim((string) $_POST['contact_number']),
            trim((string) $_POST['email']),
            ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active',
        ]);
        audit_log('branch.create', 'branches', (int) db()->lastInsertId());
        flash('success', 'Branch created.');
    }
    redirect(BASE_PATH . '/modules/branches/index.php');
}

$stmt = db()->prepare(
    'SELECT * FROM branches WHERE company_id = ? ORDER BY branch_name'
);
$stmt->execute([(int) current_user()['company_id']]);
$branches = $stmt->fetchAll();
$pageTitle = 'Branches';
require dirname(__DIR__, 3) . '/includes/header.php';
require dirname(__DIR__, 3) . '/includes/sidebar.php';
require dirname(__DIR__, 3) . '/includes/navbar.php';
?>
<main class="main-content">
    <div class="page-heading"><div><p class="eyebrow">Administration</p><h1>Branches</h1></div></div>
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if (has_permission('branches', 'add')): ?>
    <section class="panel">
        <h2>Add Branch</h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="add" value="1">
            <label>Branch Code<input name="branch_code" maxlength="30" required></label>
            <label>Branch Name<input name="branch_name" maxlength="150" required></label>
            <label class="span-two">Address<textarea name="address" rows="3"></textarea></label>
            <label>Contact Number<input name="contact_number" maxlength="30"></label>
            <label>Email<input name="email" type="email" maxlength="150"></label>
            <label>Status<select name="status"><option>Active</option><option>Inactive</option></select></label>
            <div class="span-two"><button class="button button-primary" type="submit">Create Branch</button></div>
        </form>
    </section>
    <?php endif; ?>
    <section class="table-panel">
        <table>
            <thead><tr><th>Code</th><th>Name</th><th>Status</th><th>Address</th></tr></thead>
            <tbody>
            <?php foreach ($branches as $branch): ?>
                <tr>
                    <td><?= e($branch['branch_code']) ?></td>
                    <td><?= e($branch['branch_name']) ?></td>
                    <td><span class="status"><?= e($branch['status']) ?></span></td>
                    <td><?= e($branch['address']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$branches): ?><tr><td colspan="4">No branches found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
</main>
<?php require dirname(__DIR__, 3) . '/includes/footer.php'; ?>
