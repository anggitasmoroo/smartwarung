<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['cashier', 'manager']);

$tables = $pdo->query("SELECT id, table_number FROM tables ORDER BY table_number ASC")->fetchAll();
$menus  = $pdo->query("SELECT id, name, price, stock FROM menus WHERE is_available = 1 AND stock > 0 ORDER BY name ASC")->fetchAll();

$page_title = 'Input Pesanan Langsung - Smart Warung';
include '../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-4 flex justify-between items-center">
        <h1 class="text-xl font-bold text-slate-800">Input Pesanan Langsung</h1>
        <a href="index.php" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke Kasir</a>
    </div>

    <form action="../customer/checkout.php" method="POST" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Pilih Meja</label>
                <select name="table_id" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                    <?php foreach ($tables as $t): ?>
                        <option value="<?= $t['id']; ?>">Meja <?= e($t['table_number']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Pelanggan</label>
                <input type="text" name="customer_name" required placeholder="Contoh: Andi"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Metode Pembayaran</label>
            <div class="flex gap-4">
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" name="payment_method" value="cash" checked class="accent-emerald-600"> Cash
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" name="payment_method" value="qris" class="accent-emerald-600"> QRIS
                </label>
            </div>
        </div>

        <div class="border-t border-slate-200 pt-4">
            <h2 class="text-sm font-bold text-slate-700 mb-3">Pilih Menu</h2>
            <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                <?php foreach ($menus as $m): ?>
                    <div class="flex justify-between items-center p-2.5 border border-slate-200 rounded-lg">
                        <div>
                            <div class="font-semibold text-sm"><?= e($m['name']); ?></div>
                            <div class="text-xs text-slate-500"><?= rupiah($m['price']); ?> • Stok: <?= $m['stock']; ?></div>
                        </div>
                        <input type="number" name="items[<?= $m['id']; ?>][qty]" min="0" max="<?= $m['stock']; ?>" value="0"
                               class="w-20 px-2 py-1 border border-slate-300 rounded text-center text-sm">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-lg">
            Simpan Pesanan
        </button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>