<?php
declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect(BASE_PATH . '/login.php');
    }
}

function login_attempt(string $identifier, string $password): array
{
    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, username, email, password_hash, status, company_id
         FROM users
         WHERE (username = ? OR email = ?) AND status = "Active"
         LIMIT 1'
    );
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return [false, 'Invalid username or password.'];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'full_name' => $user['full_name'],
        'username' => $user['username'],
        'company_id' => (int) $user['company_id'],
    ];

    $company = $pdo->prepare(
        'SELECT company_name, logo_path, favicon_path
         FROM companies WHERE id = ? LIMIT 1'
    );
    $company->execute([(int) $user['company_id']]);
    if ($branding = $company->fetch()) {
        $_SESSION['company_name'] = $branding['company_name'];
        $_SESSION['company_logo'] = $branding['logo_path'] ?: BASE_PATH . '/assets/img/logo.svg';
        $_SESSION['favicon_path'] = $branding['favicon_path'];
    }

    $stmt = $pdo->prepare(
        'SELECT ub.branch_id
         FROM user_branch_access ub
         JOIN branches b ON b.id = ub.branch_id
         WHERE ub.user_id = ? AND ub.is_active = 1 AND b.status = "Active"'
    );
    $stmt->execute([(int) $user['id']]);
    $_SESSION['branch_ids'] = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $branches = $pdo->prepare(
        'SELECT b.id, b.branch_name
         FROM user_branch_access ub
         JOIN branches b ON b.id = ub.branch_id
         WHERE ub.user_id = ? AND ub.is_active = 1 AND b.status = "Active"
         ORDER BY b.id LIMIT 1'
    );
    $branches->execute([(int) $user['id']]);
    if ($branch = $branches->fetch()) {
        $_SESSION['current_branch_id'] = (int) $branch['id'];
        $_SESSION['current_branch_name'] = $branch['branch_name'];
    }

    $pdo->prepare(
        'UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = ?'
    )->execute([(int) $user['id']]);

    audit_log('auth.login', 'users', (int) $user['id'], null, ['login' => true]);
    return [true, 'Welcome back.'];
}

function logout(): void
{
    if (current_user()) {
        audit_log('auth.logout', 'users', (int) current_user()['id'], null, null);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

