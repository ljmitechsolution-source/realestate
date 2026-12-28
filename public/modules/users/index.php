<?php
require_once dirname(__DIR__, 3) . '/includes/bootstrap.php';
require_login();
require_permission('users', 'view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['add']) && has_permission('users', 'add')) {
        $fullName = trim((string) $_POST['full_name']);
        $username = trim((string) $_POST['username']);
        $email = trim((string) $_POST['email']);
        $password = (string) $_POST['password'];
        if (strlen($password) < 10) {
            flash('error', 'Password must contain at least 10 characters.');
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (company_id, full_name, username, email, password_hash, status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    (int) current_user()['company_id'], $fullName, $username, $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active',
                ]);
                $userId = (int) $pdo->lastInsertId();
                $pdo->prepare(
                    'INSERT IGNORE INTO user_company_access (user_id, company_id, is_active) VALUES (?, ?, 1)'
                )->execute([$userId, (int) current_user()['company_id']]);
                if (!empty($_POST['role_id'])) {
                    $pdo->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)')
                        ->execute([$userId, (int) $_POST['role_id']]);
                }
                $pdo->commit();
                audit_log('user.create', 'users', $userId);
                flash('success', 'User created.');
            } catch (Throwable $exception) {
                $pdo->rollBack();
                flash('error', 'Could not create user. The username or email may already exist.');
            }
        }
    }
    redirect(BASE_PATH . '/modules/users/index.php');
}

$pdo = db();
$companyId = (int) current_user()['company_id'];
$stmt = $pdo->prepare('SELECT u.*, r.role_name
                       FROM users u
                       LEFT JOIN user_roles ur ON ur.user_id = u.id
                       LEFT JOIN roles r ON r.id = ur.role_id
                       WHERE u.company_id = ? ORDER BY u.full_name');
$stmt->execute([$companyId]);
$users = $stmt->fetchAll();
$roles = $pdo->prepare('SELECT id, role_name FROM roles WHERE company_id = ? AND status = "Active" ORDER BY role_name');
$roles->execute([$companyId]);
$roleOptions = $roles->fetchAll();
$pageTitle = 'Users';
require dirname(__DIR__, 3) . '/includes/header.php';
require dirname(__DIR__, 3) . '/includes/sidebar.php';
require dirname(__DIR__, 3) . '/includes/navbar.php';
?>
<main class="main-content">
    <div class="page-heading"><div><p class="eyebrow">Administration</p><h1>Users</h1></div></div>
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
    <?php if (has_permission('users', 'add')): ?>
    <section class="panel">
        <h2>Add User</h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="add" value="1">
            <label>Full Name<input name="full_name" maxlength="150" required></label>
            <label>Username<input name="username" maxlength="100" required></label>
            <label>Email<input name="email" type="email" maxlength="150" required></label>
            <label>Password<input name="password" type="password" minlength="10" required></label>
            <label>Role<select name="role_id"><option value="">No role</option><?php foreach ($roleOptions as $role): ?><option value="<?= (int) $role['id'] ?>"><?= e($role['role_name']) ?></option><?php endforeach; ?></select></label>
            <label>Status<select name="status"><option>Active</option><option>Inactive</option></select></label>
            <div class="span-two"><button class="button button-primary" type="submit">Create User</button></div>
        </form>
    </section>
    <?php endif; ?>
    <section class="table-panel">
        <table><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($users as $user): ?>
            <tr><td><?= e($user['full_name']) ?></td><td><?= e($user['username']) ?></td><td><?= e($user['email']) ?></td><td><?= e($user['role_name'] ?? 'No role') ?></td><td><span class="status"><?= e($user['status']) ?></span></td></tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="5">No users found.</td></tr><?php endif; ?>
        </tbody></table>
    </section>
</main>
<?php require dirname(__DIR__, 3) . '/includes/footer.php'; ?>
