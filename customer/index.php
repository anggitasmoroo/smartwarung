<?php
require_once '../config/config.php';
require_once '../config/database.php';

$qr_token = trim($_GET['table'] ?? '');

if ($qr_token === '') {
    die('Akses tidak valid. Silakan scan QR Code yang ada di meja Anda.');
}

// Cari meja berdasarkan qr_token
$stmtTable =$pdo->prepare("SELECT id, table_number FROM tables WHERE qr_token = ? LIMIT 1");
$stmtTable->execute([$qr_token]);
$table =$stmtTable->fetch();

if (!$table) {
    die('QR Code meja tidak dikenali.');
}

// Ambil semua menu yang aktif
$stmtMenus =$pdo->query("
    SELECT m.*, c.name AS category_name
    FROM menus m
    JOIN categories c ON m.category_id = c.id
    WHERE m.is_available = 1 AND m.stock > 0
    ORDER BY c.name ASC, m.name ASC
");
$menus =$stmtMenus->fetchAll();

// Kelompokkan menu berdasarkan kategori
$groupedMenus = [];
foreach ($menus as $menu) {$groupedMenus[$menu['category_name']][] =$menu;
}

$page_title = 'Menu Meja ' .$table['table_number'] . ' - Smart Warung';
include '../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="bg-emerald-700 text-white p-5 rounded-2xl shadow-sm mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-xl font-bold">Smart Warung</h1>
            <p class="text-emerald-100 text-sm">Pemesanan Mandiri Tanpa Login</p>
        </div>
        <div class="bg-white text-emerald-800 px-4 py-2 rounded-xl text-center">
            <span class="block text-xs uppercase font-semibold">Meja</span>
            <span class="text-2xl font-bold"><?= htmlspecialchars($table['table_number']); ?></span>
        </div>
    </div>

    <form action="checkout.php" method="POST" id="order-form">
        <input type="hidden" name="table_id" value="<?= $table['id']; ?>">
        <input type="hidden" name="qr_token" value="<?= htmlspecialchars($qr_token); ?>">

        <!-- Identitas Pelanggan & Metode Bayar -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 mb-6 space-y-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Panggilan Anda</label>
                <input type="text" name="customer_name" required placeholder="Contoh: Budi"
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Metode Pembayaran</label>
                <div class="flex gap-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="payment_method" value="cash" checked class="accent-emerald-600">
                        <span class="text-sm">Tunai (Bayar di Kasir)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="payment_method" value="qris" class="accent-emerald-600">
                        <span class="text-sm">QRIS</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Daftar Menu -->
        <?php if (empty($groupedMenus)): ?>
            <div class="bg-white p-6 rounded-2xl text-center text-slate-500 border border-slate-200">
                Mohon maaf, saat ini belum ada menu yang tersedia.
            </div>
        <?php else: ?>
            <?php foreach ($groupedMenus as $category =>$items): ?>
                <h2 class="text-lg font-bold text-slate-800 mb-3 mt-6"><?= htmlspecialchars($category); ?></h2>
                <div class="space-y-3">
                    <?php foreach ($items as$item): ?>
                        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 flex flex-col sm:flex-row justify-between gap-4">
                            <div class="flex-1">
                                <h3 class="font-bold text-slate-800"><?= htmlspecialchars($item['name']); ?></h3>
                                <?php if ($item['description']): ?>
                                    <p class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($item['description']); ?></p>
                                <?php endif; ?>
                                <p class="text-emerald-700 font-semibold mt-1">
                                    Rp<?= number_format($item['price'], 0, ',', '.'); ?>
                                    <span class="text-xs text-slate-400 font-normal ml-2">Sisa: <?= $item['stock']; ?></span>
                                </p>
                                <input type="text" name="items[<?= $item['id']; ?>][notes]" placeholder="Catatan (misal: pedas, tanpa es)"
                                       class="mt-2 w-full sm:w-64 text-xs px-2.5 py-1.5 border border-slate-200 rounded-lg">
                            </div>
                            <div class="flex items-center gap-2 self-end sm:self-center">
                                <label class="text-xs text-slate-500">Jumlah:</label>
                                <input type="number" name="items[<?= $item['id']; ?>][qty]" min="0" max="<?= $item['stock']; ?>" value="0"
                                       data-price="<?= $item['price']; ?>"
                                       class="qty-input w-20 px-2 py-1.5 border border-slate-300 rounded-lg text-center font-semibold">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Sticky Bar Checkout -->
        <div class="sticky bottom-4 mt-8 bg-slate-900 text-white p-4 rounded-2xl shadow-lg flex justify-between items-center">
            <div>
                <span class="text-xs text-slate-300 block">Estimasi Total</span>
                <span id="total-display" class="text-xl font-bold">Rp0</span>
            </div>
            <button type="submit" class="bg-emerald-500 hover:bg-emerald-600 text-white font-semibold px-6 py-2.5 rounded-xl transition">
                Pesan Sekarang
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputs = document.querySelectorAll('.qty