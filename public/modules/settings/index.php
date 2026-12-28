<?php
require_once dirname(__DIR__, 3) . '/includes/bootstrap.php';
require_login();
require_permission('settings', 'view');

$pdo = db();
$companyId = (int) current_user()['company_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_permission('settings', 'edit');
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'UPDATE companies SET company_name=?, legal_name=?, address=?, tin=?,
             contact_number=?, email=?, website=?, updated_at=NOW() WHERE id=?'
        );
        $stmt->execute([
            trim((string) $_POST['company_name']),
            trim((string) $_POST['legal_name']),
            trim((string) $_POST['address']),
            trim((string) $_POST['tin']),
            trim((string) $_POST['contact_number']),
            trim((string) $_POST['email']),
            trim((string) $_POST['website']),
            $companyId,
        ]);
        $pdo->commit();
        $_SESSION['company_name'] = trim((string) $_POST['company_name']);
        audit_log('company.settings.update', 'companies', $companyId);
        flash('success', 'Company settings updated.');
    } catch (Throwable $exception) {
        $pdo->rollBack();
        flash('error', 'Could not update company settings.');
    }
    redirect(BASE_PATH . '/modules/settings/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM companies WHERE id = ?');
$stmt->execute([$companyId]);
$company = $stmt->fetch();
$pageTitle = 'Company Settings';
require dirname(__DIR__, 3) . '/includes/header.php';
require dirname(__DIR__, 3) . '/includes/sidebar.php';
require dirname(__DIR__, 3) . '/includes/navbar.php';
?>
<main class="main-content">
    <div class="page-heading"><div><p class="eyebrow">Administration</p><h1>Company Settings</h1></div></div>
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
    <section class="panel">
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <label>Company Name<input name="company_name" value="<?= e($company['company_name']) ?>" required></label>
            <label>Legal Name<input name="legal_name" value="<?= e($company['legal_name']) ?>"></label>
            <label class="span-two">Address<textarea name="address" rows="3"><?= e($company['address']) ?></textarea></label>
            <label>TIN<input name="tin" value="<?= e($company['tin']) ?>"></label>
            <label>Contact Number<input name="contact_number" value="<?= e($company['contact_number']) ?>"></label>
            <label>Email<input name="email" type="email" value="<?= e($company['email']) ?>"></label>
            <label>Website<input name="website" value="<?= e($company['website']) ?>"></label>
            <div class="span-two"><button class="button button-primary" type="submit" <?= has_permission('settings', 'edit') ? '' : 'disabled' ?>>Save Settings</button></div>
        </form>
    </section>
</main>
<?php require dirname(__DIR__, 3) . '/includes/footer.php'; ?>
