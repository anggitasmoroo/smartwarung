<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/database.php';

try {
    $stmt = $pdo->query("
        SELECT o.id, o.order_number, o.customer_name, o.order_status, o.created_at, t.table_number
        FROM orders o
        JOIN tables t ON o.table_id = t.id
        WHERE o.order_status IN ('confirmed', 'cooking')
        ORDER BY o.created_at ASC
    ");
    $orders = $stmt->fetchAll();

    $stmtItems = $pdo->prepare("
        SELECT menu_name_snapshot, quantity, notes
        FROM order_items
        WHERE order_id = ?
    ");

    foreach ($orders as &$order) {
        $stmtItems->execute([$order['id']]);
        $order['items'] = $stmtItems->fetchAll();
    }

    echo json_encode(['status' => 'success', 'data' => $orders]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}