<?php
declare(strict_types=1);

function has_permission(string $module, string $action): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM user_roles ur
         JOIN role_permissions rp ON rp.role_id = ur.role_id
         JOIN modules m ON m.id = rp.module_id
         JOIN permissions p ON p.id = rp.permission_id
         WHERE ur.user_id = ? AND m.code = ? AND p.code = ?
         LIMIT 1'
    );
    $stmt->execute([(int) $user['id'], $module, $action]);
    return (bool) $stmt->fetchColumn();
}

function require_permission(string $module, string $action): void
{
    if (!has_permission($module, $action)) {
        http_response_code(403);
        exit('You do not have permission to perform this action.');
    }
}

