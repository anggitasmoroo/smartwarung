<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['cashier', 'manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['order_id'])) {
    header('Location: index.php');
    exit;
}

$order_id = (int)$_POST['order_id'];
$user_id  = $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    // Pastikan pesanan masih pending_payment
    $stmtOrder = $pdo->prepare("SELECT order_status FROM orders WHERE id = ? FOR UPDATE");
    $stmtOrder->execute([$order_id]);
    $order = $stmtOrder->fetch();

    if (!$order || $order['order_status'] !== 'pending_payment') {
        throw new Exception("Pesanan sudah diproses atau tidak dapat dibatalkan.");
    }

    // Kembalikan stok menu
    $stmtItems = $pdo->prepare("SELECT menu_id, quantity FROM order_items WHERE order_id = ?");
    $stmtItems->execute([$order_id]);
    $items = $stmtItems->fetchAll();

    $stmtRestore = $pdo->prepare("UPDATE menus SET stock = stock + ? WHERE id = ?");
    foreach ($items as $item) {
        $stmtRestore->execute([$item['quantity'], $item['menu_id']]);
    }

    // Update status orders & payments jadi cancelled
    $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ?")->execute([$order_id]);
    $pdo->prepare("UPDATE payments SET payment_status = 'cancelled' WHERE order_id = ?")->execute([$order_id]);

    // Catat log status
    $pdo->prepare("
        INSERT INTO order_status_logs (order_id, user_id, old_status, new_status)
        VALUES (?, ?, 'pending_payment', 'cancelled')
    ")->execute([$order_id, $user_id]);

    $pdo->commit();
    header("Location: index.php?msg=cancelled");
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Gagal membatalkan: " . addslashes($e->getMessage()) . "'); window.location='index.php';</script>";
    exit;
}