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

    // Update payments menjadi paid
    $stmtPay = $pdo->prepare("
        UPDATE payments 
        SET payment_status = 'paid', confirmed_by = ?, paid_at = NOW() 
        WHERE order_id = ? AND payment_status = 'pending'
    ");
    $stmtPay->execute([$user_id, $order_id]);

    if ($stmtPay->rowCount() === 0) {
        throw new Exception("Pesanan sudah dibayar atau tidak ditemukan.");
    }

    // Ambil detail payment untuk pencatatan kas
    $stmtGetPay = $pdo->prepare("SELECT id, payment_method, amount FROM payments WHERE order_id = ? LIMIT 1");
    $stmtGetPay->execute([$order_id]);
    $payment = $stmtGetPay->fetch();

    // Update status pesanan agar masuk ke antrean dapur
    $pdo->prepare("UPDATE orders SET order_status = 'confirmed' WHERE id = ?")->execute([$order_id]);

    // Catat ke cash_transactions hanya jika pembayaran cash
    if ($payment['payment_method'] === 'cash') {
        $pdo->prepare("
            INSERT INTO cash_transactions (user_id, payment_id, transaction_type, category, amount, description)
            VALUES (?, ?, 'in', 'penjualan_cash', ?, ?)
        ")->execute([$user_id, $payment['id'], $payment['amount'], "Pembayaran Order #$order_id"]);
    }

    // Catat riwayat perubahan status
    $pdo->prepare("
        INSERT INTO order_status_logs (order_id, user_id, old_status, new_status)
        VALUES (?, ?, 'pending_payment', 'confirmed')
    ")->execute([$order_id, $user_id]);

    $pdo->commit();
    header("Location: index.php?msg=success");
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Gagal konfirmasi: " . addslashes($e->getMessage()) . "'); window.location='index.php';</script>";
    exit;
}