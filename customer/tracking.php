<?php
require_once '../config/config.php';
require_once '../config/database.php';

$token = trim($_GET['token'] ?? '');
if ($token === '') {
    die('Token pelacakan tidak ditemukan.');
}

$stmt = $pdo->prepare("
    SELECT o.*, t.table_number, p.payment_method, p.payment_status
    FROM orders o
    JOIN tables t ON o.table_id = t.id
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.tracking_token = ?
    LIMIT 1
");
$stmt->execute([$token]);
$order = $stmt->fetch();

if (!$order) {
    die('Pesanan tidak ditemukan.');
}

$stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmtItems->execute([$order['id']]);
$items = $stmtItems->fetchAll();

$statusLabels = [
    'pending_payment' => ['Menunggu Pembayaran', 'bg-amber-100 text-amber-800'],
    'confirmed'       => ['Pembayaran Lunas (Antre Dapur)', 'bg-blue-100 text-blue-800'],
    'cooking'         => ['Sedang Dimasak', 'bg-indigo-100 text-indigo-800'],
    'ready'           => ['Pesanan Siap Diantar', 'bg-emerald-100 text-emerald-800'],
    'delivering'      => ['Sedang Diantar ke Meja', 'bg-teal-100 text-teal-800'],
    'completed'       => ['Selesai / Telah Diterima', 'bg-slate-200 text-slate-800'],
    'cancelled'       => ['Dibatalkan', 'bg-red-100 text-red-800'],
];
$badge = $statusLabels[$order['order_status']] ?? ['Diproses', 'bg-slate-100 text-slate-700'];

$page_title = 'Tracking ' . $order['order_number'] . ' - Smart Warung';
include '../includes/header.php';
?>

<div class="max-w-lg mx-auto bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
    <div class="text-center border-b border-slate-100 pb-4 mb-4">
        <h1 class="text-xl font-bold text-slate-800">Status Pesanan Anda</h1>
        <p class="text-sm text-slate-500 mt-1"><?= htmlspecialchars($order['order_number']); ?> • Meja <?= htmlspecialchars($order['table_number']); ?></p>
        <div class="mt-3">
            <span class="inline-block px-4 py-1.5 rounded-full text-sm font-semibold <?= $badge[1]; ?>">
                <?= $badge[0]; ?>
            </span>
        </div>
    </div>

    <?php if ($order['order_status'] === 'pending_payment'): ?>
        <div class="bg-amber-50 border border-amber-200 text-amber-800 p-3 rounded-xl text-sm mb-4">
            Silakan lakukan pembayaran <strong><?= strtoupper($order['payment_method']); ?></strong> sebesar
            <strong>Rp<?= number_format($order['total_amount'], 0, ',', '.'); ?></strong> ke kasir agar pesanan segera dimasak.
        </div>
    <?php endif; ?>

    <div class="space-y-2 text-sm mb-4">
        <div class="flex justify-between">
            <span class="text-slate-500">Nama Pemesan</span>
            <span class="font-semibold"><?= htmlspecialchars($order['customer_name']); ?></span>
        </div>
        <div class="flex justify-between">
            <span class="text-slate-500">Metode Bayar</span>
            <span class="font-semibold uppercase"><?= htmlspecialchars($order['payment_method']); ?> (<?= htmlspecialchars($order['payment_status']); ?>)</span>
        </div>
    </div>

    <div class="border-t border-b border-dashed border-slate-300 py-3 my-4 space-y-2">
        <?php foreach ($items as $item): ?>
            <div class="flex justify-between text-sm">
                <div>
                    <span class="font-semibold"><?= $item['quantity']; ?>x</span> <?= htmlspecialchars($item['menu_name_snapshot']); ?>
                    <?php if ($item['notes']): ?>
                        <div class="text-xs text-slate-400 italic">Catatan: <?= htmlspecialchars($item['notes']); ?></div>
                    <?php endif; ?>
                </div>
                <span class="font-medium">Rp<?= number_format($item['subtotal'], 0, ',', '.'); ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="flex justify-between items-center text-lg font-bold text-slate-800">
        <span>Total</span>
        <span>Rp<?= number_format($order['total_amount'], 0, ',', '.'); ?></span>
    </div>

    <p class="text-center text-xs text-slate-400 mt-6">Halaman ini akan memperbarui status secara otomatis setiap 5 detik.</p>
<?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['cashier', 'manager'])): ?>
        <div class="mt-6 pt-4 border-t border-slate-200 space-y-2">
            <?php if ($order['order_status'] === 'pending_payment'): ?>
                <div class="grid grid-cols-2 gap-2">
                    <form action="../cashier/confirm_cash.php" method="POST" onsubmit="return confirm('Konfirmasi pembayaran sudah diterima?');">
                        <input type="hidden" name="order_id" value="<?= $order['id']; ?>">
                        <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg">
                            Konfirmasi Lunas
                        </button>
                    </form>
                    <form action="../cashier/cancel_order.php" method="POST" onsubmit="return confirm('Yakin batalkan pesanan ini? Stok akan dikembalikan.');">
                        <input type="hidden" name="order_id" value="<?= $order['id']; ?>">
                        <button type="submit" class="w-full py-2 bg-red-100 hover:bg-red-200 text-red-700 text-sm font-semibold rounded-lg">
                            Batalkan Pesanan
                        </button>
                    </form>
                </div>
            <?php endif; ?>
            <a href="../cashier/index.php" class="block w-full text-center py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg">
                &larr; Kembali ke Dashboard Kasir
            </a>
        </div>
    <?php endif; ?>

</div>

<script>
// Refresh otomatis halaman setiap 5 detik jika pesanan belum selesai/batal
<?php if (!in_array($order['order_status'], ['completed', 'cancelled'])): ?>
setTimeout(() => {
    window.location.reload();
}, 5000);
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>