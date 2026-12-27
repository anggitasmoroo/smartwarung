<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['manager']);

$message = '';

// Tambah atau Edit Menu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action       = $_POST['action'] ?? '';
    $category_id  = (int)($_POST['category_id'] ?? 1);
    $name         = trim($_POST['name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $price        = (int)($_POST['price'] ?? 0);
    $stock        = max(0, (int)($_POST['stock'] ?? 0));
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    if ($action === 'add' && $name !== '' && $price > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO menus (category_id, name, description, price, stock, is_available)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$category_id, $name, $description, $price, $stock, $is_available]);
        $message = 'Menu baru berhasil ditambahkan.';
    } elseif ($action === 'edit' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("
            UPDATE menus
            SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, is_available = ?
            WHERE id = ?
        ");
        $stmt->execute([$category_id, $name, $description, $price, $stock, $is_available, $id]);
        $message = 'Data menu berhasil diperbarui.';
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        try {
            $pdo->prepare("DELETE FROM menus WHERE id = ?")->execute([$id]);
            $message = 'Menu berhasil dihapus.';
        } catch (Exception $e) {
            $message = 'Menu tidak dapat dihapus karena sudah pernah dipakai dalam transaksi.';
        }
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$menus = $pdo->query("
    SELECT m.*, c.name AS category_name
    FROM menus m
    JOIN categories c ON m.category_id = c.id
    ORDER BY c.name ASC, m.name ASC
")->fetchAll();

$page_title = 'Kelola Menu - Smart Warung';
include '../includes/header.php';
?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-slate-800">Kelola Master Menu</h1>
    <a href="index.php" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke Dashboard</a>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= e($message); ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Menu -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm h-fit">
        <h2 class="text-base font-bold text-slate-800 mb-4">Tambah Menu Baru</h2>
        <form method="POST" class="space-y-3 text-sm">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block font-medium mb-1">Kategori</label>
                <select name="category_id" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id']; ?>"><?= e($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-medium mb-1">Nama Menu</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block font-medium mb-1">Deskripsi (Opsional)</label>
                <textarea name="description" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium mb-1">Harga (Rp)</label>
                    <input type="number" name="price" min="500" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-medium mb-1">Stok Awal</label>
                    <input type="number" name="stock" min="0" value="10" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
            </div>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_available" value="1" checked class="accent-emerald-600">
                <span>Tersedia untuk dipesan</span>
            </label>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 rounded-lg">
                + Tambah Menu
            </button>
        </form>
    </div>

    <!-- Daftar Menu -->
    <div class="lg:col-span-2 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <h2 class="text-base font-bold text-slate-800 mb-4">Daftar Menu (<?= count($menus); ?>)</h2>
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Menu</th>
                    <th class="py-2 pr-3">Harga</th>
                    <th class="py-2 pr-3">Stok</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($menus as $m): ?>
                    <tr>
                        <form method="POST">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="id" value="<?= $m['id']; ?>">
                            <input type="hidden" name="category_id" value="<?= $m['category_id']; ?>">
                            <input type="hidden" name="description" value="<?= e($m['description']); ?>">
                            <td class="py-2.5 pr-3">
                                <input type="text" name="name" value="<?= e($m['name']); ?>" class="w-full px-2 py-1 border border-slate-200 rounded text-sm font-medium">
                                <span class="text-xs text-slate-400"><?= e($m['category_name']); ?></span>
                            </td>
                            <td class="py-2.5 pr-3">
                                <input type="number" name="price" value="<?= $m['price']; ?>" class="w-24 px-2 py-1 border border-slate-200 rounded text-sm">
                            </td>
                            <td class="py-2.5 pr-3">
                                <input type="number" name="stock" value="<?= $m['stock']; ?>" min="0" class="w-16 px-2 py-1 border border-slate-200 rounded text-sm text-center">
                            </td>
                            <td class="py-2.5 pr-3">
                                <input type="checkbox" name="is_available" value="1" <?= $m['is_available'] ? 'checked' : ''; ?> class="accent-emerald-600 w-4 h-4">
                            </td>
                            <td class="py-2.5 flex items-center gap-1">
                                <button type="submit" class="px-2.5 py-1 bg-emerald-600 text-white text-xs rounded hover:bg-emerald-700">Simpan</button>
                        </form>
                        <form method="POST" onsubmit="return confirm('Hapus menu ini?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $m['id']; ?>">
                            <button type="submit" class="px-2.5 py-1 bg-red-100 text-red-700 text-xs rounded hover:bg-red-200">Hapus</button>
                        </form>
                            </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>