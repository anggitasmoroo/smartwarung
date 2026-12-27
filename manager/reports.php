<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['manager']);

$date = $_GET['date'] ?? date('Y-m-d');
$message = '';

// Proses Buka Ulang Shift (Hapus Closing pada tanggal yang dipilih)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reopen_shift') {
    $resetDate = $_POST['reset_date'] ?? $date;
    $stmtReset = $pdo->prepare("
        DELETE FROM cash_transactions
        WHERE DATE(created_at) = ? AND transaction_type = 'closing'
    ");
    $stmtReset->execute([$resetDate]);
    $message = 'Shift tanggal ' . date('d M Y', strtotime($resetDate)) . ' berhasil dibuka ulang! Kasir sekarang bisa input kas kembali.';
    $date = $resetDate;
}

// 1. Ringkasan pembayaran lunas
$stmtSummary = $pdo->prepare("
    SELECT payment_method, COUNT(*) AS total_trx, COALESCE(SUM(amount), 0) AS total_amount
    FROM payments
    WHERE payment_status = 'paid' AND DATE(paid_at) = ?
    GROUP BY payment_method
");
$stmtSummary->execute([$date]);
$paymentSummary = $stmtSummary->fetchAll();

$grandTotal = 0;
foreach ($paymentSummary as $ps) {
    $grandTotal += $ps['total_amount'];
}

// 2. Menu terlaris pada tanggal tersebut
$stmtTop = $pdo->prepare("
    SELECT oi.menu_name_snapshot, SUM(oi.quantity) AS total_qty, SUM(oi.subtotal) AS total_rev
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN payments p ON p.order_id = o.id
    WHERE p.payment_status = 'paid' AND DATE(p.paid_at) = ?
    GROUP BY oi.menu_name_snapshot
    ORDER BY total_qty DESC
");
$stmtTop->execute([$date]);
$topMenus = $stmtTop->fetchAll();

// 3. Pengeluaran kas pada tanggal tersebut
$stmtExpense = $pdo->prepare("
    SELECT ct.*, u.name AS user_name
    FROM cash_transactions ct
    JOIN users u ON ct.user_id = u.id
    WHERE ct.transaction_type = 'out' AND DATE(ct.created_at) = ?
    ORDER BY ct.created_at DESC
");
$stmtExpense->execute([$date]);
$expenses = $stmtExpense->fetchAll();

$totalExpense = 0;
foreach ($expenses as $exp) {
    $totalExpense += $exp['amount'];
}

// 4. Ringkasan kas laci (terhubung langsung ke cash_transactions)
$stmtCash = $pdo->prepare("
    SELECT transaction_type, SUM(amount) AS total
    FROM cash_transactions
    WHERE DATE(created_at) = ?
    GROUP BY transaction_type
");
$stmtCash->execute([$date]);
$cashSummary = $stmtCash->fetchAll(PDO::FETCH_KEY_PAIR);

// Ambil jam closing jika sudah ditutup
$stmtClosingTime = $pdo->prepare("
    SELECT created_at
    FROM cash_transactions
    WHERE DATE(created_at) = ? AND transaction_type = 'closing'
    ORDER BY created_at DESC LIMIT 1
");
$stmtClosingTime->execute([$date]);
$closingTime = $stmtClosingTime->fetchColumn();

$totalOpening = (int)($cashSummary['opening'] ?? 0);
$totalIn      = (int)($cashSummary['in'] ?? 0);
$totalOut     = (int)($cashSummary['out'] ?? 0);
$totalClosing = isset($cashSummary['closing']) ? (int)$cashSummary['closing'] : null;

$expectedCash = $totalOpening + $totalIn - $totalOut;
$isClosed     = ($totalClosing !== null);
$closingDiff  = $isClosed ? ($totalClosing - $expectedCash) : 0;

$page_title = 'Laporan Harian - Smart Warung';
include '../includes/header.php';
?>

<!-- CSS Khusus Cetak -->
<style>
@media print {
    nav, .no-print { display: none !important; }
    body { background: #ffffff !important; }
    .shadow-sm { box-shadow: none !important; }
}
</style>

<!-- Header Halaman -->
<div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Laporan Harian</h1>
        <p class="text-sm text-slate-500 mt-1">Rekap penjualan lunas, pengeluaran, dan kas laci (<?= date('d M Y', strtotime($date)); ?>)</p>
    </div>
    <div class="flex flex-wrap items-center gap-2 no-print">
        <form method="GET" class="flex items-center gap-2">
            <input type="date" name="date" value="<?= e($date); ?>"
                   class="px-3 py-2 bg-white border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-600">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-semibold transition">
                Filter
            </button>
        </form>
        <button onclick="window.print()" class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-xl text-sm font-semibold transition">
            🖨 Cetak
        </button>
        <a href="index.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition">
            &larr; Dashboard
        </a>
    </div>
</div>

<?php if ($message): ?>
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium no-print">
        <?= e($message); ?>
    </div>
<?php endif; ?>

<!-- Kartu Ringkasan Penjualan -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <span class="text-xs font-semibold text-slate-500 uppercase">Total Penjualan Lunas</span>
        <p class="text-2xl font-bold text-emerald-600 mt-1"><?= rupiah($grandTotal); ?></p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <span class="text-xs font-semibold text-slate-500 uppercase">Total Pengeluaran Kas</span>
        <p class="text-2xl font-bold text-red-600 mt-1"><?= rupiah($totalExpense); ?></p>
    </div>
    <div class="bg-blue-50 p-5 rounded-2xl border border-blue-200 shadow-sm">
        <span class="text-xs font-semibold text-blue-700 uppercase">Pendapatan Bersih (Estimasi)</span>
        <p class="text-2xl font-extrabold text-blue-900 mt-1"><?= rupiah($grandTotal - $totalExpense); ?></p>
    </div>
</div>

<!-- Rekap Kas Laci (Terhubung ke Kasir) -->
<div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <h2 class="text-base font-bold text-slate-900">Rekap Kas Laci Kasir</h2>
            <?php if ($isClosed): ?>
                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700">
                    ✓ Sudah Closing <?= $closingTime ? '(' . date('H:i', strtotime($closingTime)) . ' WIB)' : ''; ?>
                </span>
            <?php else: ?>
                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-700">
                    ● Shift Berjalan / Belum Closing
                </span>
            <?php endif; ?>
        </div>
        <a href="../cashier/cash_flow.php" class="text-xs font-semibold text-blue-600 hover:underline no-print">
            Lihat Detail Kas Kasir &rarr;
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
            <p class="text-slate-500 text-xs font-medium">Modal Awal (Opening)</p>
            <p class="font-bold text-slate-900 mt-0.5"><?= rupiah($totalOpening); ?></p>
        </div>
        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
            <p class="text-slate-500 text-xs font-medium">Kas Masuk (IN)</p>
            <p class="font-bold text-emerald-600 mt-0.5"><?= rupiah($totalIn); ?></p>
        </div>
        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
            <p class="text-slate-500 text-xs font-medium">Pengeluaran (OUT)</p>
            <p class="font-bold text-red-600 mt-0.5"><?= rupiah($totalOut); ?></p>
        </div>
        <div class="p-3 bg-blue-50 rounded-xl border border-blue-100">
            <p class="text-blue-700 text-xs font-medium">Seharusnya di Laci</p>
            <p class="font-bold text-blue-900 mt-0.5"><?= rupiah($expectedCash); ?></p>
        </div>
    </div>

    <?php if ($isClosed): ?>
        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
            <div>
                <span class="text-slate-600">Setoran Fisik Kasir (Closing): <strong class="text-slate-900"><?= rupiah($totalClosing); ?></strong></span>
                <span class="ml-3 font-bold <?= $closingDiff === 0 ? 'text-emerald-700' : 'text-red-600'; ?>">
                    <?php if ($closingDiff === 0): ?>
                        ✓ Cocok (Tidak ada selisih)
                    <?php else: ?>
                        ! Selisih <?= rupiah(abs($closingDiff)); ?> (<?= $closingDiff > 0 ? 'Lebih' : 'Kurang'; ?>)
                    <?php endif; ?>
                </span>
            </div>

            <!-- Tombol Reset / Buka Ulang Shift (Khusus Manajer) -->
            <form method="POST" class="no-print" onsubmit="return confirm('Yakin ingin membuka ulang shift tanggal <?= e($date); ?>? Catatan closing akan dihapus agar kasir bisa input ulang.');">
                <input type="hidden" name="action" value="reopen_shift">
                <input type="hidden" name="reset_date" value="<?= e($date); ?>">
                <button type="submit" class="px-3.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg text-xs font-bold transition">
                    ↺ Reset / Buka Ulang Shift
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Penjualan per Menu -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-base font-bold text-slate-900 mb-4">Penjualan per Menu (<?= e($date); ?>)</h2>
        <?php if (empty($topMenus)): ?>
            <div class="py-10 text-center border-2 border-dashed border-slate-200 rounded-xl">
                <p class="text-sm text-slate-400">Belum ada penjualan pada tanggal ini.</p>
            </div>
        <?php else: ?>
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Menu</th>
                        <th class="py-2 pr-3 text-center">Terjual</th>
                        <th class="py-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($topMenus as $tm): ?>
                        <tr>
                            <td class="py-2.5 pr-3 font-medium text-slate-800"><?= e($tm['menu_name_snapshot']); ?></td>
                            <td class="py-2.5 pr-3 text-center"><?= $tm['total_qty']; ?></td>
                            <td class="py-2.5 text-right font-semibold text-slate-900"><?= rupiah($tm['total_rev']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Rincian Metode Bayar & Pengeluaran -->
    <div class="space-y-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 mb-3">Metode Pembayaran</h2>
            <?php if (empty($paymentSummary)): ?>
                <p class="text-sm text-slate-400">Tidak ada transaksi.</p>
            <?php else: ?>
                <ul class="divide-y divide-slate-100 text-sm">
                    <?php foreach ($paymentSummary as $ps): ?>
                        <li class="py-2.5 flex justify-between">
                            <span class="uppercase font-semibold text-slate-700"><?= e($ps['payment_method']); ?> (<?= $ps['total_trx']; ?> trx)</span>
                            <span class="font-bold text-slate-900"><?= rupiah($ps['total_amount']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Pengeluaran Kas</h2>
            <?php if (empty($expenses)): ?>
                <p class="text-sm text-slate-400">Tidak ada pengeluaran tercatat.</p>
            <?php else: ?>
                <ul class="divide-y divide-slate-100 text-sm">
                    <?php foreach ($expenses as $exp): ?>
                        <li class="py-2.5 flex justify-between items-center">
                            <div>
                                <span class="font-medium text-slate-800 block"><?= e($exp['category']); ?></span>
                                <span class="text-xs text-slate-400">
                                    <?= date('H:i', strtotime($exp['created_at'])); ?> WIB • <?= e($exp['description']); ?> • <?= e($exp['user_name']); ?>
                                </span>
                            </div>
                            <span class="font-bold text-red-600"><?= rupiah($exp['amount']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>