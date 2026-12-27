<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['manager']);

// Ambil ringkasan statistik hari ini
$today = date('Y-m-d');

// 1. Total penjualan lunas hari ini
$stmtSales = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) AS total_sales, COUNT(*) AS paid_count
    FROM payments
    WHERE payment_status = 'paid' AND DATE(paid_at) = ?
");
$stmtSales->execute([$today]);
$sales = $stmtSales->fetch();

// 2. Total semua pesanan hari ini
$stmtOrders = $pdo->prepare("
    SELECT COUNT(*) AS total_orders,
           SUM(CASE WHEN order_status = 'completed' THEN 1 ELSE 0 END) AS completed_orders,
           SUM(CASE WHEN order_status = 'pending_payment' THEN 1 ELSE 0 END) AS pending_orders
    FROM orders
    WHERE DATE(created_at) = ?
");
$stmtOrders->execute([$today]);
$orders = $stmtOrders->fetch();

// 3. Menu yang stoknya menipis (< 5)
$stmtLowStock = $pdo->query("SELECT name, stock FROM menus WHERE stock < 5 ORDER BY stock ASC LIMIT 5");
$lowStockMenus = $stmtLowStock->fetchAll();

// 4. 5 Pesanan terbaru
$stmtRecent = $pdo->query("
    SELECT o.order_number, o.customer_name, o.total_amount, o.order_status, o.created_at, t.table_number
    FROM orders o
    JOIN tables t ON o.table_id = t.id
    ORDER BY o.created_at DESC
    LIMIT 5
");
$recentOrders = $stmtRecent->fetchAll();

$page_title = 'Dashboard Manajer - Smart Warung';
include '../includes/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Dashboard Manajer</h1>
        <p class="text-sm text-slate-500">Ringkasan operasional Smart Warung hari ini (<?= date('d M Y'); ?>)</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="menus.php" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-sm font-medium hover:bg-slate-50">Kelola Menu</a>
        <a href="tables.php" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-sm font-medium hover:bg-slate-50">Meja & QR</a>
        <a href="users.php" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-sm font-medium hover:bg-slate-50">Akun Staf</a>
        <a href="reports.php" class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-medium hover:bg-emerald-700">Laporan Harian</a>
    </div>
</div>

<!-- Kartu Ringkasan -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <span class="text-xs font-semibold text-slate-400 uppercase">Penjualan Lunas Hari Ini</span>
        <p class="text-2xl font-bold text-emerald-700 mt-1"><?= rupiah($sales['total_sales']); ?></p>
        <span class="text-xs text-slate-500"><?= $sales['paid_count']; ?> transaksi lunas</span>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <span class="text-xs font-semibold text-slate-400 uppercase">Total Pesanan</span>
        <p class="text-2xl font-bold text-slate-800 mt-1"><?= $orders['total_orders'] ?? 0; ?></p>
        <span class="text-xs text-slate-500">Masuk hari ini</span>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <span class="text-xs font-semibold text-slate-400 uppercase">Menunggu Pembayaran</span>
        <p class="text-2xl font-bold text-amber-600 mt-1"><?= $orders['pending_orders'] ?? 0; ?></p>
        <span class="text-xs text-slate-500">Belum dikonfirmasi kasir</span>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <span class="text-xs font-semibold text-slate-400 uppercase">Pesanan Selesai</span>
        <p class="text-2xl font-bold text-blue-600 mt-1"><?= $orders['completed_orders'] ?? 0; ?></p>
        <span class="text-xs text-slate-500">Sudah diantar ke meja</span>
    </div>
</div>

<!-- Grid Bawah: Pesanan Terbaru & Peringatan Stok -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Pesanan Terbaru -->
    <div class="lg:col-span-2 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-base font-bold text-slate-800 mb-4">5 Pesanan Terbaru</h2>
        <?php if (empty($recentOrders)): ?>
            <p class="text-sm text-slate-400 py-4 text-center">Belum ada pesanan masuk.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-3">No. Order</th>
                            <th class="py-2 pr-3">Meja</th>
                            <th class="py-2 pr-3">Pelanggan</th>
                            <th class="py-2 pr-3">Total</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr>
                                <td class="py-2.5 pr-3 font-medium text-slate-800"><?= e($ro['order_number']); ?></td>
                                <td class="py-2.5 pr-3">Meja <?= e($ro['table_number']); ?></td>
                                <td class="py-2.5 pr-3"><?= e($ro['customer_name']); ?></td>
                                <td class="py-2.5 pr-3 font-semibold"><?= rupiah($ro['total_amount']); ?></td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-700 font-medium">
                                        <?= e($ro['order_status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Peringatan Stok Menipis -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-base font-bold text-slate-800 mb-4">Stok Menipis (&lt; 5)</h2>
        <?php if (empty($lowStockMenus)): ?>
            <p class="text-sm text-emerald-600 py-4 text-center">Semua stok menu masih aman.</p>
        <?php else: ?>
            <ul class="divide-y divide-slate-100 text-sm">
                <?php foreach ($lowStockMenus as $m): ?>
                    <li class="py-2.5 flex justify-between items-center">
                        <span class="text-slate-700"><?= e($m['name']); ?></span>
                        <span class="px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-700 font-bold">
                            Sisa <?= $m['stock']; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>