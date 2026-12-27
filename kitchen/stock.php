<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['kitchen', 'manager']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['menu_id'])) {
    $menu_id      = (int)$_POST['menu_id'];
    $stock        = max(0, (int)$_POST['stock']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    $pdo->prepare("UPDATE menus SET stock = ?, is_available = ? WHERE id = ?")
        ->execute([$stock, $is_available, $menu_id]);
    $message = 'Stok menu berhasil diperbarui.';
}

$menus = $pdo->query("
    SELECT m.id, m.name, m.stock, m.is_available, c.name AS category_name
    FROM menus m
    JOIN categories c ON m.category_id = c.id
    ORDER BY c.name ASC, m.name ASC
")->fetchAll();

$page_title = 'Atur Stok Menu - Smart Warung';
include '../includes/header.php';
?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-slate-800">Atur Stok & Ketersediaan Menu</h1>
    <a href="index.php" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke Antrean</a>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= e($message); ?></div>
<?php endif; ?>

<div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
            <tr>
                <th class="py-2 pr-3">Menu</th>
                <th class="py-2 pr-3">Kategori</th>
                <th class="py-2 pr-3">Stok</th>
                <th class="py-2 pr-3">Tersedia?</th>
                <th class="py-2">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($menus as $m): ?>
                <tr>
                    <form method="POST">
                        <input type="hidden" name="menu_id" value="<?= $m['id']; ?>">
                        <td class="py-3 pr-3 font-medium"><?= e($m['name']); ?></td>
                        <td class="py-3 pr-3 text-slate-500"><?= e($m['category_name']); ?></td>
                        <td class="py-3 pr-3">
                            <input type="number" name="stock" value="<?= $m['stock']; ?>" min="0"
                                   class="w-20 px-2 py-1 border border-slate-300 rounded text-center">
                        </td>
                        <td class="py-3 pr-3">
                            <input type="checkbox" name="is_available" value="1" <?= $m['is_available'] ? 'checked' : ''; ?>
                                   class="accent-emerald-600 w-4 h-4">
                        </td>
                        <td class="py-3">
                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg">
                                Simpan
                            </button>
                        </td>
                    </form>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>