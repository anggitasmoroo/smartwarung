<?php
require_once '../config/config.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$table_id       = (int)($_POST['table_id'] ?? 0);
$qr_token       = trim($_POST['qr_token'] ?? '');
$customer_name  = trim($_POST['customer_name'] ?? '');
$payment_method = ($_POST['payment_method'] ?? 'cash') === 'qris' ? 'qris' : 'cash';
$cart           = $_POST['items'] ?? [];

if ($table_id <= 0 || $customer_name === '') {
    die('Nama dan meja wajib diisi.');
}

// Filter item yang jumlahnya > 0
$selectedItems = [];
foreach ($cart as $menu_id => $item) {
    $qty = (int)($item['qty'] ?? 0);
    if ($qty > 0) {
        $selectedItems[(int)$menu_id] = [
            'qty'   => $qty,
            'notes' => trim($item['notes'] ?? '')
        ];
    }
}

if (empty($selectedItems)) {
    echo "<script>alert('Pilih minimal 1 menu terlebih dahulu!'); window.history.back();</script>";
    exit;
}

try {
    $pdo->beginTransaction();

    $total_amount = 0;
    $order_items  = [];

    $stmtMenu = $pdo->prepare("SELECT id, name, price, stock, is_available FROM menus WHERE id = ? FOR UPDATE");
    $stmtUpdateStock = $pdo->prepare("UPDATE menus SET stock = stock - ? WHERE id = ?");

    foreach ($selectedItems as $menu_id => $item) {
        $stmtMenu->execute([$menu_id]);
        $menu = $stmtMenu->fetch();

        if (!$menu || !$menu['is_available'] || $menu['stock'] < $item['qty']) {
            throw new Exception("Stok menu tidak mencukupi atau sedang habis.");
        }

        $subtotal = $menu['price'] * $item['qty'];
        $total_amount += $subtotal;

        $order_items[] = [
            'menu_id'  => $menu['id'],
            'name'     => $menu['name'],
            'qty'      => $item['qty'],
            'price'    => $menu['price'],
            'subtotal' => $subtotal,
            'notes'    => $item['notes']
        ];

        // Kurangi stok (reservasi)
        $stmtUpdateStock->execute([$item['qty'], $menu['id']]);
    }

    $order_number   = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
    $tracking_token = bin2hex(random_bytes(16));

    // Simpan ke tabel orders
    $stmtOrder = $pdo->prepare("
        INSERT INTO orders (order_number, table_id, customer_name, tracking_token, total_amount, order_status)
        VALUES (?, ?, ?, ?, ?, 'pending_payment')
    ");
    $stmtOrder->execute([$order_number, $table_id, $customer_name, $tracking_token, $total_amount]);
    $order_id = $pdo->lastInsertId();

    // Simpan ke order_items
    $stmtItem = $pdo->prepare("
        INSERT INTO order_items (order_id, menu_id, menu_name_snapshot, quantity, unit_price, subtotal, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($order_items as $oi) {
        $stmtItem->execute([
            $order_id, $oi['menu_id'], $oi['name'],
            $oi['qty'], $oi['price'], $oi['subtotal'], $oi['notes']
        ]);
    }

    // Simpan ke payments (pending)
    $stmtPay = $pdo->prepare("
        INSERT INTO payments (order_id, payment_method, amount, payment_status)
        VALUES (?, ?, ?, 'pending')
    ");
    $stmtPay->execute([$order_id, $payment_method, $total_amount]);

    // Catat log status awal
    $pdo->prepare("
        INSERT INTO order_status_logs (order_id, user_id, old_status, new_status)
        VALUES (?, NULL, NULL, 'pending_payment')
    ")->execute([$order_id]);

    $pdo->commit();

    header("Location: tracking.php?token=" . $tracking_token);
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Gagal memproses pesanan: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit;
}