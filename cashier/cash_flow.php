<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['cashier', 'manager']);

$isManager = ($_SESSION['role'] === 'manager');
$today = date('Y-m-d');
$message = '';
$error = '';

// Cek apakah hari ini sudah ada CLOSING
$stmtCheckClosing = $pdo->prepare("
    SELECT amount, created_at
    FROM cash_transactions
    WHERE DATE(created_at) = ? AND transaction_type = 'closing'
    ORDER BY created_at DESC LIMIT 1
");
$stmtCheckClosing->execute([$today]);
$closingRow = $stmtCheckClosing->fetch();
$isClosed = $closingRow ? true : false;

// Form POST hanya diproses jika role = cashier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isManager) {
    if ($isClosed) {
        $error = 'Kas hari ini sudah ditutup (Closing). Tidak bisa menambah transaksi baru.';
    } else {
        $type     = $_POST['transaction_type'];
        $category = trim($_POST['category']);
        $amount   = (int)$_POST['amount'];
        $desc     = trim($_POST['description'] ?? '');

        if ($amount > 0 && $category !== '') {
            $stmt = $pdo->prepare("
                INSERT INTO cash_transactions (user_id, transaction_type, category, amount, description)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $type, $category, $amount, $desc]);

            if ($type === 'closing') {
                // Otomatis selesaikan semua antrean hari ini yang lupa dipencet staf dapur/waiter
                $stmtAutoComplete = $pdo->prepare("
                    UPDATE orders
                    SET order_status = 'completed'
                    WHERE DATE(created_at) = ?
                      AND order_status IN ('paid', 'preparing', 'ready', 'served')
                ");
                $stmtAutoComplete->execute([$today]);
                $affectedOrders = $stmtAutoComplete->rowCount();

                $isClosed = true;
                $closingRow = ['amount' => $amount, 'created_at' => date('Y-m-d H:i:s')];
                $message = 'Tutup kas (Closing) berhasil! Laporan hari ini sudah dikunci dan siap dicetak.';
                if ($affectedOrders > 0) {
                    $message .= " ($affectedOrders antrean tersisa otomatis diselesaikan).";
                }
            } else {
                $message = 'Transaksi kas berhasil dicatat.';
            }
        }
    }
}

