<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

header('Content-Type: application/json');
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode((string) $raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Invalid JSON']);
    exit;
}

$csrfHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfHeader)) {
    http_response_code(403);
    echo json_encode(['success'=>false,'error'=>'Invalid CSRF token']);
    exit;
}

$uuid = trim((string) ($data['transaction_uuid'] ?? ''));
$type = trim((string) ($data['transaction_type'] ?? ''));
$payload = $data['payload'] ?? null;
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'A valid transaction_uuid is required']);
    exit;
}
if ($type === '' || !is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'transaction_type and payload are required']);
    exit;
}

$pdo = db();
$companyId = (int) current_user()['company_id'];
$branchId = $_SESSION['current_branch_id'] ?? null;
$userId = (int) current_user()['id'];

try {
    $pdo->beginTransaction();
    $check = $pdo->prepare(
        'SELECT id,sync_status,reconciliation_message
         FROM offline_sync_queue
         WHERE company_id=? AND transaction_uuid=?
         LIMIT 1'
    );
    $check->execute([$companyId, $uuid]);
    if ($existing = $check->fetch()) {
        $pdo->commit();
        echo json_encode([
            'success'=>true,
            'duplicate'=>true,
            'transaction_uuid'=>$uuid,
            'sync_status'=>$existing['sync_status'],
            'message'=>'Transaction was already received'
        ]);
        exit;
    }

    $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES);
    if ($payloadJson === false) throw new RuntimeException('Invalid payload');
    $insert = $pdo->prepare(
        'INSERT INTO offline_sync_queue
         (company_id,branch_id,user_id,transaction_uuid,transaction_type,payload,sync_status)
         VALUES (?,?,?,?,?,?, "Received")'
    );
    $insert->execute([$companyId,$branchId,$userId,$uuid,$type,$payloadJson]);
    $queueId = (int) $pdo->lastInsertId();
    $pdo->commit();
    audit_log('offline.transaction.received','offline_sync_queue',$queueId);
    echo json_encode([
        'success'=>true,
        'duplicate'=>false,
        'transaction_uuid'=>$uuid,
        'sync_status'=>'Received',
        'message'=>'Transaction received; server reconciliation is pending'
    ]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Unable to queue transaction']);
}
