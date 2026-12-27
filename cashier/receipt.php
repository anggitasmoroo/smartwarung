<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['cashier', 'manager']);

$order_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT o.*, t.table_number, p.payment_method, p.paid_at, u.name AS cashier_name
    FROM orders o
    JOIN tables t ON o.table_id = t.id
    LEFT JOIN payments p ON p.order_id = o.id
    LEFT JOIN users u ON p.confirmed_by = u.id
    WHERE o.id = ? LIMIT 1
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    die('Pesanan tidak ditemukan.');
}

$stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmtItems->execute([$order_id]);
$items = $stmtItems->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk <?= e($order['order_number']); ?></title>
    <style>
        body { font-family: monospace; width: 300px; margin: 20px auto; font-size: 12px; color: #000; }
        .center { text-align: center; }
        .line { border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="center">
        <strong style="font-size:15px;">SMART WARUNG</strong><br>
        Struk Pembayaran<br>
        <?= date('d/m/Y H:i', strtotime($order['paid_at'] ?? $order['created_at'])); ?>
    </div>
    <div class="line"></div>
    <div>
        No: <?= e($order['order_number']); ?><br>
        Meja: <?= e($order['table_number']); ?> | Pelanggan: <?= e($order['customer_name']); ?><br>
        Kasir: <?= e($order['cashier_name'] ?? '-'); ?>
    </div>
    <div class="line"></div>
    <table>
        <?php foreach ($items as $item): ?>
            <tr>
                <td colspan="2"><?= e($item['menu_name_snapshot']); ?></td>
            </tr>
            <tr>
                <td><?= $item['quantity']; ?> x <?= number_format($item['unit_price'], 0, ',', '.'); ?></td>
                <td class="right"><?= number_format($item['subtotal'], 0, ',', '.'); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <div class="line"></div>
    <table>
        <tr>
            <td><strong>TOTAL</strong></td>
            <td class="right"><strong><?= rupiah($order['total_amount']); ?></strong></td>
        </tr>
        <tr>
            <td>Metode</td>
            <td class="right"><?= strtoupper(e($order['payment_method'])); ?> (LUNAS)</td>
        </tr>
    </table>
    <div class="line"></div>
    <div class="center">Terima kasih atas kunjungan Anda!</div>
    <div class="center no-print" style="margin-top:16px;">
        <button onclick="window.print()">Cetak Struk</button>
    </div>
</body>
</html>