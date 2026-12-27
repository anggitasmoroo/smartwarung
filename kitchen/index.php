<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['kitchen', 'manager']);

// Ambil antrean langsung dari MySQL (status confirmed atau cooking)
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
unset($order);

$page_title = 'Antrean Dapur - Smart Warung';
include '../includes/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Antrean Dapur</h1>
        <p class="text-sm text-slate-500">Daftar pesanan lunas yang perlu dimasak (auto-refresh tiap 5 detik)</p>
    </div>
    <a href="stock.php" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-sm font-medium hover:bg-slate-50">
        Atur Stok Menu
    </a>
</div>

<div id="kitchen-queue-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php if (empty($orders)): ?>
        <div class="col-span-full bg-white p-8 rounded-2xl border border-slate-200 text-center text-slate-400">
            Belum ada pesanan lunas yang masuk ke dapur.
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): 
            $isCooking = $order['order_status'] === 'cooking';
            $badgeClass = $isCooking ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-blue-800';
        ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-start mb-3">
                        <div>
                            <span class="font-bold text-slate-800 block"><?= e($order['order_number']); ?></span>
                            <span class="text-xs text-slate-500">Meja <?= e($order['table_number']); ?> • <?= e($order['customer_name']); ?></span>
                        </div>
                        <span class="text-xs px-2.5 py-1 rounded-full font-semibold <?= $badgeClass; ?>">
                            <?= $isCooking ? 'Dimasak' : 'Antre'; ?>
                        </span>
                    </div>
                    <ul class="text-sm text-slate-700 mb-4 space-y-1">
                        <?php foreach ($order['items'] as $item): ?>
                            <li class="py-1 border-b border-dashed border-slate-200 last:border-0">
                                <span class="font-bold"><?= $item['quantity']; ?>x</span> <?= e($item['menu_name_snapshot']); ?>
                                <?php if (!empty($item['notes'])): ?>
                                    <div class="text-xs text-amber-700 italic">Catatan: <?= e($item['notes']); ?></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php if ($isCooking): ?>
                    <button onclick="updateOrderStatus(<?= $order['id']; ?>, 'ready')" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">
                        Pesanan Siap
                    </button>
                <?php else: ?>
                    <button onclick="updateOrderStatus(<?= $order['id']; ?>, 'cooking')" class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold">
                        Mulai Memasak
                    </button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function updateOrderStatus(orderId, status) {
    fetch('../api/order_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ order_id: orderId, status: status })
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success') {
            window.location.reload();
        } else {
            alert(res.message || 'Gagal memperbarui status.');
        }
    })
    .catch(() => alert('Gagal menghubungi server.'));
}

// Auto-refresh halaman tiap 5 detik agar pesanan baru langsung muncul
setTimeout(() => {
    window.location.reload();
}, 5000);
</script>

<?php include '../includes/footer.php'; ?>