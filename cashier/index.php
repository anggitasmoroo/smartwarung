<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['cashier', 'manager']);

$today = date('Y-m-d');

// Ambil pesanan pending_payment (ditambah o.tracking_token)
$stmtPending = $pdo->query("
    SELECT o.id, o.order_number, o.tracking_token, o.customer_name, o.total_amount, o.created_at,
           t.table_number, p.payment_method
    FROM orders o
    JOIN tables t ON o.table_id = t.id
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.order_status = 'pending_payment'
    ORDER BY o.created_at ASC
");
$pendingOrders = $stmtPending->fetchAll();

// Ambil transaksi hari ini yang sudah dibayar (ditambah o.tracking_token)
$stmtPaid = $pdo->prepare("
    SELECT o.id, o.order_number, o.tracking_token, o.customer_name, o.total_amount, o.order_status,
           t.table_number, p.payment_method, p.paid_at
    FROM orders o
    JOIN tables t ON o.table_id = t.id
    JOIN payments p ON p.order_id = o.id
    WHERE p.payment_status = 'paid' AND DATE(p.paid_at) = ?
    ORDER BY p.paid_at DESC
");
$stmtPaid->execute([$today]);
$paidOrders = $stmtPaid->fetchAll();

$page_title = 'Dashboard Kasir - Smart Warung';
include '../includes/header.php';
?>

<!-- Header Dashboard -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard Kasir</h1>
        <p class="text-sm text-slate-500 mt-1">Konfirmasi pembayaran dan kelola kas harian (<?= date('d M Y'); ?>)</p>
    </div>
    <div class="flex flex-wrap gap-3">
        <a href="order_manual.php" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-semibold shadow-sm transition">
            + Pesanan Langsung
        </a>
        <a href="cash_flow.php" class="px-4 py-2.5 bg-white border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold hover:bg-slate-50 transition">
            Kas & Pengeluaran
        </a>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'success'): ?>
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
        Pembayaran berhasil dikonfirmasi! Pesanan sudah masuk ke antrean dapur.
    </div>
<?php endif; ?>

<!-- Konten Grid 2 Kolom -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Daftar Pesanan Menunggu Pembayaran -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-base font-bold text-slate-900">Menunggu Pembayaran</h2>
            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-700">
                <?= count($pendingOrders); ?>
            </span>
        </div>

        <?php if (empty($pendingOrders)): ?>
            <div class="py-12 text-center border-2 border-dashed border-slate-200 rounded-xl">
                <p class="text-sm text-slate-400">Tidak ada pesanan yang menunggu pembayaran.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-3">No. Order</th>
                            <th class="py-2 pr-3">Meja</th>
                            <th class="py-2 pr-3">Pelanggan</th>
                            <th class="py-2 pr-3">Metode</th>
                            <th class="py-2 pr-3">Total</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($pendingOrders as $order): ?>
                            <tr>
                                <td class="py-3 pr-3 font-medium">
                                    <a href="../customer/tracking.php?token=<?= urlencode($order['tracking_token']); ?>"
                                       class="text-blue-600 hover:underline font-semibold" title="Lihat detail & tracking">
                                        <?= e($order['order_number']); ?>
                                    </a>
                                </td>
                                <td class="py-3 pr-3">Meja <?= e($order['table_number']); ?></td>
                                <td class="py-3 pr-3"><?= e($order['customer_name']); ?></td>
                                <td class="py-3 pr-3 uppercase text-xs font-semibold"><?= e($order['payment_method']); ?></td>
                                <td class="py-3 pr-3 font-bold text-slate-900"><?= rupiah($order['total_amount']); ?></td>
                                <td class="py-3">
                                    <div class="flex flex-col sm:flex-row gap-2">
                                        <a href="../customer/tracking.php?token=<?= urlencode($order['tracking_token']); ?>"
                                           class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg text-center transition">
                                            Tracking
                                        </a>
                                        <form action="confirm_cash.php" method="POST" onsubmit="return confirm('Konfirmasi uang sebesar <?= rupiah($order['total_amount']); ?> sudah diterima?');">
                                            <input type="hidden" name="order_id" value="<?= $order['id']; ?>">
                                            <button type="submit" class="w-full px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition whitespace-nowrap">
                                                Konfirmasi Lunas
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Riwayat Transaksi Lunas Hari Ini -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-base font-bold text-slate-900">Transaksi Lunas Hari Ini</h2>
            <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700">
                <?= count($paidOrders); ?>
            </span>
        </div>

        <?php if (empty($paidOrders)): ?>
            <div class="py-12 text-center border-2 border-dashed border-slate-200 rounded-xl">
                <p class="text-sm text-slate-400">Belum ada transaksi lunas hari ini.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-3">No. Order</th>
                            <th class="py-2 pr-3">Meja</th>
                            <th class="py-2 pr-3">Pelanggan</th>
                            <th class="py-2 pr-3">Total</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2">Struk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($paidOrders as $po): ?>
                            <tr>
                                <td class="py-2.5 pr-3 font-medium">
                                    <a href="../customer/tracking.php?token=<?= urlencode($po['tracking_token']); ?>"
                                       class="text-blue-600 hover:underline font-semibold" title="Pantau status pesanan">
                                        <?= e($po['order_number']); ?>
                                    </a>
                                </td>
                                <td class="py-2.5 pr-3">Meja <?= e($po['table_number']); ?></td>
                                <td class="py-2.5 pr-3"><?= e($po['customer_name']); ?></td>
                                <td class="py-2.5 pr-3 font-semibold text-slate-900"><?= rupiah($po['total_amount']); ?></td>
                                <td class="py-2.5 pr-3">
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-700 font-medium">
                                        <?= e($po['order_status']); ?>
                                    </span>
                                </td>
                                <td class="py-2.5">
                                    <a href="receipt.php?id=<?= $po['id']; ?>" target="_blank" class="text-blue-600 hover:underline text-xs font-semibold">
                                        Cetak Struk
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include '../includes/footer.php'; ?>  