// Ambil riwayat kas hari ini
$stmtList = $pdo->prepare("
    SELECT ct.*, u.name AS user_name
    FROM cash_transactions ct
    JOIN users u ON ct.user_id = u.id
    WHERE DATE(ct.created_at) = ?
    ORDER BY ct.created_at DESC
");
$stmtList->execute([$today]);
$logs = $stmtList->fetchAll();

// Hitung ringkasan saldo otomatis
$totalOpening = 0;
$totalIn = 0;
$totalOut = 0;
foreach ($logs as $l) {
    if ($l['transaction_type'] === 'opening') $totalOpening += (int)$l['amount'];
    if ($l['transaction_type'] === 'in')      $totalIn      += (int)$l['amount'];
    if ($l['transaction_type'] === 'out')     $totalOut     += (int)$l['amount'];
}
$expectedCash = $totalOpening + $totalIn - $totalOut;
$closingDiff  = $isClosed ? ((int)$closingRow['amount'] - $expectedCash) : 0;

$page_title = 'Kas & Pengeluaran - Smart Warung';
include '../includes/header.php';
?>

<!-- CSS Khusus Cetak -->
<style>
@media print {
    nav, .no-print { display: none !important; }
    body { background: #ffffff !important; }
    .print-full { grid-column: span 3 / span 3 !important; border: none !important; box-shadow: none !important; padding: 0 !important; }
}
</style>

<!-- Header Halaman -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
    <div>
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                <?= $isManager ? 'Detail Riwayat Kas Harian' : 'Kas & Pengeluaran Harian'; ?>
            </h1>
            <?php if ($isClosed): ?>
                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700">
                    ✓ Sudah Closing
                </span>
            <?php else: ?>
                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-700">
                    ● Shift Berjalan
                </span>
            <?php endif; ?>
        </div>
        <p class="text-sm text-slate-500 mt-1">
            <?= $isManager ? 'Pantauan catatan kas masuk, keluar, dan closing kasir' : 'Catat modal awal, pengeluaran operasional, dan tutup kas'; ?>
            (<?= date('d M Y'); ?>)
        </p>
    </div>
    <div class="flex items-center gap-3">
        <button onclick="window.print()" class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-xl text-sm font-semibold transition">
            🖨 Cetak Laporan
        </button>
        <?php if ($isManager): ?>
            <a href="../manager/reports.php" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition">
                &larr; Kembali ke Laporan Manajer
            </a>
        <?php else: ?>
            <a href="index.php" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition">
                &larr; Kembali ke Kasir
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($message): ?>
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium no-print">
        <?= e($message); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium no-print">
        <?= e($error); ?>
    </div>
<?php endif; ?>

<!-- Ringkasan Saldo Otomatis -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Modal Awal (Opening)</p>
        <p class="text-lg font-bold text-slate-900 mt-1"><?= rupiah($totalOpening); ?></p>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Kas Masuk (IN)</p>
        <p class="text-lg font-bold text-emerald-600 mt-1"><?= rupiah($totalIn); ?></p>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Pengeluaran (OUT)</p>
        <p class="text-lg font-bold text-red-600 mt-1"><?= rupiah($totalOut); ?></p>
    </div>
    <div class="bg-blue-50 p-4 rounded-2xl border border-blue-200 shadow-sm">
        <p class="text-xs font-semibold text-blue-700 uppercase">Seharusnya di Laci</p>
        <p class="text-lg font-extrabold text-blue-900 mt-1"><?= rupiah($expectedCash); ?></p>
        <?php if ($isClosed): ?>
            <p class="text-xs font-bold mt-1 <?= $closingDiff === 0 ? 'text-emerald-700' : 'text-red-600'; ?>">
                <?php if ($closingDiff === 0): ?>
                    ✓ Cocok dengan Closing
                <?php else: ?>
                    Selisih: <?= rupiah(abs($closingDiff)); ?> (<?= $closingDiff > 0 ? 'Lebih' : 'Kurang'; ?>)
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <?php if (!$isManager): ?>
        <!-- Form Input Kas (Hanya tampil untuk Kasir) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm no-print">
            <h2 class="text-base font-bold text-slate-900 mb-3">Catat Kas Baru</h2>

            <!-- Panduan Singkat -->
            <div class="mb-4 p-3 rounded-xl bg-blue-50 border border-blue-100 text-xs text-blue-800 space-y-1">
                <p><strong>1. Opening:</strong> Modal kembalian awal (1x pagi).</p>
                <p><strong>2. Out:</strong> Ambil uang laci untuk belanja bahan/operasional.</p>
                <p><strong>3. Closing:</strong> Total uang fisik di laci saat tutup warung.</p>
            </div>

            <?php if ($isClosed): ?>
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-center space-y-2">
                    <p class="text-sm font-bold text-emerald-800">Shift Hari Ini Sudah Ditutup</p>
                    <p class="text-xs text-emerald-700">
                        Closing tercatat sebesar <strong><?= rupiah($closingRow['amount']); ?></strong>
                        pukul <strong><?= date('H:i', strtotime($closingRow['created_at'])); ?> WIB</strong>.
                        Form dikunci agar data tetap aman untuk direkap.
                    </p>
                    <button onclick="window.print()" class="mt-2 w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 rounded-xl text-sm transition">
                        Cetak Laporan Closing
                    </button>
                </div>
            <?php else: ?>
                <form method="POST" class="space-y-3.5 text-sm">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Transaksi</label>
                        <select name="transaction_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-600">
                            <option value="opening">Kas Awal / Opening (Modal Laci)</option>
                            <option value="out">Pengeluaran / Out (Belanja)</option>
                            <option value="closing">Tutup Kas / Closing (Akhir Shift)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kategori</label>
                        <input type="text" name="category" required placeholder="Contoh: Modal Laci / Belanja Bahan"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nominal (Rp)</label>
                        <input type="number" name="amount" min="1" required placeholder="Contoh: 50000"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Keterangan</label>
                        <textarea name="description" rows="2" placeholder="Rincian singkat (misal: tempe 2 papan, tepung 1kg)"
                                  class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-600"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl shadow-sm transition">
                        Simpan
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Riwayat Kas Hari Ini (Full lebar jika dibuka Manajer) -->
    <div class="<?= $isManager ? 'lg:col-span-3' : 'lg:col-span-2'; ?> bg-white p-6 rounded-2xl border border-slate-200 shadow-sm print-full">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Riwayat Kas Hari Ini (<?= date('d M Y'); ?>)</h2>
            <span class="text-xs font-semibold text-slate-500"><?= count($logs); ?> catatan</span>
        </div>

        <?php if (empty($logs)): ?>
            <div class="py-12 text-center border-2 border-dashed border-slate-200 rounded-xl">
                <p class="text-sm text-slate-400">Belum ada catatan kas hari ini.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2 pr-3">Waktu</th>
                            <th class="py-2 pr-3">Jenis</th>
                            <th class="py-2 pr-3">Kategori</th>
                            <th class="py-2 pr-3">Nominal</th>
                            <th class="py-2 pr-3">Petugas</th>
                            <th class="py-2">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="py-2.5 pr-3 text-slate-500 text-xs font-mono whitespace-nowrap">
                                    <?= date('H:i', strtotime($l['created_at'])); ?> WIB
                                </td>
                                <td class="py-2.5 pr-3">
                                    <span class="px-2 py-0.5 text-xs rounded-full uppercase font-bold
                                        <?= $l['transaction_type'] === 'out' ? 'bg-red-50 text-red-700' : ($l['transaction_type'] === 'closing' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700'); ?>">
                                        <?= e($l['transaction_type']); ?>
                                    </span>
                                </td>
                                <td class="py-2.5 pr-3 font-medium text-slate-800"><?= e($l['category']); ?></td>
                                <td class="py-2.5 pr-3 font-bold <?= $l['transaction_type'] === 'out' ? 'text-red-600' : 'text-emerald-700'; ?>">
                                    <?= rupiah($l['amount']); ?>
                                </td>
                                <td class="py-2.5 pr-3 text-slate-500"><?= e($l['user_name']); ?></td>
                                <td class="py-2.5 text-slate-500"><?= e($l['description']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>