<?php
declare(strict_types=1);

function audit_log(
    string $action,
    ?string $entityType = null,
    ?int $entityId = null,
    ?array $oldValues = null,
    ?array $newValues = null
): void {
    $user = current_user();
    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs
         (company_id, branch_id, user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $user['company_id'] ?? null,
        $_SESSION['current_branch_id'] ?? null,
        $user['id'] ?? null,
        $action,
        $entityType,
        $entityId,
        $oldValues ? json_encode($oldValues) : null,
        $newValues ? json_encode($newValues) : null,
        ip_address(),
        substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
    ]);
}
