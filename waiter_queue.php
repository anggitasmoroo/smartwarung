<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/database.php';

try {
    $stmt = $pdo->query("
        SELECT o.id, o.order_number, o.customer_name, o.order_status, t.table_number,
               d.waiter_id, u.name AS waiter_name
        FROM orders o
        JOIN tables t ON o.table_id = t.id
        LEFT JOIN deliveries d ON d.order_id = o.id
        LEFT JOIN users u ON d.waiter_id = u.id
        WHERE o.order_status IN ('ready', 'delivering')
        ORDER BY o.created_at ASC
    ");
    $orders = $stmt->fetchAll();

    echo json_encode(['status' => 'success', 'data' => $orders]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}