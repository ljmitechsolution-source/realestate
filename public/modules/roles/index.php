<?php
require_once dirname(__DIR__, 3) . '/includes/bootstrap.php';
require_login();
require_permission('roles', 'view');

$pdo = db();
$companyId = (int) current_user()['company_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_permission('roles', 'edit');
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $pdo->beginTransaction();
    try {
        $check = $pdo->prepare('SELECT id FROM roles WHERE id = ? AND company_id = ?');
        $check->execute([$roleId, $companyId]);
        if (!$check->fetchColumn()) {
            throw new RuntimeException('Invalid role.');
        }
        $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);
        $insert = $pdo->prepare(
            'INSERT INTO role_permissions (role_id, module_id, permission_id) VALUES (?, ?, ?)'
        );
        foreach ($_POST['permission'] ?? [] as $key => $enabled) {
            [$moduleId, $permissionId] = array_map('intval', explode(':', (string) $key));
            $insert->execute([$roleId, $moduleId, $permissionId]);
        }
        $pdo->commit();
        audit_log('role.permissions.update', 'roles', $roleId);
        flash('success', 'Role permissions updated.');
    } catch (Throwable $exception) {
        $pdo->rollBack();
        flash('error', 'Could not update role permissions.');
    }
    redirect(BASE_PATH . '/modules/roles/index.php');
}

$rolesStmt = $pdo->prepare('SELECT * FROM roles WHERE company_id = ? AND status = "Active" ORDER BY role_name');
$rolesStmt->execute([$companyId]);
$roles = $rolesStmt->fetchAll();
$selectedRoleId = (int) ($_GET['role'] ?? ($roles[0]['id'] ?? 0));
$modules = $pdo->query('SELECT * FROM modules ORDER BY sort_order, name')->fetchAll();
$permissions = $pdo->query('SELECT * FROM permissions ORDER BY id')->fetchAll();
$currentStmt = $pdo->prepare('SELECT module_id, permission_id FROM role_permissions WHERE role_id = ?');
$currentStmt->execute([$selectedRoleId]);
$current = [];
foreach ($currentStmt->fetchAll() as $row) {
    $current[(int) $row['module_id'] . ':' . (int) $row['permission_id']] = true;
}
$pageTitle = 'Roles & Permissions';
require dirname(__DIR__, 3) . '/includes/header.php';
require dirname(__DIR__, 3) . '/includes/sidebar.php';
require dirname(__DIR__, 3) . '/includes/navbar.php';
?>
<main class="main-content">
    <div class="page-heading"><div><p class="eyebrow">Administration</p><h1>Roles & Permissions</h1></div></div>
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
    <section class="table-panel">
        <form method="get" class="toolbar">
            <select name="role" onchange="this.form.submit()">
                <?php foreach ($roles as $role): ?>
                <option value="<?= (int) $role['id'] ?>" <?= (int) $role['id'] === $selectedRoleId ? 'selected' : '' ?>><?= e($role['role_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="role_id" value="<?= $selectedRoleId ?>">
            <table>
                <thead><tr><th>Module</th><?php foreach ($permissions as $permission): ?><th><?= e($permission['name']) ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach ($modules as $module): ?>
                    <tr><td><?= e($module['name']) ?></td>
                    <?php foreach ($permissions as $permission):
                        $key = (int) $module['id'] . ':' . (int) $permission['id'];
                    ?>
                        <td><input type="checkbox" name="permission[<?= $key ?>]" value="1" <?= isset($current[$key]) ? 'checked' : '' ?> style="width:auto"></td>
                    <?php endforeach; ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:16px"><button class="button button-primary" type="submit">Save Permissions</button></div>
        </form>
    </section>
</main>
<?php require dirname(__DIR__, 3) . '/includes/footer.php'; ?>
