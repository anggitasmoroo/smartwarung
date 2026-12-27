<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['manager']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $table_number = trim($_POST['table_number'] ?? '');
        if ($table_number !== '') {
            $qr_token = 'meja-' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $table_number)) . '-' . bin2hex(random_bytes(3));
            try {
                $pdo->prepare("INSERT INTO tables (table_number, qr_token) VALUES (?, ?)")->execute([$table_number, $qr_token]);
                $message = "Meja $table_number berhasil ditambahkan.";
            } catch (Exception $e) {
                $message = "Nomor meja sudah ada.";
            }
        }
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        try {
            $pdo->prepare("DELETE FROM tables WHERE id = ?")->execute([(int)$_POST['id']]);
            $message = "Meja berhasil dihapus.";
        } catch (Exception $e) {
            $message = "Meja tidak dapat dihapus karena memiliki riwayat pesanan.";
        }
    }
}

$tables = $pdo->query("SELECT * FROM tables ORDER BY table_number ASC")->fetchAll();

$page_title = 'Kelola Meja & QR - Smart Warung';
include '../includes/header.php';
?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-slate-800">Kelola Meja & QR Code</h1>
    <a href="index.php" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke Dashboard</a>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= e($message); ?></div>
<?php endif; ?>

<div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6">
    <form method="POST" class="flex flex-col sm:flex-row gap-3 items-end">
        <input type="hidden" name="action" value="add">
        <div class="flex-1 w-full">
            <label class="block text-sm font-medium mb-1">Nomor Meja Baru</label>
            <input type="text" name="table_number" required placeholder="Contoh: 04" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
        </div>
        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg">
            + Tambah Meja
        </button>
    </form>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
    <?php foreach ($tables as $t): 
        $orderUrl = BASE_URL . '/customer/index.php?table=' . urlencode($t['qr_token']);
        $qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($orderUrl);
    ?>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm text-center flex flex-col items-center">
            <h2 class="text-lg font-bold text-slate-800">Meja <?= e($t['table_number']); ?></h2>
            <img src="<?= $qrImgUrl; ?>" alt="QR Meja <?= e($t['table_number']); ?>" class="my-3 rounded-lg border border-slate-200 p-1">
            <a href="<?= e($orderUrl); ?>" target="_blank" class="text-xs text-emerald-700 hover:underline break-all mb-3">
                Buka Link Pemesanan &rarr;
            </a>
            <form method="POST" onsubmit="return confirm('Hapus meja <?= e($t['table_number']); ?>?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $t['id']; ?>">
                <button type="submit" class="px-3 py-1 bg-red-50 text-red-600 text-xs rounded hover:bg-red-100">Hapus Meja</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>