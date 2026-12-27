<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$order_id   = (int)($input['order_id'] ?? 0);
$new_status = trim($input['status'] ?? '');
$user_id    = $_SESSION['user_id'];
$role       = $_SESSION['role'];

// Validasi hak akses transisi status
$allowed = [
    'kitchen' => ['cooking', 'ready'],
    'waiter'  => ['delivering', 'completed'],
    'manager' => ['cooking', 'ready', 'delivering', 'completed', 'cancelled']
];

if (!isset($allowed[$role]) || !in_array($new_status, $allowed[$role])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Anda tidak berwenang melakukan aksi ini.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtOld = $pdo->prepare("SELECT order_status FROM orders WHERE id = ? FOR UPDATE");
    $stmtOld->execute([$order_id]);
    $order = $stmtOld->fetch();

    if (!$order) {
        throw new Exception('Pesanan tidak ditemukan.');
    }

    $old_status = $order['order_status'];

    // Update status pesanan
    $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?")->execute([$new_status, $order_id]);

    // Jika waiter mengambil pesanan (delivering)
    if ($new_status === 'delivering') {
        $stmtDel = $pdo->prepare("INSERT INTO deliveries (order_id, waiter_id, delivery_status) VALUES (?, ?, 'delivering')");
        $stmtDel->execute([$order_id, $user_id]);
    }

    // Jika waiter menyelesaikan pengantaran (completed)
    if ($new_status === 'completed') {
        $pdo->prepare("UPDATE deliveries SET delivery_status = 'completed', delivered_at = NOW() WHERE order_id = ?")
            ->execute([$order_id]);
    }

    // Catat log status
    $pdo->prepare("INSERT INTO order_status_logs (order_id, user_id, old_status, new_status) VALUES (?, ?, ?, ?)")
        ->execute([$order_id, $user_id, $old_status, $new_status]);

    $pdo->commit();
    echo json_encode(['status' => 'success']);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}